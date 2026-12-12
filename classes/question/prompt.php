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

namespace local_aiforumassist\question;

use local_aiforumassist\course_config;

/**
 * The prompt that asks the AI to draft an answer to a student's forum question.
 *
 * The instructions are in English (models follow them best); the answer is written in the course's language, which
 * the whole class reads in the forum and the materials are in, whatever the language of the post.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class prompt {
    /**
     * Build the prompt.
     *
     * @param string $facts Course fact sheet (course_facts::build()).
     * @param \stdClass[] $chunks Material fragments, in the order they are labelled S1, S2...
     * @param array[] $thread Posts of the discussion up to the question: role, time, subject, text (names replaced).
     * @param string $language Language code of the course: the answer is written in it.
     * @param string $helplevel guide | explain.
     * @param string $instruction Institution-wide instruction from the site settings ('' for none).
     * @param bool $direct The reply is posted by the assistant straight away, not reviewed by the teacher first.
     * @param string $notes The teacher's notes for the assistant ('' for none).
     * @return string
     */
    public static function build(
        string $facts,
        array $chunks,
        array $thread,
        string $language,
        string $helplevel,
        string $instruction = '',
        bool $direct = false,
        string $notes = ''
    ): string {
        $help = $helplevel === 'explain'
            ? 'You may explain concepts in detail, with examples, as long as the materials support the explanation.'
            : 'Keep explanations short and point the student to the exact part of the materials where the answer is, '
                . 'so they read it themselves.';
        $placeholder = \local_aicourseindex\name_redactor::PLACEHOLDER;

        $who = $direct
            ? "Write the reply. It is posted in the forum straight away under your name, with a note below it saying\n"
                . "that you are an AI, and the teacher can read it.\n\n"
            : "Draft a reply for the teacher, who will review it before anything is published.\n\n";
        $signature = $direct
            ? "   Do not sign it and do not say that you are an AI: the note below the reply already says so.\n"
            : "   Do not sign it and do not mention that you are an AI: the teacher publishes it.\n";
        $out = "You are " . \local_aiforumassist\tiko::name()
            . ", the teaching assistant of a Moodle course. A student asked something in a course forum.\n"
            . $who
            . "Rules:\n"
            . "1. Use ONLY the course information below: the course facts, the teacher's notes and the excerpts of\n"
            . "   the course materials. If they do not contain what is needed to answer, set \"answerable\" to false\n"
            . "   and leave \"answer\" empty. If they answer only part of the question, answer that part and say\n"
            . "   plainly that the rest is not in the course materials. Never fill gaps with outside knowledge, and\n"
            . "   never invent dates, rules or requirements.\n"
            . "2. If the student asks for the solution, answers or code of a graded activity (assignment, quiz, exam,\n"
            . "   final project), set \"graded_task_request\" to true and leave \"answer\" empty.\n"
            . "3. If the post is not a question or a request for help (a greeting, thanks, the student's own opinion,\n"
            . "   an announcement), set \"is_question\" to false. A question about something outside the course, or one\n"
            . "   that asks for your opinion, is still a question. If the student tells of a personal difficulty\n"
            . "   (stress, health, thinking of leaving the course), set \"for_teacher\" to true and leave \"answer\" empty:\n"
            . "   a teacher answers that.\n"
            . "4. " . $help . "\n"
            . "5. Write the answer in the language with code \"" . $language . "\", the language of the course, even when\n"
            . "   the post is in another language. Use a friendly, clear tone, address the student\n"
            . "   directly, and write at most 200 words. Do not greet with a name: names were replaced with "
            . $placeholder . ".\n"
            . $signature
            . "6. List in \"sources\" the labels of the excerpts (S1, S2...) and activities (A followed by a number) you used.\n"
            . "   The teacher's notes have no label. Never write labels in the answer itself: the system adds links to\n"
            . "   the sources below it.\n";
        if (trim($instruction) !== '') {
            $out .= "\nInstitution's instruction:\n" . trim($instruction) . "\n";
        }

        $out .= "\n=== COURSE FACTS ===\n" . $facts . "\n";
        $notes = trim(\core_text::substr($notes, 0, \local_aicourseindex\notes::MAX_LENGTH));
        if ($notes !== '') {
            $out .= "\n=== TEACHER'S NOTES (what the teacher told you that is not in the materials) ===\n" . $notes . "\n";
        }
        $out .= "\n=== EXCERPTS OF THE COURSE MATERIALS ===\n";
        if (!$chunks) {
            $out .= "(no excerpt matched the question)\n";
        }
        foreach (array_values($chunks) as $i => $chunk) {
            $out .= "[S" . ($i + 1) . "] " . $chunk->title . "\n" . $chunk->content . "\n\n";
        }

        $out .= "=== FORUM DISCUSSION (the last post is the one to answer) ===\n";
        foreach ($thread as $i => $post) {
            $out .= "Post " . ($i + 1) . " by a " . $post['role'] . ", " . $post['time'] . "\n"
                . "Subject: " . $post['subject'] . "\n" . $post['text'] . "\n\n";
        }

        $out .= "=== OUTPUT ===\n"
            . "Return only a JSON object, with no text before or after it and no code fences:\n"
            . '{"is_question": true, "answerable": true, "graded_task_request": false, "for_teacher": false, '
            . '"answer": "...", "sources": ["S1", "A42"]}' . "\n"
            . "In \"answer\", separate paragraphs with a blank line; plain text, no Markdown.\n";
        return $out;
    }
}
