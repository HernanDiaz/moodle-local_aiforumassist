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

use local_aiforumassist\question\responder;
use local_aiforumassist\reminder\builder;
use local_aiforumassist\reminder\scheduler;

/**
 * Tests for what happens around a draft: queuing questions, publishing or discarding drafts,
 * the weekly reminders, and the Tiko user.
 *
 * @package    local_aiforumassist
 * @category   test
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_aiforumassist\audit
 * @covers     \local_aiforumassist\observer
 * @covers     \local_aiforumassist\publisher
 * @covers     \local_aiforumassist\notifier
 * @covers     \local_aiforumassist\question\responder
 * @covers     \local_aiforumassist\reminder\builder
 * @covers     \local_aiforumassist\reminder\scheduler
 * @covers     \local_aiforumassist\tiko
 */
final class workflow_test extends \advanced_testcase {
    /**
     * Answer tasks waiting in the queue.
     *
     * @return \core\task\adhoc_task[]
     */
    private function queued_answers(): array {
        return \core\task\manager::get_adhoc_tasks('\\local_aiforumassist\\task\\answer_question');
    }

    /**
     * A student's new discussion is queued for after the waiting time; posts by teachers and Tiko,
     * and posts in forums where the assistant is off, are not.
     */
    public function test_questions_are_queued_after_the_waiting_time(): void {
        global $DB;
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum(['waitseconds' => 2 * HOURSECS]);
        $other = $this->getDataGenerator()->create_module('forum', ['course' => $setup['course']->id]);
        $student = (int) $setup['student']->id;

        $before = time();
        $discussionid = publisher::post_discussion($setup['forum'], 'Dropout', '<p>What is dropout?</p>', $student);
        publisher::post_discussion($setup['forum'], 'Welcome', '<p>Ask here.</p>', (int) $setup['teacher']->id);
        publisher::post_discussion($setup['forum'], 'Reminder', '<p>Lab 2 is due.</p>', tiko::user_id());
        publisher::post_discussion($other, 'Off topic', '<p>Anyone for football?</p>', $student);

        $tasks = $this->queued_answers();
        $this->assertCount(1, $tasks);
        $task = reset($tasks);
        $firstpost = $DB->get_field('forum_discussions', 'firstpost', ['id' => $discussionid]);
        $this->assertEquals($firstpost, $task->get_custom_data()->postid);
        $this->assertGreaterThanOrEqual($before + 2 * HOURSECS, $task->get_next_run_time());
    }

    /**
     * The waiting time is in seconds, so a demo can answer one second after the question.
     */
    public function test_waiting_time_in_seconds(): void {
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum(['waitseconds' => 1]);

        $before = time();
        publisher::post_discussion($setup['forum'], 'Dropout', '<p>What is dropout?</p>', (int) $setup['student']->id);
        $after = time();

        $tasks = $this->queued_answers();
        $this->assertCount(1, $tasks);
        $this->assertGreaterThanOrEqual($before + 1, reset($tasks)->get_next_run_time());
        $this->assertLessThanOrEqual($after + 1, reset($tasks)->get_next_run_time());
    }

