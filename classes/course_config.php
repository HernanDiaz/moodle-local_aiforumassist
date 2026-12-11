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
 * A course's settings for the assistant (table local_aiforumassist_course) and its active forums.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_config {
    /** Longest waiting time a teacher can choose before the assistant answers: one week. */
    public const MAX_WAIT = WEEKSECS;

    /** Longest teacher's notes, in characters: they go with every question to the AI. */
    public const MAX_NOTES = 10000;

    /** Forum mode: the teacher reviews each answer before it is published. */
    public const MODE_DRAFT = 'draft';

    /** Forum mode: the assistant posts its answers straight away. */
    public const MODE_AUTO = 'auto';

    /** Settings of a course that has never been configured. */
    public const DEFAULTS = [
        'enabled' => 0, 'waitseconds' => 7200, 'review' => 1, 'helplevel' => 'guide', 'ainote' => 0,
        'reminders' => 0, 'reminderforumid' => 0, 'reminderday' => 1, 'reminderhour' => 8, 'reminderdays' => 7,
        'remindermode' => 'draft', 'notes' => null, 'summary' => 0, 'lastsummary' => 0, 'lastreminder' => 0,
        'indexedtime' => 0,
    ];

    /**
     * Settings of a course, with defaults when it was never configured.
     *
     * @param int $courseid The course.
     * @return \stdClass Row of {local_aiforumassist_course} (id 0 when not stored yet).
     */
    public static function get(int $courseid): \stdClass {
        global $DB;
        $record = $DB->get_record('local_aiforumassist_course', ['courseid' => $courseid]);
        return $record ?: (object) (['id' => 0, 'courseid' => $courseid] + self::DEFAULTS);
    }

    /**
     * Store a course's settings.
     *
     * @param int $courseid The course.
     * @param array $values Field => value, any subset of DEFAULTS.
     * @return \stdClass The stored row.
     */
    public static function save(int $courseid, array $values): \stdClass {
        global $DB, $USER;
        $record = self::get($courseid);
        foreach (array_intersect_key($values, self::DEFAULTS) as $field => $value) {
            $record->$field = $value;
        }
        $record->usermodified = (int) ($USER->id ?? 0);
        $record->timemodified = time();
        if ($record->id) {
            $DB->update_record('local_aiforumassist_course', $record);
        } else {
            unset($record->id);
            $record->timecreated = $record->timemodified;
            $record->id = $DB->insert_record('local_aiforumassist_course', $record);
        }
        return $record;
    }

    /**
     * Ids of the course forums where the assistant answers questions.
     *
     * @param int $courseid The course.
     * @return int[]
     */
    public static function active_forums(int $courseid): array {
        return array_keys(self::active_forum_modes($courseid));
    }

    /**
     * The course forums where the assistant answers questions, with their mode.
     *
     * @param int $courseid The course.
     * @return string[] Forum id => draft | auto.
     */
    public static function active_forum_modes(int $courseid): array {
        global $DB;
        $modes = $DB->get_records_menu('local_aiforumassist_forum', ['courseid' => $courseid], 'forumid', 'forumid, mode');
        return array_map(fn($mode) => $mode === self::MODE_AUTO ? self::MODE_AUTO : self::MODE_DRAFT, $modes);
    }

    /**
     * How the assistant answers in a forum.
     *
     * @param int $courseid The course.
     * @param int $forumid The forum.
     * @return string|null draft | auto, or null when it does not answer there.
     */
    public static function forum_mode(int $courseid, int $forumid): ?string {
        return self::active_forum_modes($courseid)[$forumid] ?? null;
    }

    /**
     * Set the course forums where the assistant answers questions (all others are turned off).
     *
     * @param int $courseid The course.
     * @param array $forums Forums of that course: a list of ids, which take the course's default mode (its
     *     "review" field), or forum id => draft | auto.
     */
    public static function set_active_forums(int $courseid, array $forums): void {
        global $DB;
        if (array_is_list($forums)) {
            $default = self::get($courseid)->review ? self::MODE_DRAFT : self::MODE_AUTO;
            $forums = array_fill_keys(array_map('intval', $forums), $default);
        }
        $DB->delete_records('local_aiforumassist_forum', ['courseid' => $courseid]);
        $now = time();
        foreach ($forums as $forumid => $mode) {
            if ($DB->record_exists('forum', ['id' => $forumid, 'course' => $courseid])) {
                $DB->insert_record('local_aiforumassist_forum', (object) [
                    'courseid' => $courseid, 'forumid' => (int) $forumid,
                    'mode' => $mode === self::MODE_AUTO ? self::MODE_AUTO : self::MODE_DRAFT, 'timemodified' => $now,
                ]);
            }
        }
    }

    /**
     * Add a question and the teacher's answer to the teacher's notes, so the assistant can answer it next time.
     * The student's names are always removed: the notes go to the AI with every question.
     *
     * @param int $courseid The course.
     * @param string $question The student's question (plain text).
     * @param string $answer The teacher's answer (plain text).
     * @param int $studentid Who asked.
     * @return bool False when the notes would be too long.
     */
    public static function add_note(int $courseid, string $question, string $answer, int $studentid): bool {
        [$names, $identifiers] = name_redactor::terms_for_users([$studentid]);
        $clean = fn(string $text): string => trim(preg_replace('/\s+/u', ' ', name_redactor::redact($text, $names, $identifiers)));
        $entry = 'Q: ' . $clean($question) . "\nA: " . $clean($answer);
        $notes = trim((string) self::get($courseid)->notes);
        $notes = $notes === '' ? $entry : $notes . "\n\n" . $entry;
        if (\core_text::strlen($notes) > self::MAX_NOTES) {
            return false;
        }
        self::save($courseid, ['notes' => $notes]);
        return true;
    }

    /**
     * Language of a course: its forced language, or the site's.
     *
     * @param \stdClass $course The course.
     * @return string Language code.
     */
    public static function language(\stdClass $course): string {
        return (string) ($course->lang ?: get_config('core', 'lang') ?: 'en');
    }

    /**
     * Whether a user is teaching staff of the course for the assistant: it does not answer their posts, and it
     * stays out of discussions they reply to. Editing and non-editing teachers and managers, by default.
     *
     * @param int $userid The user.
     * @param \context_course $context The course.
     * @return bool
     */
    public static function is_teaching_staff(int $userid, \context_course $context): bool {
        return has_capability('local/aiforumassist:teachingstaff', $context, $userid)
            || has_capability('local/aiforumassist:manage', $context, $userid);
    }

    /**
     * Whether the assistant answers questions in a forum: the course is enabled, available, and the forum is active.
     *
     * @param \stdClass $course The course.
     * @param int $forumid The forum.
     * @return bool
     */
    public static function answers_in_forum(\stdClass $course, int $forumid): bool {
        global $DB;
        return self::get((int) $course->id)->enabled
            && availability::is_available_in_course($course)
            && $DB->record_exists('local_aiforumassist_forum', ['courseid' => $course->id, 'forumid' => $forumid]);
    }
}
