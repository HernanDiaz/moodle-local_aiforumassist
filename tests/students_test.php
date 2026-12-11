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

use local_aiforumassist\question\duplicates;
use local_aiforumassist\question\responder;

/**
 * Tests for what students do with the assistant: call it by its name, keep it away, say whether an answer
 * helped or ask for a teacher, get pointed to an earlier discussion, and get answers in their language.
 *
 * @package    local_aiforumassist
 * @category   test
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_aiforumassist\tiko
 * @covers     \local_aiforumassist\observer
 * @covers     \local_aiforumassist\feedback
 * @covers     \local_aiforumassist\question\duplicates
 * @covers     \local_aiforumassist\question\responder
 * @covers     \local_aiforumassist\question\prompt
 */
final class students_test extends \advanced_testcase {
    /**
     * Answer tasks waiting in the queue.
     *
     * @return \core\task\adhoc_task[]
     */
    private function queued_answers(): array {
        return \core\task\manager::get_adhoc_tasks('\\local_aiforumassist\\task\\answer_question');
    }

    /**
     * "@Tiko" counts as a word, without case or accents, and a name of several words can be written whole or by
     * its first word; "#noIA" and its variants count too.
     */
    public function test_mention_and_opt_out_markers(): void {
        $this->resetAfterTest();
        $this->assertTrue(tiko::is_mentioned('<p>@tiko, what is dropout</p>'));
        $this->assertTrue(tiko::is_mentioned("Re: Lab\nHola @TIKO"));
        $this->assertFalse(tiko::is_mentioned('Tiko said it'));
        $this->assertFalse(tiko::is_mentioned('Write to irene@tiko.example'));
        $this->assertFalse(tiko::is_mentioned('@tikos'));

        set_config('assistantname', 'Señor Búho', 'local_aiforumassist');
        $this->assertTrue(tiko::is_mentioned('@señor búho, ayuda'));
        $this->assertTrue(tiko::is_mentioned('@SenorBuho ayuda'));
        $this->assertTrue(tiko::is_mentioned('@señor ayuda'));
        $this->assertFalse(tiko::is_mentioned('@tiko'));

        $this->assertTrue(tiko::is_declined('<p>Solo para el profe #noIA</p>'));
        $this->assertTrue(tiko::is_declined('#NoAI please'));
        $this->assertTrue(tiko::is_declined('#sin-ia'));
        $this->assertFalse(tiko::is_declined('#noIAs'));
        $this->assertFalse(tiko::is_declined('no IA'));
    }

    /**
     * A post that calls the assistant is queued without waiting and answered even when it does not look like a
     * question; a post with "#noIA" is not queued, and the assistant stays out of that discussion until someone
     * calls it.
     */
    public function test_call_and_keep_away(): void {
        global $DB;
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum(['waitseconds' => HOURSECS]);
        $student = (int) $setup['student']->id;

        $this->assertFalse(question\detector::is_question('Dropout', '<p>@Tiko dropout</p>'));
        $called = publisher::post_discussion($setup['forum'], 'Dropout', '<p>@Tiko dropout</p>', $student);
        $declined = publisher::post_discussion($setup['forum'], 'Lab', '<p>When is the lab due? #noIA</p>', $student);
        $tasks = $this->queued_answers();
        $this->assertCount(1, $tasks);
        $task = reset($tasks);
        $this->assertEquals($DB->get_field('forum_discussions', 'firstpost', ['id' => $called]), $task->get_custom_data()->postid);
        $this->assertLessThanOrEqual(time(), $task->get_next_run_time());

        $ai = $plugin->stub_ai([$plugin->ai_answer(), $plugin->ai_answer()]);
        $this->redirectMessages();
        $this->assertSame(responder::DRAFTED, responder::process((int) $task->get_custom_data()->postid));

        $declinedpost = (int) $DB->get_field('forum_discussions', 'firstpost', ['id' => $declined]);
        $this->assertSame(responder::SKIPPED, responder::process($declinedpost));
        $forums = $this->getDataGenerator()->get_plugin_generator('mod_forum');
        $reply = $forums->create_post([
            'discussion' => $declined, 'parent' => $declinedpost, 'userid' => $student,
            'message' => '<p>Does anyone know?</p>', 'created' => time() + 10,
        ]);
        $this->assertSame(responder::SKIPPED, responder::process((int) $reply->id));
        $call = $forums->create_post([
            'discussion' => $declined, 'parent' => $declinedpost, 'userid' => $student,
            'message' => '<p>@Tiko does anyone know?</p>', 'created' => time() + 20,
        ]);
        $this->assertSame(responder::DRAFTED, responder::process((int) $call->id));
        $this->assertCount(2, $ai->prompts);
    }