    /**
     * With the teacher review off, Tiko posts the answer itself, with its fixed note, and the teachers get a link
     * to it. Where a teacher has already replied, the answer waits for them; unanswerable questions still go to them.
     */
    public function test_tiko_posts_the_answer_when_review_is_off(): void {
        global $DB;
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum(['review' => 0]);
        $ai = $plugin->stub_ai([
            $plugin->ai_answer(),
            $plugin->ai_answer(),
            $plugin->ai_answer(['answerable' => false, 'answer' => '', 'sources' => []]),
        ]);
        $messages = $this->redirectMessages();
        $question = $plugin->create_question($setup['forum'], $setup['student'], 'Dropout', '<p>What is dropout?</p>');

        $this->assertSame(responder::POSTED, responder::process((int) $question->firstpost));

        $draft = $DB->get_record('local_aiforumassist_draft', ['postid' => $question->firstpost], '*', MUST_EXIST);
        $this->assertSame('autoposted', $draft->status);
        $this->assertEquals(0, $draft->decidedby);
        $post = $DB->get_record('forum_posts', ['id' => $draft->publishedpostid], '*', MUST_EXIST);
        $this->assertEquals(tiko::user_id(), $post->userid);
        $this->assertEquals($question->firstpost, $post->parent);
        $this->assertSame('Re: Dropout', $post->subject);
        // The AI's text is marked for machines (EU AI Act, article 50(2)).
        $marked = '<div class="' . publisher::AI_CLASS . '"><p>Dropout switches off random neurons while training.</p>';
        $this->assertStringStartsWith($marked, $post->message);
        $tags = \core_tag_tag::get_item_tags_array('mod_forum', 'forum_posts', $post->id);
        $this->assertSame([publisher::AI_TAG], array_values($tags));
        $note = '<p><em>' . get_string('tikonote_answer', 'local_aiforumassist', tiko::name()) . '</em></p>';
        $this->assertStringContainsString($note, $post->message);
        // The student who asked can say whether it helped, or ask for a teacher.
        $choice = 'feedback.php?id=' . $draft->id . '&amp;answer=teacher">I would rather a teacher answered</a></p>';
        $this->assertStringEndsWith($choice, $post->message);
        $this->assertStringContainsString('posted in the forum straight away', $ai->prompts[0]);
        $actions = $DB->get_fieldset_select('local_aiforumassist_log', 'action', 'draftid = ? ORDER BY id', [$draft->id]);
        $this->assertSame(['answer', 'autopost'], $actions);
        $sent = $messages->get_messages();
        $this->assertCount(1, $sent);
        $this->assertSame('posted', $sent[0]->eventtype);
        $this->assertEquals($setup['teacher']->id, $sent[0]->useridto);
        $this->assertStringEndsWith('#p' . $post->id, $sent[0]->contexturl);
        // Tiko's own post is not a question to answer, and the current user is back to who it was.
        $this->assertSame([], $this->queued_answers());
        $this->assertEquals(0, $GLOBALS['USER']->id);

        // A follow-up in a discussion where the teacher replied: the answer waits for the teacher.
        $forumgen = $this->getDataGenerator()->get_plugin_generator('mod_forum');
        $second = $plugin->create_question($setup['forum'], $setup['student'], 'L2', '<p>What is L2?</p>');
        $forumgen->create_post([
            'discussion' => $second->id, 'parent' => $second->firstpost, 'userid' => $setup['teacher']->id,
            'message' => '<p>Look at the page on regularisation.</p>', 'created' => time() + 10,
        ]);
        $followup = $forumgen->create_post([
            'discussion' => $second->id, 'parent' => $second->firstpost, 'userid' => $setup['student']->id,
            'message' => '<p>And how is L2 different from dropout?</p>', 'created' => time() + 20,
        ]);
        $this->assertSame(responder::DRAFTED, responder::process((int) $followup->id));
        $draft = $DB->get_record('local_aiforumassist_draft', ['postid' => $followup->id], '*', MUST_EXIST);
        $this->assertSame('pending', $draft->status);
        $this->assertSame('teacher_replied', $draft->reason);
        $this->assertStringContainsString('Draft a reply for the teacher', $ai->prompts[1]);

        // What the materials do not answer is left for the teacher, never posted.
        $third = $plugin->create_question($setup['forum'], $setup['student'], 'Exam', '<p>Is there an exam in June?</p>');
        $this->assertSame(responder::NEEDS_TEACHER, responder::process((int) $third->firstpost));
        $this->assertEquals(0, $DB->count_records('forum_posts', ['discussion' => $third->id, 'userid' => tiko::user_id()]));
    }

    /**
     * Adding or changing activities queues one index refresh, only in courses that use the assistant.
     */
    public function test_material_changes_queue_one_reindex(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $unused = $generator->create_course();
        course_config::save((int) $course->id, ['enabled' => 1]);

        $generator->create_module('page', ['course' => $course->id]);
        $generator->create_module('page', ['course' => $course->id]);
        $generator->create_module('page', ['course' => $unused->id]);

        $tasks = \core\task\manager::get_adhoc_tasks('\\local_aiforumassist\\task\\reindex_course');
        $this->assertCount(1, $tasks);
        $this->assertEquals($course->id, reset($tasks)->get_custom_data()->courseid);
    }

