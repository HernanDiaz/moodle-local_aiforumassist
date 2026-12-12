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

use local_aiforumassist\question\answer;
use local_aiforumassist\question\detector;
use local_aiforumassist\question\responder;

/**
 * Tests for answering questions: detecting them, reading the AI's answer, and the whole pipeline with a stub AI.
 *
 * @package    local_aiforumassist
 * @category   test
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_aiforumassist\question\detector
 * @covers     \local_aiforumassist\question\answer
 * @covers     \local_aiforumassist\question\responder
 * @covers     \local_aiforumassist\question\prompt
 */
final class question_test extends \advanced_testcase {
    /**
     * Questions, requests and problems are recognised with or without a question mark, also in chat spelling;
     * question words in the middle of a sentence, thank-you notes and announcements are not.
     */
    public function test_detector(): void {
        $this->assertTrue(detector::is_question('Lab', '<p>When is the lab due?</p>'));
        $this->assertTrue(detector::is_question('Duda', '<p>No entiendo el dropout</p>'));
        $this->assertTrue(detector::is_question('XOR', '<p>Como se resuelve el XOR con un perceptron</p>'));
        $this->assertTrue(detector::is_question('Tema 3', '<p>Necesito el enlace al cuaderno del tema 3</p>'));
        $this->assertTrue(detector::is_question('Práctica', '<p>Hola profe, cómo se entrega la práctica 2</p>'));
        $this->assertTrue(detector::is_question('Práctica', '<p>Hola profe como se entrega la práctica 2</p>'));
        $this->assertTrue(detector::is_question('Notebook', "<p>Hi all. I can't find the notebook for unit 3</p>"));
        $this->assertTrue(detector::is_question('Lab 2', '<p>Good morning. How long should the report be</p>'));
        $this->assertTrue(detector::is_question('Práctica 2', '<p>Pásame el código de la práctica 2, porfa</p>'));
        $this->assertTrue(detector::is_question('Lab 2', '<p>Anyone have the code for lab 2, send me it</p>'));
        $this->assertFalse(detector::is_question('Gracias', '<p>Muchas gracias por los materiales, están genial.</p>'));
        $this->assertFalse(detector::is_question('Re: Duda', '<p>Gracias, creo que ya lo entiendo.</p>'));
        $this->assertTrue(detector::is_question('Re: Duda', '<p>Gracias. Y en la práctica 3 hay que normalizar</p>'));
        $this->assertFalse(detector::is_question('Grupo', '<p>Hola a todos, os dejo el enlace que comenté en clase.</p>'));
        $this->assertFalse(detector::is_question('Thanks', '<p>Thanks, that is what I was missing.</p>'));
        $this->assertTrue(detector::is_question('Re: Duda', '<p>Gracias, pero no me funciona el enlace del tema 4</p>'));
        $this->assertTrue(detector::is_question('Re: Práctica 2', '<p>Quería preguntar una cosa del apartado b</p>'));
        $this->assertTrue(detector::is_question('Re: Práctica 2', '<p>No puedo entregarla</p>'));
        $this->assertTrue(detector::is_question('Re: Lab 2', "<p>Thanks. I can't open the notebook though</p>"));
        $this->assertTrue(detector::is_question('Re: Lab 2', '<p>ayudaaa sigue sin compilar</p>'));
        $this->assertTrue(detector::is_question('Re: Tema 2', '<p>vale y q es una función de activación</p>'));
        $this->assertFalse(detector::is_question('Re: Duda', '<p>Vale, mil gracias</p>'));
    }

    /**
     * The JSON answer is read even with code fences around it; labels in the text are removed.
     */
    public function test_answer_parsing(): void {
        $this->assertNull(answer::parse('Sorry, I cannot help.'));
        $fence = str_repeat(chr(96), 3);
        $answer = answer::parse($fence . "json\n" . json_encode([
            'is_question' => true, 'answerable' => true, 'graded_task_request' => false,
            'answer' => 'The perceptron is linear (see S3). An MLP adds hidden layers [S1].',
            'sources' => ['s3', 'A42', 'nonsense'],
        ]) . "\n" . $fence);
        $this->assertTrue($answer->answerable);
        $this->assertSame('The perceptron is linear. An MLP adds hidden layers.', $answer->text);
        $this->assertSame(['S3', 'A42'], $answer->sources);

        // An "answerable" verdict with no text is not answerable.
        $empty = answer::parse('{"is_question": true, "answerable": true, "answer": ""}');
        $this->assertFalse($empty->answerable);
    }

