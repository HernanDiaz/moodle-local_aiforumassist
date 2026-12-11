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
 * The comparison is lexical and cautious: the two questions must share most of their words (without case,
 * accents or common words), and the same numbers, so "práctica 2" and "práctica 3" are different questions.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class duplicates {
    /** Most recent discussions compared. */
    private const MAX_CANDIDATES = 300;

    /** Fewest words the two questions must share. */
    private const MIN_SHARED = 3;

    /** Least share of the shorter question's words that the other one has. */
    private const MIN_OVERLAP = 0.75;

    /** Least Jaccard similarity of the two questions' words. */
    private const MIN_JACCARD = 0.4;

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
        [$words, $numbers] = self::words($subject . "\n" . $message);
        $forums = course_config::active_forums((int) $course->id);
        if (count($words) < self::MIN_SHARED || !$forums) {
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

        $matches = [];
        foreach ($candidates as $candidate) {
            [$other, $othernumbers] = self::words($candidate->subject . "\n" . $candidate->message);
            $shared = count(array_intersect_key($words, $other));
            if ($numbers != $othernumbers || $shared < self::MIN_SHARED) {
                continue;
            }
            $overlap = $shared / min(count($words), count($other));
            $jaccard = $shared / count($words + $other);
            if ($overlap >= self::MIN_OVERLAP && $jaccard >= self::MIN_JACCARD) {
                $matches[$candidate->id] = $jaccard;
            }
        }
        arsort($matches);
        $context = \context_course::instance($course->id);
        foreach (array_keys($matches) as $id) {
            if (self::answered($id, $context)) {
                return $DB->get_record('forum_discussions', ['id' => $id]);
            }
        }
        return null;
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
     * The distinct words of a question, and its numbers (any length).
     *
     * @param string $text Subject and message.
     * @return array{0: array<string, bool>, 1: string[]}
     */
    private static function words(string $text): array {
        $plain = \core_text::specialtoascii(\core_text::strtolower(html_to_text($text, 0, false)));
        preg_match_all('/\d+/', $plain, $numbers);
        $numbers = array_values(array_unique(array_map(fn($n) => ltrim($n, '0') ?: '0', $numbers[0])));
        sort($numbers);
        return [array_fill_keys(retriever::tokens($plain), true), $numbers];
    }
}
