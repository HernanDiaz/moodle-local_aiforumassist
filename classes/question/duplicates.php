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

use local_aiforumassist\content\retriever;
use local_aiforumassist\course_config;
use local_aiforumassist\tiko;

/**
 * Finds an earlier discussion that asks the same as a new one and already has an answer, so the student is
 * pointed to it instead of getting the same answer again.
 *
 * The comparison is lexical and strict: the two questions must have the same words (without case, accents,
 * greetings or common words) and the same numbers. Question words and negations count, so "when" and "where",
 * or "se puede" and "no se puede", are different questions, and so are "práctica 2" and "práctica 3". A repeat
 * that is not caught only costs an AI call; a different question taken for a repeat would send the student to a
 * discussion that does not answer them.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class duplicates {
    /** Most recent discussions compared. */
    private const MAX_CANDIDATES = 300;

    /** Fewest words a question must have to be compared: shorter ones say too little. */
    private const MIN_WORDS = 3;

    /** Question words and negations (without accents), kept although the search drops them as common words. */
    private const KEEP = [
        'no', 'ni', 'nunca', 'sin', 'que', 'como', 'cuando', 'donde', 'cual', 'cuales', 'cuanto', 'cuanta', 'cuantos',
        'cuantas', 'quien', 'quienes', 'porque', 'not', 'never', 'without', 'what', 'how', 'when', 'where', 'which',
        'who', 'whom', 'whose', 'why',
    ];

    /**
     * An earlier discussion of the course's active forums that asks the same and has an answer from the teaching
     * staff, or from the assistant when the student did not ask for a teacher instead.
     *
     * @param \stdClass $course The course.
     * @param \stdClass|null $discussion The new discussion (only earlier ones of its group are compared), or null
     *     to compare with all discussions open to everyone (the teacher's preview).
     * @param string $subject Subject of the question.
     * @param string $message Message of the question (HTML).
     * @return \stdClass|null Row of {forum_discussions}.
     */
    public static function find(\stdClass $course, ?\stdClass $discussion, string $subject, string $message): ?\stdClass {
        global $DB;
        $question = self::words($subject . "\n" . $message);
        $forums = course_config::active_forums((int) $course->id);
        if (count($question[0]) < self::MIN_WORDS || !$forums) {
            return null;
        }
        [$insql, $params] = $DB->get_in_or_equal($forums, SQL_PARAMS_NAMED);
        $params += ['course' => $course->id, 'now1' => time(), 'now2' => time(), 'group' => -1];
        $where = '';
        if ($discussion) {
            $where = 'AND fd.id < :before';
            $params['before'] = $discussion->id;
            $params['ownergroup'] = (int) $discussion->groupid;
            $where .= ' AND (fd.groupid = :group OR fd.groupid = :ownergroup)';
        } else {
            $where .= ' AND fd.groupid = :group';
        }
        $candidates = $DB->get_records_sql(
            "SELECT fd.id, fd.name, fd.forum, p.subject, p.message
               FROM {forum_discussions} fd
               JOIN {forum_posts} p ON p.id = fd.firstpost
              WHERE fd.course = :course AND fd.forum $insql $where
                AND p.deleted = 0 AND p.privatereplyto = 0
                AND (fd.timestart = 0 OR fd.timestart <= :now1) AND (fd.timeend = 0 OR fd.timeend > :now2)
           ORDER BY fd.id DESC",
            $params,
            0,
            self::MAX_CANDIDATES
        );

        $context = \context_course::instance($course->id);
        foreach ($candidates as $candidate) {
            $other = self::words($candidate->subject . "\n" . $candidate->message);
            if (self::same($question, $other) && self::answered((int) $candidate->id, $context)) {
                return $DB->get_record('forum_discussions', ['id' => $candidate->id]);
            }
        }
        return null;
    }

    /**
     * Whether two questions ask the same: the same words and the same numbers.
     *
     * @param array $one Words and numbers of a question (words()).
     * @param array $other Words and numbers of the other question.
     * @return bool
     */
    private static function same(array $one, array $other): bool {
        [$words, $numbers] = $one;
        [$otherwords, $othernumbers] = $other;
        return count($words) >= self::MIN_WORDS && $numbers == $othernumbers
            && count($words) === count($otherwords) && !array_diff_key($words, $otherwords);
    }

    /**
     * The reply that points the student to the earlier discussion, in the course's language.
     *
     * @param \stdClass $earlier The earlier discussion.
     * @param bool $direct The assistant posts it (it invites the student to call it if the question is different);
     *     otherwise it is a draft for the teacher.
     * @param string $language Language code.
     * @return string HTML.
     */
    public static function message(\stdClass $earlier, bool $direct, string $language): string {
        $link = \html_writer::link(
            new \moodle_url('/mod/forum/discuss.php', ['d' => $earlier->id]),
            '«' . format_string($earlier->name) . '»'
        );
        $a = (object) ['link' => $link, 'name' => s(tiko::name())];
        $identifier = $direct ? 'duplicate_auto' : 'duplicate_draft';
        return '<p>' . get_string_manager()->get_string($identifier, 'local_aiforumassist', $a, $language) . '</p>';
    }

    /**
     * Whether a discussion has an answer worth pointing to: a reply by the teaching staff, or by the assistant
     * when the student did not ask for a teacher instead. Discussions that were themselves pointed elsewhere do
     * not count.
     *
     * @param int $discussionid The discussion.
     * @param \context_course $context Its course.
     * @return bool
     */
    private static function answered(int $discussionid, \context_course $context): bool {
        global $DB;
        $drafts = $DB->get_records('local_aiforumassist_draft', ['discussionid' => $discussionid], '', 'id, reason, feedback');
        $reasons = array_column($drafts, 'reason');
        if (in_array('duplicate', $reasons, true)) {
            return false;
        }
        $escalated = in_array('teacher', array_column($drafts, 'feedback'), true);
        $replies = $DB->get_fieldset_select(
            'forum_posts',
            'DISTINCT userid',
            'discussion = ? AND parent <> 0 AND deleted = 0 AND privatereplyto = 0',
            [$discussionid]
        );
        foreach ($replies as $userid) {
            $isassistant = (int) $userid === tiko::user_id();
            if ($isassistant ? !$escalated : course_config::is_teaching_staff((int) $userid, $context)) {
                return true;
            }
        }
        return false;
    }

    /**
     * The distinct words of a question that say what it asks (the search's words, plus question words and
     * negations), and its numbers (any length).
     *
     * @param string $text Subject and message.
     * @return array{0: array<string, bool>, 1: string[]}
     */
    private static function words(string $text): array {
        $plain = \core_text::specialtoascii(\core_text::strtolower(html_to_text($text, 0, false)));
        $plain = str_replace(["n't", "n\u{2019}t", 'cannot'], [' not', ' not', 'can not'], $plain);
        preg_match_all('/\d+/', $plain, $numbers);
        $numbers = array_values(array_unique(array_map(fn($n) => ltrim($n, '0') ?: '0', $numbers[0])));
        sort($numbers);
        preg_match_all('/[a-z]+/', $plain, $all);
        $kept = array_intersect($all[0], self::KEEP);
        return [array_fill_keys(array_merge(retriever::terms($plain), $kept), true), $numbers];
    }
}