    /**
     * A student's question becomes a draft for the teacher, built from the course material, with the
     * student's name kept away from the AI and the source linked.
     */
    public function test_question_is_drafted(): void {
        global $DB;
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum();
        set_config('redactnames', 1, 'local_aicourseindex');
        $message = '<p>I am Irene Soler. What is dropout for?</p>';
        $discussion = $plugin->create_question($setup['forum'], $setup['student'], 'Dropout', $message);
        $ai = $plugin->stub_ai([$plugin->ai_answer()]);
        $messages = $this->redirectMessages();

        $this->assertSame(responder::DRAFTED, responder::process((int) $discussion->firstpost));

        $draft = $DB->get_record('local_aiforumassist_draft', ['postid' => $discussion->firstpost], '*', MUST_EXIST);
        $this->assertSame('answer', $draft->kind);
        $this->assertSame('pending', $draft->status);
        $this->assertSame((int) $setup['student']->id, (int) $draft->authorid);
        $this->assertStringContainsString('<p>Dropout switches off random neurons while training.</p>', $draft->message);
        $this->assertStringContainsString('Regularisation', $draft->message);
        $this->assertStringContainsString('/mod/page/view.php', $draft->message);
        $this->assertStringStartsWith('Regularisation (', json_decode($draft->sources)[0]->title);

        $this->assertCount(1, $ai->prompts);
        $this->assertStringContainsString('Dropout randomly switches off neurons', $ai->prompts[0]);
        $this->assertStringContainsString('I am [STUDENT]. What is dropout for?', $ai->prompts[0]);
        $this->assertStringNotContainsString('Soler', $ai->prompts[0]);
        $this->assertStringContainsString('If they answer only part of the question, answer that part', $ai->prompts[0]);
        $this->assertStringContainsString('If the student tells of a personal difficulty', $ai->prompts[0]);
        $this->assertStringContainsString('"for_teacher": false', $ai->prompts[0]);
        $calls = $DB->count_records('local_aicourseindex_log', ['component' => audit::COMPONENT, 'itemid' => $draft->id]);
        $this->assertSame(1, $calls);

        // The teacher is told there is a draft to review.
        $this->assertSame([(int) $setup['teacher']->id], array_map(fn($m) => (int) $m->useridto, $messages->get_messages()));
    }

    /**
     * A request for the solution of graded work, a question the materials do not answer, or a post about a personal
     * difficulty, goes to the teacher without a draft.
     */
    public function test_questions_the_assistant_hands_to_the_teacher(): void {
        global $DB;
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum();
        $graded = $plugin->create_question($setup['forum'], $setup['student'], 'Lab', '<p>Can someone share the solved lab?</p>');
        $unknown = $plugin->create_question($setup['forum'], $setup['student'], 'Exam', '<p>Is there an exam in June?</p>');
        $personal = $plugin->create_question($setup['forum'], $setup['student'], 'Help', '<p>I am stressed, I may quit</p>');
        $plugin->stub_ai([
            $plugin->ai_answer(['answerable' => false, 'graded_task_request' => true, 'answer' => '']),
            $plugin->ai_answer(['answerable' => false, 'answer' => '']),
            $plugin->ai_answer(['is_question' => false, 'for_teacher' => true, 'answer' => '']),
        ]);

        $this->assertSame(responder::NEEDS_TEACHER, responder::process((int) $graded->firstpost));
        $this->assertSame(responder::NEEDS_TEACHER, responder::process((int) $unknown->firstpost));
        $this->assertSame(responder::NEEDS_TEACHER, responder::process((int) $personal->firstpost));

        $reason = fn($discussion) => $DB->get_field('local_aiforumassist_draft', 'reason', ['postid' => $discussion->firstpost]);
        $this->assertSame('graded_task', $reason($graded));
        $this->assertSame('not_in_materials', $reason($unknown));
        $this->assertSame('for_teacher', $reason($personal));
        $this->assertNull($DB->get_field('local_aiforumassist_draft', 'message', ['postid' => $unknown->firstpost]));
    }

    /**
     * No AI call when there is nothing to answer: a thank-you reply, a teacher already replied, a teacher's own post,
     * or a forum where the assistant is off.
     */
    public function test_nothing_to_answer(): void {
        global $DB;
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum();
        $ai = $plugin->stub_ai([$plugin->ai_answer()]);

        $discussion = $plugin->create_question($setup['forum'], $setup['student'], 'Slides', '<p>Where are the slides?</p>');
        $thanks = $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_post([
            'discussion' => $discussion->id, 'parent' => $discussion->firstpost, 'userid' => $setup['student']->id,
            'subject' => 'Re: Slides', 'message' => '<p>Found them, thank you!</p>', 'created' => time() + 1,
        ]);
        $this->assertSame(responder::NOT_QUESTION, responder::process((int) $thanks->id));

        $answered = $plugin->create_question($setup['forum'], $setup['student'], 'Lab', '<p>When is lab 2 due?</p>');
        $this->getDataGenerator()->get_plugin_generator('mod_forum')->create_post([
            'discussion' => $answered->id, 'parent' => $answered->firstpost, 'userid' => $setup['teacher']->id,
            'message' => 'On Friday.', 'created' => time() + 1,
        ]);
        $this->assertSame(responder::SKIPPED, responder::process((int) $answered->firstpost));

        $byteacher = $plugin->create_question($setup['forum'], $setup['teacher'], 'Welcome', '<p>Any questions so far?</p>');
        $this->assertSame(responder::SKIPPED, responder::process((int) $byteacher->firstpost));

        course_config::set_active_forums((int) $setup['course']->id, []);
        $off = $plugin->create_question($setup['forum'], $setup['student'], 'Lab', '<p>When is lab 3 due?</p>');
        $this->assertSame(responder::SKIPPED, responder::process((int) $off->firstpost));

        $this->assertSame([], $ai->prompts);
        $this->assertSame(0, $DB->count_records('local_aiforumassist_draft'));
    }