    /**
     * Under an answer the assistant posted, the student who asked can say it helped or ask for a teacher: the
     * teachers are told, the request waits until a teacher replies, and the assistant stays out of the discussion.
     */
    public function test_feedback_and_asking_for_a_teacher(): void {
        global $DB;
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum(['review' => 0]);
        $courseid = (int) $setup['course']->id;
        $plugin->stub_ai([$plugin->ai_answer(), $plugin->ai_answer()]);
        $messages = $this->redirectMessages();
        $question = $plugin->create_question($setup['forum'], $setup['student'], 'Dropout', '<p>What is dropout?</p>');
        $this->assertSame(responder::POSTED, responder::process((int) $question->firstpost));
        $draft = $DB->get_record('local_aiforumassist_draft', ['postid' => $question->firstpost], '*', MUST_EXIST);
        $messages->clear();

        $this->assertTrue(feedback::record($draft, feedback::HELPFUL));
        $this->assertFalse(feedback::record($draft, feedback::HELPFUL));
        $this->assertSame('helpful', $DB->get_field('local_aiforumassist_draft', 'feedback', ['id' => $draft->id]));
        $this->assertSame([], $messages->get_messages());
        $this->assertFalse(feedback::escalated((int) $question->id));

        $this->assertTrue(feedback::record($draft, feedback::TEACHER));
        $sent = $messages->get_messages();
        $this->assertCount(1, $sent);
        $this->assertSame('pending', $sent[0]->eventtype);
        $this->assertSame('A student asks for a teacher in Deep Learning', $sent[0]->subject);
        $this->assertStringEndsWith('#p' . $draft->publishedpostid, $sent[0]->contexturl);
        $this->assertTrue(feedback::escalated((int) $question->id));
        $this->assertSame([(int) $draft->id], array_keys(feedback::waiting_for_teacher($courseid)));

        // The assistant stays out of the discussion...
        $forums = $this->getDataGenerator()->get_plugin_generator('mod_forum');
        $followup = $forums->create_post([
            'discussion' => $question->id, 'parent' => $question->firstpost, 'userid' => $setup['student']->id,
            'message' => '<p>And what is L2?</p>', 'created' => time() + 10,
        ]);
        $this->assertSame(responder::SKIPPED, responder::process((int) $followup->id));

        // ...and the request waits until a teacher replies.
        $forums->create_post([
            'discussion' => $question->id, 'parent' => $followup->id, 'userid' => $setup['teacher']->id,
            'message' => '<p>Let us talk about it in class.</p>', 'created' => time() + 20,
        ]);
        $this->assertSame([], feedback::waiting_for_teacher($courseid));

        $this->expectException(\coding_exception::class);
        feedback::record($draft, 'maybe');
    }

