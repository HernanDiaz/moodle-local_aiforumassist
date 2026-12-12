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

use local_aicourseindex\ai\client;
use local_aiforumassist\audit;
use local_aicourseindex\content\course_facts;
use local_aicourseindex\content\indexer;
use local_aicourseindex\content\retriever;
use local_aiforumassist\course_config;
use local_aiforumassist\feedback;
use local_aicourseindex\name_redactor;
use local_aiforumassist\notifier;
use local_aiforumassist\publisher;
use local_aiforumassist\tiko;
use local_aicourseindex\notes;

/**
 * Turns a student's forum question into an answer, or into a notice that the question needs the teacher
 * (not in the materials, a graded task, better for a teacher, the AI failed, the daily limit).
 *
 * In forums where the teacher reviews the answers, the answer is a draft the teacher publishes. In forums where
 * the assistant answers by itself, it posts the answer straight away, unless a teacher has already taken part in
 * the discussion. A question already answered in an earlier discussion gets a link to it instead of an answer.
 *
 * Students can call the assistant by its name ("@Tiko") to have a post answered even when it does not look
 * like a question, and write "#noIA" so that it does not answer; after asking for a teacher instead of the
 * assistant, it stays out of the discussion unless they call it again.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class responder {
    /** Outcomes of process(), for logs and tests. */
    public const DRAFTED = 'drafted';
    /** The assistant posted the answer in the forum. */
    public const POSTED = 'posted';
    /** The question needs the teacher (a draft of kind "question" was stored). */
    public const NEEDS_TEACHER = 'needs_teacher';
    /** The post is not a question. */
    public const NOT_QUESTION = 'not_question';
    /**
     * Nothing to do: the post is gone, the forum is off, a teacher answered, it was handled already, or the
     * student asked the assistant not to answer or asked for a teacher.
     */
    public const SKIPPED = 'skipped';
    /** The AI provider failed for a passing reason (rate limit, server error, network): try again later. */
    public const RETRY = 'retry';

    /** Most characters of the post to answer sent to the AI (pasted code and error traces can be very long). */
    private const MAX_QUESTION_CHARS = 4000;

    /** Most characters of each earlier post of the discussion sent to the AI. */
    private const MAX_EARLIER_CHARS = 1000;

    /** Characters for the discussion and the excerpts together; the excerpts get what the discussion leaves. */
    private const MAX_CONTEXT_CHARS = 14000;

    /** Fewest characters of excerpts, however long the discussion. */
    private const MIN_EXCERPT_CHARS = 4000;

    /**
     * Handle one forum post.
     *
     * @param int $postid The student's post.
     * @return string One of the outcome constants.
     */
    public static function process(int $postid): string {
        global $DB;
        $post = $DB->get_record('forum_posts', ['id' => $postid]);
        $discussion = $post ? $DB->get_record('forum_discussions', ['id' => $post->discussion]) : null;
        if (!$post || !$discussion || !empty($post->deleted) || !empty($post->privatereplyto)) {
            return self::SKIPPED;
        }
        $course = get_course($discussion->course);
        $config = course_config::get((int) $course->id);
        $mode = course_config::answers_in_forum($course, (int) $discussion->forum)
            ? course_config::forum_mode((int) $course->id, (int) $discussion->forum)
            : null;
        if (!$mode) {
            return self::SKIPPED;
        }
        $context = \context_course::instance($course->id);
        $handled = $DB->record_exists('local_aiforumassist_draft', ['postid' => $post->id]);
        if ($handled || self::is_staff((int) $post->userid, $context)) {
            return self::SKIPPED;
        }
        $thread = $DB->get_records_select(
            'forum_posts',
            'discussion = ? AND deleted = 0 AND privatereplyto = 0',
            [$discussion->id],
            'created, id'
        );
        foreach ($thread as $other) {
            if ($other->created > $post->created && self::is_staff((int) $other->userid, $context)) {
                return self::SKIPPED; // A teacher already answered.
            }
        }
        $earlier = array_filter($thread, fn($other) => $other->created < $post->created || $other->id == $post->id);
        $mentioned = tiko::is_mentioned($post->subject . "\n" . $post->message);
        if (!$mentioned && (self::declined($earlier) || feedback::escalated((int) $discussion->id))) {
            return self::SKIPPED;
        }
        // A new discussion always goes to the AI, which says whether it is a question; replies ("thanks", "ok")
        // are filtered first, to save the call.
        if (!$mentioned && $post->parent && !detector::is_question((string) $post->subject, (string) $post->message)) {
            return self::NOT_QUESTION;
        }

        // The assistant posts by itself only in forums where it answers directly, and while no teacher is in the
        // discussion.
        $direct = $mode === course_config::MODE_AUTO && !self::teacher_in_thread($thread, $context);
        if (!$mentioned && !$post->parent) {
            $same = duplicates::find($course, $discussion, (string) $post->subject, (string) $post->message);
            if ($same) {
                $message = duplicates::message($same, $direct, course_config::language($course));
                $draft = self::store($course, $discussion, $post, 'answer', 'duplicate', $message, []);
                return self::deliver($draft, $direct, $config);
            }
        }

        $limit = (int) get_config('local_aiforumassist', 'dailylimit');
        if ($limit > 0 && audit::answer_calls_since((int) $course->id, time() - DAYSECS) >= $limit) {
            self::store_question($course, $discussion, $post, 'daily_limit');
            return self::NEEDS_TEACHER;
        }

        if (!indexer::last_indexed((int) $course->id)) {
            indexer::index_course((int) $course->id);
        }
        [$promptthread, $query] = self::thread_for_prompt($earlier, $context);
        [$prompt, $chunks, $facts, $language] = self::build_prompt($course, $config, $promptthread, $query, $direct);

        $result = client::generate($context->id, tiko::user_id(), $prompt);
        $logid = audit::ai_call((int) $course->id, 'answer', $prompt, $result);
        if (!$result->success && self::is_transient((string) $result->error)) {
            return self::RETRY;
        }
        $answer = $result->success ? answer::parse($result->text) : null;
        if (!$answer) {
            $draftid = self::store_question($course, $discussion, $post, 'ai_error');
            audit::set_draft($logid, $draftid);
            return self::NEEDS_TEACHER;
        }
        // A personal difficulty: the draft says only that a teacher should answer, not why.
        if ($answer->forteacher) {
            $draftid = self::store_question($course, $discussion, $post, 'for_teacher');
            audit::set_draft($logid, $draftid);
            return self::NEEDS_TEACHER;
        }
        if (!$answer->isquestion) {
            return self::NOT_QUESTION;
        }
        if ($answer->gradedtask || !$answer->answerable) {
            $reason = $answer->gradedtask ? 'graded_task' : 'not_in_materials';
            $draftid = self::store_question($course, $discussion, $post, $reason);
            audit::set_draft($logid, $draftid);
            return self::NEEDS_TEACHER;
        }

        $sources = self::sources($answer->sources, array_values($chunks), $facts['activities']);
        $draft = self::store(
            $course,
            $discussion,
            $post,
            'answer',
            $mode === course_config::MODE_AUTO && !$direct ? 'teacher_replied' : null,
            self::html($answer->text, $sources, $language),
            $sources
        );
        audit::set_draft($logid, $draft->id);
        return self::deliver($draft, $direct, $config);
    }

    /**
     * What the assistant would answer to a question, so the teacher can try it: nothing is stored, posted or
     * notified. The AI call is logged as "preview", made for the teacher, and does not count for the daily limit.
     *
     * @param \stdClass $course The course.
     * @param string $question The question, as a student would write it (plain text).
     * @param int $userid The teacher trying it.
     * @return \stdClass duplicate (earlier discussion it would point to, or null), outcome (answer | not_question |
     *     for_teacher | graded_task | not_in_materials | ai_error), html (the answer with its sources), fragments (titles of the
     *     excerpts sent to the AI), error (or null).
     */
    public static function preview(\stdClass $course, string $question, int $userid): \stdClass {
        $config = course_config::get((int) $course->id);
        if (!indexer::last_indexed((int) $course->id)) {
            indexer::index_course((int) $course->id);
        }
        $question = trim($question);
        $thread = [['role' => 'student', 'time' => userdate(time(), '%Y-%m-%d %H:%M'), 'subject' => '', 'text' => $question]];
        $direct = in_array(course_config::MODE_AUTO, course_config::active_forum_modes((int) $course->id), true);
        [$prompt, $chunks, $facts, $language] = self::build_prompt($course, $config, $thread, $question, $direct);

        $result = client::generate(\context_course::instance($course->id)->id, $userid, $prompt);
        audit::ai_call((int) $course->id, 'preview', $prompt, $result, 0, $userid);

        $out = (object) [
            'duplicate' => duplicates::find($course, null, '', s($question)),
            'outcome' => 'ai_error',
            'html' => '',
            'fragments' => array_map(fn($chunk) => (string) $chunk->title, array_values($chunks)),
            'error' => $result->success ? null : (string) $result->error,
        ];
        $answer = $result->success ? answer::parse($result->text) : null;
        if (!$answer) {
            return $out;
        }
        if ($answer->forteacher) {
            $out->outcome = 'for_teacher';
        } else if (!$answer->isquestion) {
            $out->outcome = 'not_question';
        } else if ($answer->gradedtask) {
            $out->outcome = 'graded_task';
        } else if (!$answer->answerable) {
            $out->outcome = 'not_in_materials';
        } else {
            $out->outcome = 'answer';
            $sources = self::sources($answer->sources, array_values($chunks), $facts['activities']);
            $out->html = self::html($answer->text, $sources, $language);
        }
        return $out;
    }

    /**
     * The prompt for a discussion, with the fragments, the fact sheet and the course language it was built with.
     *
     * @param \stdClass $course The course.
     * @param \stdClass $config The course's settings.
     * @param array[] $thread Posts for the prompt (thread_for_prompt()).
     * @param string $query Text to search the materials with.
     * @param bool $direct The assistant posts the answer itself.
     * @return array{0: string, 1: \stdClass[], 2: array, 3: string}
     */
    private static function build_prompt(
        \stdClass $course,
        \stdClass $config,
        array $thread,
        string $query,
        bool $direct
    ): array {
        $last = count($thread) - 1;
        $used = 0;
        foreach ($thread as $i => $post) {
            $thread[$i]['text'] = self::shorten($post['text'], $i === $last ? self::MAX_QUESTION_CHARS : self::MAX_EARLIER_CHARS);
            $used += \core_text::strlen($thread[$i]['subject'] . $thread[$i]['text']);
        }
        $room = max(self::MIN_EXCERPT_CHARS, self::MAX_CONTEXT_CHARS - $used);
        $chunks = retriever::search((int) $course->id, self::shorten($query, self::MAX_QUESTION_CHARS), 6, $room);
        $facts = course_facts::build($course, time());
        $language = course_config::language($course);
        $prompt = prompt::build(
            $facts['text'],
            $chunks,
            $thread,
            $language,
            (string) $config->helplevel,
            (string) get_config('local_aiforumassist', 'instruction'),
            $direct,
            notes::get((int) $course->id)
        );
        return [$prompt, $chunks, $facts, $language];
    }

    /**
     * A text cut to a length, keeping its beginning and its end (where a pasted error trace says what failed and the
     * student usually asks).
     *
     * @param string $text Text.
     * @param int $max Most characters.
     * @return string
     */
    private static function shorten(string $text, int $max): string {
        if (\core_text::strlen($text) <= $max) {
            return $text;
        }
        $head = (int) ($max * 2 / 3);
        return rtrim(\core_text::substr($text, 0, $head)) . "\n[…]\n"
            . ltrim(\core_text::substr($text, -($max - $head)));
    }

    /**
     * Post an answer as the assistant, or leave it to the teacher, and tell the teachers.
     *
     * @param \stdClass $draft The answer.
     * @param bool $direct The assistant posts it.
     * @param \stdClass $config The course's settings (with a weekly summary, no notification per answer).
     * @return string POSTED or DRAFTED.
     */
    private static function deliver(\stdClass $draft, bool $direct, \stdClass $config): string {
        if ($direct) {
            try {
                $postid = publisher::autopost_answer($draft);
                if (!$config->summary) {
                    notifier::posted($draft, $postid);
                }
                return self::POSTED;
            } catch (\Throwable $e) {
                // The draft stays pending, so the teacher still gets the answer to publish.
                debugging('local_aiforumassist: the assistant could not post the answer: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
        notifier::pending($draft);
        return self::DRAFTED;
    }

    /**
     * Whether a post of the discussion so far asks the assistant not to answer ("#noIA").
     *
     * @param \stdClass[] $posts Posts up to the question.
     * @return bool
     */
    private static function declined(array $posts): bool {
        foreach ($posts as $post) {
            if (tiko::is_declined($post->subject . "\n" . $post->message)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether someone from the teaching staff (not the assistant) has posted in the discussion.
     *
     * @param \stdClass[] $thread Posts of the discussion.
     * @param \context_course $context Course context.
     * @return bool
     */
    private static function teacher_in_thread(array $thread, \context_course $context): bool {
        foreach ($thread as $other) {
            if ((int) $other->userid !== tiko::user_id() && self::is_staff((int) $other->userid, $context)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether an AI error is likely to pass if the call is repeated later: a rate limit (429), a server
     * error (5xx), an overloaded or unavailable service, a timeout or a network failure. Other errors (a wrong API
     * key, a removed model) need a person.
     *
     * @param string $error Error message from the AI subsystem.
     * @return bool
     */
    public static function is_transient(string $error): bool {
        $pattern = '/\b(?:429|5\d\d)\b|rate.?limit|too many requests|timed? ?out|connection|could not resolve|curl|'
            . 'unavailable|overloaded/i';
        return preg_match($pattern, $error) === 1;
    }

    /**
     * Whether a user is teaching staff of the course (editing or non-editing teacher, manager) or the assistant
     * itself: their posts are not questions to answer.
     *
     * @param int $userid User.
     * @param \context_course $context Course context.
     * @return bool
     */
    private static function is_staff(int $userid, \context_course $context): bool {
        return $userid === tiko::user_id() || course_config::is_teaching_staff($userid, $context);
    }

    /**
     * Posts for the prompt, with students' names replaced, and the search query (the question itself).
     *
     * @param \stdClass[] $posts Posts up to the question, oldest first.
     * @param \context_course $context Course context.
     * @return array{0: array[], 1: string}
     */
    private static function thread_for_prompt(array $posts, \context_course $context): array {
        $authors = array_unique(array_map(fn($p) => (int) $p->userid, $posts));
        $students = array_filter($authors, fn($id) => !self::is_staff($id, $context));
        [$names, $identifiers] = name_redactor::is_enabled() ? name_redactor::terms_for_users($students) : [[], []];
        $clean = fn(string $text): string => name_redactor::redact($text, $names, $identifiers);

        $thread = [];
        $query = '';
        foreach ($posts as $post) {
            $subject = $clean(format_string($post->subject));
            $text = $clean(trim(content_to_text((string) $post->message, $post->messageformat)));
            $role = self::is_staff((int) $post->userid, $context) ? 'teacher' : 'student';
            $thread[] = [
                'role' => (int) $post->userid === tiko::user_id() ? 'assistant (you, ' . tiko::name() . ')' : $role,
                'time' => userdate($post->created, '%Y-%m-%d %H:%M'),
                'subject' => $subject,
                'text' => $text,
            ];
            $query = $subject . ' ' . $text;
        }
        return [$thread, $query];
    }

    /**
     * The sources the AI cited, as course modules: fragment labels map to their activity, activity labels to themselves.
     *
     * @param string[] $labels Labels from the AI ("S2", "A42").
     * @param \stdClass[] $chunks Fragments in prompt order (S1 = index 0).
     * @param array $activities Activities from the fact sheet, by cmid: [title, url].
     * @return array[] Unique list of ['cmid' => int, 'title' => string].
     */
    private static function sources(array $labels, array $chunks, array $activities): array {
        $sources = [];
        foreach ($labels as $label) {
            $number = (int) substr($label, 1);
            $cmid = $label[0] === 'S' ? (int) ($chunks[$number - 1]->cmid ?? 0) : $number;
            if ($cmid && isset($activities[$cmid])) {
                $sources[$cmid] = ['cmid' => $cmid, 'title' => $activities[$cmid]['title']];
            }
        }
        return array_values($sources);
    }

    /**
     * The drafted reply as HTML: the answer's paragraphs, then links to its sources.
     *
     * @param string $text Answer text, paragraphs separated by blank lines.
     * @param array[] $sources ['cmid', 'title'] list.
     * @param string $language Course language, for the "More in" line.
     * @return string
     */
    public static function html(string $text, array $sources, string $language): string {
        $html = '';
        foreach (preg_split('/\R\s*\R/u', trim($text)) as $paragraph) {
            $html .= '<p>' . nl2br(s(trim($paragraph)), false) . '</p>';
        }
        if ($sources) {
            $links = [];
            foreach ($sources as $source) {
                $url = new \moodle_url('/mod/' . self::modname($source['cmid']) . '/view.php', ['id' => $source['cmid']]);
                $links[] = '<li>' . \html_writer::link($url, s($source['title'])) . '</li>';
            }
            $label = get_string_manager()->get_string('answer_sources', 'local_aiforumassist', null, $language);
            $html .= '<p>' . s($label) . '</p><ul>' . implode('', $links) . '</ul>';
        }
        return $html;
    }

    /**
     * Module type name of a course module.
     *
     * @param int $cmid Course module.
     * @return string
     */
    private static function modname(int $cmid): string {
        global $DB;
        return (string) $DB->get_field_sql(
            'SELECT m.name FROM {course_modules} cm JOIN {modules} m ON m.id = cm.module WHERE cm.id = ?',
            [$cmid]
        );
    }

    /**
     * Store a question the assistant cannot answer, and tell the teachers.
     *
     * @param \stdClass $course Course.
     * @param \stdClass $discussion Discussion.
     * @param \stdClass $post The student's post.
     * @param string $reason not_in_materials | graded_task | for_teacher | ai_error | daily_limit.
     * @return int Draft id.
     */
    private static function store_question(\stdClass $course, \stdClass $discussion, \stdClass $post, string $reason): int {
        $draft = self::store($course, $discussion, $post, 'question', $reason, null, []);
        notifier::pending($draft);
        return (int) $draft->id;
    }

    /**
     * Insert a draft row.
     *
     * @param \stdClass $course Course.
     * @param \stdClass $discussion Discussion.
     * @param \stdClass $post The student's post.
     * @param string $kind answer | question.
     * @param string|null $reason Why it needs the teacher (kind question), or duplicate | teacher_replied (kind answer).
     * @param string|null $message Drafted HTML (kind answer).
     * @param array[] $sources Sources of the answer.
     * @return \stdClass The stored row.
     */
    private static function store(
        \stdClass $course,
        \stdClass $discussion,
        \stdClass $post,
        string $kind,
        ?string $reason,
        ?string $message,
        array $sources
    ): \stdClass {
        global $DB;
        $re = get_string('re', 'forum');
        $subject = str_starts_with((string) $post->subject, $re) ? $post->subject : $re . ' ' . $post->subject;
        $now = time();
        $draft = (object) [
            'courseid' => $course->id, 'kind' => $kind, 'status' => 'pending', 'forumid' => $discussion->forum,
            'discussionid' => $discussion->id, 'postid' => $post->id, 'authorid' => $post->userid, 'reason' => $reason,
            'subject' => \core_text::substr($subject, 0, 255), 'message' => $message,
            'sources' => $sources ? json_encode($sources) : null, 'feedback' => null, 'timefeedback' => 0,
            'publishedpostid' => 0, 'decidedby' => 0, 'timedecided' => 0, 'timecreated' => $now, 'timemodified' => $now,
        ];
        $draft->id = $DB->insert_record('local_aiforumassist_draft', $draft);
        return $draft;
    }
}