    /**
     * The teacher publishes a draft as their own reply, with the optional AI note; nothing is queued for it.
     */
    public function test_publish_and_discard(): void {
        global $DB;
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum();
        $plugin->stub_ai([$plugin->ai_answer(), $plugin->ai_answer()]);
        $first = $plugin->create_question($setup['forum'], $setup['student'], 'Dropout', '<p>What is dropout?</p>');
        $second = $plugin->create_question($setup['forum'], $setup['student'], 'L2', '<p>What is L2?</p>');
        $this->redirectMessages();
        responder::process((int) $first->firstpost);
        responder::process((int) $second->firstpost);
        $draft = $DB->get_record('local_aiforumassist_draft', ['postid' => $first->firstpost], '*', MUST_EXIST);
        $other = $DB->get_record('local_aiforumassist_draft', ['postid' => $second->firstpost], '*', MUST_EXIST);

        $this->setUser($setup['teacher']);
        $postid = publisher::publish_answer($draft, '<p>Dropout switches off neurons.</p>', true);
        publisher::discard($other);

        $post = $DB->get_record('forum_posts', ['id' => $postid], '*', MUST_EXIST);
        $this->assertEquals($setup['teacher']->id, $post->userid);
        $this->assertEquals($first->firstpost, $post->parent);
        $this->assertSame('Re: Dropout', $post->subject);
        $this->assertSame('<p>Dropout switches off neurons.</p><p><em>Prepared with the help of AI.</em></p>', $post->message);
        $this->assertSame([], \core_tag_tag::get_item_tags_array('mod_forum', 'forum_posts', $postid));

        $draft = $DB->get_record('local_aiforumassist_draft', ['id' => $draft->id]);
        $this->assertSame('published', $draft->status);
        $this->assertEquals($postid, $draft->publishedpostid);
        $this->assertEquals($setup['teacher']->id, $draft->decidedby);
        $this->assertSame('discarded', $DB->get_field('local_aiforumassist_draft', 'status', ['id' => $other->id]));
        $teacher = $setup['teacher']->id;
        $decisions = $DB->get_fieldset_select('local_aiforumassist_log', 'action', 'userid = ? ORDER BY id', [$teacher]);
        $this->assertSame(['publish', 'discard'], $decisions);
        $this->assertSame([], $this->queued_answers());

        // Without the note, the reply is exactly what the teacher approved.
        $third = $plugin->create_question($setup['forum'], $setup['student'], 'More', '<p>And batch norm?</p>');
        $draft = (object) [
            'id' => $other->id, 'courseid' => $setup['course']->id, 'postid' => $third->firstpost, 'subject' => 'Re: More',
        ];
        $postid = publisher::publish_answer($draft, '<p>See the page on normalisation.</p>', false);
        $this->assertSame('<p>See the page on normalisation.</p>', $DB->get_field('forum_posts', 'message', ['id' => $postid]));
    }

    /**
     * The reminder lists the deadlines itself; the AI only writes the opening, and a fixed one replaces it when the AI fails.
     */
    public function test_reminder_text(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $plugin = $generator->get_plugin_generator('local_aiforumassist');
        $course = $generator->create_course(['lang' => 'en', 'fullname' => 'Deep Learning']);
        $now = time();
        $ai = $plugin->stub_ai([]);
        $this->assertNull(builder::build($course, 7, $now));
        $this->assertSame([], $ai->prompts);

        $due = $now + 2 * DAYSECS;
        $generator->create_module('assign', ['course' => $course->id, 'name' => 'Lab 2', 'duedate' => $due]);
        $ai = $plugin->stub_ai(['"A busy week: plan your time!"', null]);

        $reminder = builder::build($course, 7, $now);

        $this->assertSame("Reminder: this week's deadlines", $reminder['subject']);
        $this->assertStringStartsWith('<p>A busy week: plan your time!</p><ul><li><strong>', $reminder['message']);
        $when = userdate($due, get_string('strftimedaydatetime', 'langconfig'), \core_date::get_server_timezone());
        $this->assertStringContainsString(s($when), $reminder['message']);
        $this->assertStringContainsString('>Lab 2</a> (due)</li>', $reminder['message']);
        $this->assertStringContainsString('- Lab 2', $ai->prompts[0]);
        $this->assertStringNotContainsString(userdate($due), $ai->prompts[0]);

        $reminder = builder::build($course, 7, $now);
        $this->assertStringStartsWith('<p>This is what is due in the coming days. Plan your week!</p>', $reminder['message']);
    }