    /**
     * A question already answered in an earlier discussion gets a link to it, without an AI call; the same question
     * about another lab, or another question, gets an answer.
     */
    public function test_repeated_questions(): void {
        global $DB;
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum(['review' => 0]);
        $ai = $plugin->stub_ai([$plugin->ai_answer(), $plugin->ai_answer()]);
        $this->redirectMessages();
        $text = '<p>How does dropout reduce overfitting in lab 2?</p>';
        $first = $plugin->create_question($setup['forum'], $setup['student'], 'Dropout in lab 2', $text);
        $this->assertSame(responder::POSTED, responder::process((int) $first->firstpost));

        $other = $this->getDataGenerator()->create_and_enrol($setup['course'], 'student');
        $text = '<p>Why does dropout reduce the overfitting? (lab 2)</p>';
        $same = $plugin->create_question($setup['forum'], $other, 'Lab 2 dropout', $text);
        $this->assertSame(responder::POSTED, responder::process((int) $same->firstpost));
        $this->assertCount(1, $ai->prompts);
        $draft = $DB->get_record('local_aiforumassist_draft', ['postid' => $same->firstpost], '*', MUST_EXIST);
        $this->assertSame('duplicate', $draft->reason);
        $post = $DB->get_record('forum_posts', ['id' => $draft->publishedpostid], '*', MUST_EXIST);
        $this->assertStringContainsString('discuss.php?d=' . $first->id, $post->message);
        $this->assertStringContainsString('reply here with @Tiko and I will answer it', $post->message);

        // Another lab is another question, and a discussion pointed elsewhere is no answer to point to.
        $text = '<p>How does dropout reduce overfitting in lab 3?</p>';
        $lab3 = $plugin->create_question($setup['forum'], $other, 'Dropout in lab 3', $text);
        $discussion = $DB->get_record('forum_discussions', ['id' => $lab3->id]);
        $this->assertNull(duplicates::find($setup['course'], $discussion, 'Dropout in lab 3', $text));
        $this->assertSame(responder::POSTED, responder::process((int) $lab3->firstpost));
        $this->assertCount(2, $ai->prompts);
        $this->assertEquals($first->id, duplicates::find($setup['course'], null, '', 'Dropout, overfitting and lab 2?')->id);
    }

    /**
     * The answer is written in the language of the student's post; the course's language is only the fallback.
     */
    public function test_answer_in_the_language_of_the_question(): void {
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum();
        $ai = $plugin->stub_ai([$plugin->ai_answer()]);
        $this->redirectMessages();
        $question = $plugin->create_question($setup['forum'], $setup['student'], 'Dropout', '<p>¿Qué es el dropout?</p>');
        $this->assertSame(responder::DRAFTED, responder::process((int) $question->firstpost));
        $this->assertStringContainsString('Write the answer in the same language as the post you answer', $ai->prompts[0]);
        $this->assertStringContainsString('use the language with code "en"', preg_replace('/\s+/', ' ', $ai->prompts[0]));
        $this->assertStringContainsString('"language"', $ai->prompts[0]);

        // The AI says which language it wrote in; anything that is not a language code is ignored.
        $this->assertSame('es', question\answer::parse($plugin->ai_answer(['language' => 'ES']))->language);
        $this->assertSame('', question\answer::parse($plugin->ai_answer(['language' => 'Spanish']))->language);
        $this->assertSame('', question\answer::parse($plugin->ai_answer())->language);
    }

    /**
     * What the plugin adds to an answer it posts (the "More in" line, the AI note, the feedback links) follows the
     * language of the answer when the site has that language pack, and the course's otherwise.
     */
    public function test_additions_follow_the_answer_language(): void {
        global $DB;
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum(['review' => 0]);
        $plugin->stub_ai([$plugin->ai_answer(['language' => 'xx'])]);
        $this->redirectMessages();
        $question = $plugin->create_question($setup['forum'], $setup['student'], 'Dropout', '<p>What is dropout?</p>');
        $this->assertSame(responder::POSTED, responder::process((int) $question->firstpost));
        $draft = $DB->get_record('local_aiforumassist_draft', ['postid' => $question->firstpost], '*', MUST_EXIST);
        $post = $DB->get_field('forum_posts', 'message', ['id' => $draft->publishedpostid]);
        // No "xx" language pack: the course's language (English) is used.
        $this->assertStringContainsString(get_string('answer_sources', 'local_aiforumassist'), $post);
        $this->assertStringContainsString(get_string('feedback_teacher', 'local_aiforumassist'), $post);
    }
}
