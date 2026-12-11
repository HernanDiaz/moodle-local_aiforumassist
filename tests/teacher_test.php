<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_aiforumassist;

use local_aiforumassist\content\indexer;
use local_aiforumassist\question\responder;

/**
 * Tests for the teacher's tools: the review mode of each forum, the index report, the notes for the assistant,
 * trying the assistant, and the weekly summary.
 *
 * @package    local_aiforumassist
 * @category   test
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_aiforumassist\course_config
 * @covers     \local_aiforumassist\content\indexer
 * @covers     \local_aiforumassist\question\responder
 * @covers     \local_aiforumassist\question\prompt
 * @covers     \local_aiforumassist\summary
 * @covers     \local_aiforumassist\notifier
 */
final class teacher_test extends \advanced_testcase {
    /**
     * Each forum has its own mode: the assistant posts in "auto" forums, and drafts for the teacher in "draft"
     * ones. A plain list of forums takes the course's review setting.
     */
    public function test_forum_modes(): void {
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum();
        $courseid = (int) $setup['course']->id;
        $forumid = (int) $setup['forum']->id;
        $lab = $this->getDataGenerator()->create_module('forum', ['course' => $courseid, 'name' => 'Lab help']);
        $this->assertSame([$forumid => 'draft'], course_config::active_forum_modes($courseid));

        course_config::set_active_forums($courseid, [$forumid => 'draft', (int) $lab->id => 'auto']);
        $this->assertSame('auto', course_config::forum_mode($courseid, (int) $lab->id));
        $this->assertNull(course_config::forum_mode($courseid, $forumid + 1000));
        $this->assertSame([$forumid, (int) $lab->id], course_config::active_forums($courseid));

        $plugin->stub_ai([$plugin->ai_answer(), $plugin->ai_answer()]);
        $this->redirectMessages();
        $drafted = $plugin->create_question($setup['forum'], $setup['student'], 'Dropout', '<p>What is dropout?</p>');
        $posted = $plugin->create_question($lab, $setup['student'], 'L2', '<p>What is L2 regularisation?</p>');
        $this->assertSame(responder::DRAFTED, responder::process((int) $drafted->firstpost));
        $this->assertSame(responder::POSTED, responder::process((int) $posted->firstpost));

        course_config::save($courseid, ['review' => 0]);
        course_config::set_active_forums($courseid, [$forumid]);
        $this->assertSame([$forumid => 'auto'], course_config::active_forum_modes($courseid));
    }

    /**
     * The index report says what was read of each activity and file, and why not; problems come first.
     */
    public function test_index_report(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $generator->create_module('page', [
            'course' => $course->id, 'name' => 'Notes', 'content' => '<p>Gradient descent follows the slope.</p>',
        ]);
        $generator->create_module('page', ['course' => $course->id, 'name' => 'Draft', 'visible' => 0]);
        $generator->create_module('url', ['course' => $course->id, 'name' => 'Paper', 'externalurl' => 'https://example.com/']);
        $folder = $generator->create_module('folder', ['course' => $course->id, 'name' => 'Files']);
        $record = [
            'contextid' => \context_module::instance($folder->cmid)->id, 'component' => 'mod_folder',
            'filearea' => 'content', 'itemid' => 0, 'filepath' => '/',
        ];
        $files = get_file_storage();
        $files->create_file_from_string($record + ['filename' => 'summary.txt'], 'Backpropagation computes the gradients.');
        $files->create_file_from_string($record + ['filename' => 'lecture.mp4'], 'Not really a video.');
        $files->create_file_from_string($record + ['filename' => 'grades.xlsx'], 'Not really a spreadsheet.');
        $files->create_file_from_string($record + ['filename' => 'blank.txt'], '   ');
        $files->create_file_from_string($record + ['filename' => 'broken.pdf'], 'Not really a PDF.');

        $stats = indexer::index_course((int) $course->id);
        $this->assertDebuggingCalled(); // The PDF parser complains about the broken PDF.

        $rows = indexer::report((int) $course->id);
        $report = [];
        foreach ($rows as $row) {
            $report[preg_replace('/^.* · /u', '', $row->title)] = $row->status;
        }
        $this->assertSame('ok', $report['Notes']);
        $this->assertSame('hidden', $report['Draft']);
        $this->assertSame('link', $report['Paper']);
        $this->assertSame('ok', $report['Files']);
        $this->assertSame('ok', $report['summary.txt']);
        $this->assertSame('media', $report['lecture.mp4']);
        $this->assertSame('unsupported', $report['grades.xlsx']);
        $this->assertSame('empty', $report['blank.txt']);
        $this->assertSame('error', $report['broken.pdf']);
        $this->assertSame('error', $rows[0]->status);
        $this->assertGreaterThan(0, end($rows)->fragments);
        $this->assertCount(4, $stats['skipped']);

        // The next indexing replaces the report.
        indexer::index_course((int) $course->id);
        $this->assertDebuggingCalled();
        $this->assertCount(count($rows), indexer::report((int) $course->id));
    }

