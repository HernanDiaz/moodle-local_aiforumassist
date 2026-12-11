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

/**
 * What students say of the answers the assistant posts: it helped, or they would rather a teacher answered.
 *
 * Asking for a teacher notifies the course's teachers at once, and the assistant stays out of that discussion
 * from then on (unless the student calls it by its name again). The request waits in the teacher's panel until
 * someone from the teaching staff replies in the discussion.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class feedback {
    /** The answer helped. */
    public const HELPFUL = 'helpful';

    /** The student would rather a teacher answered. */
    public const TEACHER = 'teacher';

    /**
     * The line under a post of the assistant with the two choices, in the course's language. Only the student
     * who asked can use them; the page tells anyone else so.
     *
     * @param \stdClass $draft The answer the assistant posts.
     * @param string $language Language code.
     * @return string HTML.
     */
    public static function links(\stdClass $draft, string $language): string {
        $strings = get_string_manager();
        $link = fn(string $answer, string $identifier): string => \html_writer::link(
            new \moodle_url('/local/aiforumassist/feedback.php', ['id' => $draft->id, 'answer' => $answer]),
            s($strings->get_string($identifier, 'local_aiforumassist', null, $language))
        );
        return '<p class="local-aiforumassist-feedback">'
            . s($strings->get_string('feedback_ask', 'local_aiforumassist', null, $language)) . ' '
            . $link(self::HELPFUL, 'feedback_helpful') . ' · ' . $link(self::TEACHER, 'feedback_teacher') . '</p>';
    }

    /**
     * Record the student's answer; asking for a teacher notifies the teachers.
     *
     * @param \stdClass $draft The answer the assistant posted (status autoposted).
     * @param string $answer helpful | teacher.
     * @return bool False when it was already recorded.
     */
    public static function record(\stdClass $draft, string $answer): bool {
        global $DB;
        if (!in_array($answer, [self::HELPFUL, self::TEACHER], true)) {
            throw new \coding_exception('Unknown feedback: ' . $answer);
        }
        if ($draft->feedback === $answer) {
            return false;
        }
        $now = time();
        $draft->feedback = $answer;
        $draft->timefeedback = $now;
        $DB->update_record('local_aiforumassist_draft', (object) [
            'id' => $draft->id, 'feedback' => $answer, 'timefeedback' => $now, 'timemodified' => $now,
        ]);
        if ($answer === self::TEACHER) {
            notifier::escalated($draft);
        }
        return true;
    }

    /**
     * Whether a student asked for a teacher in a discussion: the assistant stays out of it.
     *
     * @param int $discussionid The discussion.
     * @return bool
     */
    public static function escalated(int $discussionid): bool {
        global $DB;
        return $DB->record_exists('local_aiforumassist_draft', ['discussionid' => $discussionid, 'feedback' => self::TEACHER]);
    }

    /**
     * Requests for a teacher that nobody from the teaching staff has answered yet in their discussion.
     *
     * @param int $courseid The course.
     * @return \stdClass[] Drafts, by id.
     */
    public static function waiting_for_teacher(int $courseid): array {
        global $DB;
        $drafts = $DB->get_records('local_aiforumassist_draft', ['courseid' => $courseid, 'feedback' => self::TEACHER]);
        $context = \context_course::instance($courseid);
        return array_filter($drafts, fn(\stdClass $draft): bool => !self::teacher_replied($draft, $context));
    }

    /**
     * Whether someone from the teaching staff (not the assistant) posted in the discussion after the request.
     *
     * @param \stdClass $draft The draft the student gave feedback on.
     * @param \context_course $context Its course.
     * @return bool
     */
    private static function teacher_replied(\stdClass $draft, \context_course $context): bool {
        global $DB;
        $users = $DB->get_fieldset_select(
            'forum_posts',
            'DISTINCT userid',
            'discussion = ? AND created >= ? AND deleted = 0',
            [$draft->discussionid, $draft->timefeedback]
        );
        foreach ($users as $userid) {
            if ((int) $userid !== tiko::user_id() && course_config::is_teaching_staff((int) $userid, $context)) {
                return true;
            }
        }
        return false;
    }
}