    /**
     * A new discussion goes to the AI even when it does not look like a question, and the AI decides: many questions
     * are written without a question mark or a question word.
     */
    public function test_new_discussions_go_to_the_ai(): void {
        global $DB;
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum();
        $ai = $plugin->stub_ai([$plugin->ai_answer(), $plugin->ai_answer(['is_question' => false, 'answer' => ''])]);
        $this->redirectMessages();

        $this->assertFalse(detector::is_question('Optimisers', '<p>Entre Adam y SGD cuál es mejor</p>'));
        $question = $plugin->create_question(
            $setup['forum'],
            $setup['student'],
            'Optimisers',
            '<p>Entre Adam y SGD cuál es mejor</p>'
        );
        $this->assertSame(responder::DRAFTED, responder::process((int) $question->firstpost));

        $news = $plugin->create_question($setup['forum'], $setup['student'], 'Article', '<p>Comparto este artículo</p>');
        $this->assertSame(responder::NOT_QUESTION, responder::process((int) $news->firstpost));
        $this->assertCount(2, $ai->prompts);
        $this->assertFalse($DB->record_exists('local_aiforumassist_draft', ['postid' => $news->firstpost]));
    }

    /**
     * A very long post (pasted code, an error trace) is shortened in the prompt, keeping its beginning and its end,
     * so the prompt stays within what AI providers accept.
     */
    public function test_long_posts_are_shortened(): void {
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum();
        $ai = $plugin->stub_ai([$plugin->ai_answer()]);
        $this->redirectMessages();
        $trace = str_repeat("File \"model.py\", line 12, in fit\n", 400);
        $message = '<p>My training fails with this trace:</p><pre>' . $trace . '</pre><p>ValueError: shapes do not match. Why?</p>';
        $question = $plugin->create_question($setup['forum'], $setup['student'], 'Training error', $message);

        $this->assertSame(responder::DRAFTED, responder::process((int) $question->firstpost));
        $prompt = $ai->prompts[0];
        $this->assertStringContainsString('My training fails with this trace:', $prompt);
        $this->assertStringContainsString('ValueError: shapes do not match. Why?', $prompt);
        $this->assertStringContainsString('[…]', $prompt);
        $this->assertLessThan(\core_text::strlen($trace), \core_text::strlen($prompt));
    }

    /**
     * A passing AI failure (rate limit) leaves no draft, so the task is retried; other failures go to the teacher.
     */
    public function test_ai_failures(): void {
        global $DB;
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum();
        $question = $plugin->create_question($setup['forum'], $setup['student'], 'Dropout', '<p>What is dropout?</p>');
        $this->expectOutputRegex('/post \d+: retry/');

        $plugin->stub_ai([null], '429: Rate limit reached for model on tokens per minute');
        $this->assertSame(responder::RETRY, responder::process((int) $question->firstpost));
        $this->assertSame(0, $DB->count_records('local_aiforumassist_draft'));

        $task = new task\answer_question();
        $task->set_custom_data(['postid' => (int) $question->firstpost]);
        $plugin->stub_ai([null], '429: Rate limit reached');
        try {
            $task->execute();
            $this->fail('The task should fail so that Moodle retries it.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_retry', $e->errorcode);
        }

        $plugin->stub_ai([null], '401: Incorrect API key provided');
        $this->assertSame(responder::NEEDS_TEACHER, responder::process((int) $question->firstpost));
        $this->assertSame('ai_error', $DB->get_field('local_aiforumassist_draft', 'reason', ['postid' => $question->firstpost]));
    }

    /**
     * Over the daily limit, questions go to the teacher without calling the AI.
     */
    public function test_daily_limit(): void {
        global $DB;
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum();
        set_config('dailylimit', 1, 'local_aiforumassist');
        $ai = $plugin->stub_ai([$plugin->ai_answer(), $plugin->ai_answer()]);
        $first = $plugin->create_question($setup['forum'], $setup['student'], 'One', '<p>What is dropout?</p>');
        $second = $plugin->create_question($setup['forum'], $setup['student'], 'Two', '<p>What is L2?</p>');

        $this->assertSame(responder::DRAFTED, responder::process((int) $first->firstpost));
        $this->assertSame(responder::NEEDS_TEACHER, responder::process((int) $second->firstpost));
        $this->assertCount(1, $ai->prompts);
        $this->assertSame('daily_limit', $DB->get_field('local_aiforumassist_draft', 'reason', ['postid' => $second->firstpost]));
    }
}