    /**
     * At the chosen weekday and hour the reminder becomes a draft for the teacher, once; in automatic mode Tiko posts it.
     */
    public function test_reminder_schedule(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $plugin = $generator->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum();
        $course = $setup['course'];
        $now = time();
        $generator->create_module('assign', ['course' => $course->id, 'name' => 'Lab 2', 'duedate' => $now + DAYSECS]);
        $plugin->stub_ai(['Plan your week.', 'Plan your week.']);
        $local = (new \DateTime('@' . $now))->setTimezone(\core_date::get_server_timezone_object());
        $config = course_config::save((int) $course->id, [
            'reminders' => 1, 'reminderday' => (int) $local->format('N'), 'reminderhour' => (int) $local->format('G'),
            'reminderforumid' => $setup['forum']->id,
        ]);
        $messages = $this->redirectMessages();

        $this->assertSame([$course->id => 'drafted'], scheduler::run($now));
        $this->assertSame([], scheduler::run($now + MINSECS));
        $this->assertSame([], scheduler::run($now + DAYSECS));

        $draft = $DB->get_record('local_aiforumassist_draft', ['courseid' => $course->id, 'kind' => 'reminder'], '*', MUST_EXIST);
        $this->assertEquals($setup['forum']->id, $draft->forumid);
        $this->assertCount(1, $messages->get_messages());

        $config->remindermode = 'auto';
        $this->assertSame('posted', scheduler::prepare($course, $config, $now));
        $discussion = $DB->get_record('forum_discussions', ['forum' => $setup['forum']->id], '*', MUST_EXIST);
        $this->assertEquals(tiko::user_id(), $discussion->userid);
        $message = $DB->get_field('forum_posts', 'message', ['id' => $discussion->firstpost]);
        $note = '<p><em>' . get_string('tikonote_reminder', 'local_aiforumassist', tiko::name()) . '</em></p>';
        $this->assertStringEndsWith($note, $message);
        $this->assertStringStartsWith('<div class="' . publisher::AI_CLASS . '">', $message);
        $tags = \core_tag_tag::get_item_tags_array('mod_forum', 'forum_posts', $discussion->firstpost);
        $this->assertSame([publisher::AI_TAG], array_values($tags));
        $this->assertSame([], $this->queued_answers());
    }

    /**
     * The text sent to the AI and its response leave the log after the site's retention time; the rest stays.
     */
    public function test_old_prompts_are_forgotten(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $now = time();
        $entry = fn(int $age): int => (int) $DB->insert_record('local_aiforumassist_log', (object) [
            'courseid' => $course->id, 'draftid' => 0, 'userid' => 0, 'action' => 'answer', 'prompthash' => 'x',
            'prompt' => 'What is dropout?', 'response' => '{"answer": "It switches off neurons."}', 'durationms' => 0,
            'timecreated' => $now - $age,
        ]);
        $old = $entry(31 * DAYSECS);
        $recent = $entry(29 * DAYSECS);

        $this->assertSame(1, audit::forget_old($now));
        $this->assertNull($DB->get_field('local_aiforumassist_log', 'prompt', ['id' => $old]));
        $this->assertNull($DB->get_field('local_aiforumassist_log', 'response', ['id' => $old]));
        $this->assertSame('answer', $DB->get_field('local_aiforumassist_log', 'action', ['id' => $old]));
        $this->assertSame('What is dropout?', $DB->get_field('local_aiforumassist_log', 'prompt', ['id' => $recent]));
        $this->assertSame(0, audit::forget_old($now));

        // 0 keeps them.
        set_config('logretention', 0, 'local_aiforumassist');
        $this->assertSame(0, audit::forget_old($now + 60 * DAYSECS));
        $this->assertSame('What is dropout?', $DB->get_field('local_aiforumassist_log', 'prompt', ['id' => $recent]));
    }

    /**
     * Tiko is a user who cannot log in, with the fox picture; it is created again if someone deletes it.
     */
    public function test_tiko_user(): void {
        global $DB;
        $this->resetAfterTest();
        $id = tiko::user_id();
        $tiko = $DB->get_record('user', ['id' => $id], '*', MUST_EXIST);
        $this->assertSame(tiko::USERNAME, $tiko->username);
        $this->assertSame('nologin', $tiko->auth);
        $this->assertSame('Tiko', $tiko->firstname);
        $this->assertNotEmpty($tiko->picture);
        $this->assertSame($id, tiko::user_id());

        delete_user($tiko);
        $this->assertNotEquals($id, tiko::user_id());
    }
}