    /**
     * The teacher's notes go to the AI with each question, and a teacher's answer to a question the assistant could
     * not answer can be added to them, without the student's name, while they fit.
     */
    public function test_notes(): void {
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum();
        $courseid = (int) $setup['course']->id;
        $studentid = (int) $setup['student']->id;
        course_config::save($courseid, ['notes' => 'Office hours: Tuesdays at 10.']);
        $ai = $plugin->stub_ai([$plugin->ai_answer(['answerable' => false, 'answer' => '', 'sources' => []])]);
        $this->redirectMessages();
        $question = $plugin->create_question($setup['forum'], $setup['student'], 'Exam', '<p>Is the exam open book?</p>');
        $this->assertSame(responder::NEEDS_TEACHER, responder::process((int) $question->firstpost));
        $this->assertStringContainsString("=== TEACHER'S NOTES", $ai->prompts[0]);
        $this->assertStringContainsString('Office hours: Tuesdays at 10.', $ai->prompts[0]);

        $this->assertTrue(course_config::add_note(
            $courseid,
            "Exam. Hi, I am Irene Soler.\nIs the exam open book?",
            'Yes, Irene, you can bring your notes.',
            $studentid
        ));
        $this->assertSame(
            "Office hours: Tuesdays at 10.\n\nQ: Exam. Hi, I am [STUDENT]. Is the exam open book?\n"
                . 'A: Yes, [STUDENT], you can bring your notes.',
            course_config::get($courseid)->notes
        );

        course_config::save($courseid, ['notes' => str_repeat('x', course_config::MAX_NOTES - 10)]);
        $this->assertFalse(course_config::add_note($courseid, 'A question', 'A long enough answer', $studentid));
    }

    /**
     * Trying the assistant shows its answer and the excerpts it read, without storing, posting or counting it for
     * the daily limit.
     */
    public function test_preview(): void {
        global $DB;
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum();
        $teacherid = (int) $setup['teacher']->id;
        set_config('dailylimit', 1, 'local_aiforumassist');
        $ai = $plugin->stub_ai([
            $plugin->ai_answer(),
            $plugin->ai_answer(['graded_task_request' => true, 'answer' => '', 'sources' => []]),
            null,
        ], '401: Incorrect API key provided');

        $result = responder::preview($setup['course'], 'What does dropout do?', $teacherid);
        $this->assertSame('answer', $result->outcome);
        $this->assertTrue($result->isquestion);
        $this->assertNull($result->duplicate);
        $this->assertStringStartsWith('<p>Dropout switches off random neurons', $result->html);
        $this->assertStringContainsString('Regularisation', $result->html);
        $this->assertNotEmpty($result->fragments);
        $this->assertStringContainsString('What does dropout do?', $ai->prompts[0]);

        $this->assertSame('graded_task', responder::preview($setup['course'], 'Code of the final project', $teacherid)->outcome);
        $failed = responder::preview($setup['course'], 'dropout', $teacherid);
        $this->assertSame('ai_error', $failed->outcome);
        $this->assertFalse($failed->isquestion);
        $this->assertSame('401: Incorrect API key provided', $failed->error);

        $this->assertEquals(0, $DB->count_records('local_aiforumassist_draft'));
        $this->assertEquals(3, $DB->count_records('local_aiforumassist_log', ['action' => 'preview', 'userid' => $teacherid]));
        $this->assertEquals(0, audit::answer_calls_since((int) $setup['course']->id, 0));
    }

    /**
     * With the weekly summary chosen, the answers the assistant posts send no notification each; the teachers get
     * one summary a week instead, and a quiet week sends nothing. Questions that need them are still notified.
     */
    public function test_weekly_summary(): void {
        global $DB;
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum(['review' => 0, 'summary' => 1]);
        $courseid = (int) $setup['course']->id;
        $plugin->stub_ai([
            $plugin->ai_answer(),
            $plugin->ai_answer(['answerable' => false, 'answer' => '', 'sources' => []]),
        ]);
        $messages = $this->redirectMessages();
        $text = '<p>How does dropout reduce overfitting?</p>';
        $first = $plugin->create_question($setup['forum'], $setup['student'], 'Dropout', $text);
        $text = '<p>Is the exam about dropout and overfitting?</p>';
        $second = $plugin->create_question($setup['forum'], $setup['student'], 'Exam', $text);
        $this->assertSame(responder::POSTED, responder::process((int) $first->firstpost));
        $this->assertSame(responder::NEEDS_TEACHER, responder::process((int) $second->firstpost));
        $sent = $messages->get_messages();
        $this->assertCount(1, $sent);
        $this->assertSame('pending', $sent[0]->eventtype);
        feedback::record($DB->get_record('local_aiforumassist_draft', ['postid' => $first->firstpost]), feedback::HELPFUL);
        $messages->clear();

        $now = time() + MINSECS;
        $this->assertSame([$courseid => 1], summary::send_due($now));
        $sent = $messages->get_messages();
        $this->assertCount(1, $sent);
        $this->assertSame('summary', $sent[0]->eventtype);
        $this->assertEquals($setup['teacher']->id, $sent[0]->useridto);
        $this->assertSame("Tiko's week in Deep Learning", $sent[0]->subject);
        $text = $sent[0]->fullmessage;
        $this->assertStringContainsString('Tiko answered 1 question(s) in the forums.', $text);
        $this->assertStringContainsString('Students said 1 answer(s) helped them, and 0 asked for a teacher instead.', $text);
        $this->assertStringContainsString('1 question(s) it could not answer, left for you.', $text);
        $this->assertStringContainsString('Waiting for you now: 1.', $text);
        $this->assertStringContainsString("Materials Tiko cited most:\n- Regularisation", $text);
        $this->assertStringContainsString('dropout (2), overfitting (2)', $text);
        $this->assertStringContainsString('/local/aiforumassist/panel.php?courseid=' . $courseid, $text);

        // Nothing again within the week, and a quiet week sends nothing.
        $messages->clear();
        $this->assertSame([], summary::send_due($now + DAYSECS));
        $this->assertSame([], summary::send_due($now + 3 * WEEKSECS));
        $this->assertSame([], $messages->get_messages());
        $this->assertEquals($now + 3 * WEEKSECS, course_config::get($courseid)->lastsummary);

        $task = new task\send_summaries();
        $this->assertNotEmpty($task->get_name());
    }
}
