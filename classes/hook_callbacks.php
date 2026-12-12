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

use local_aicourseindex\name_redactor;

/**
 * Hook callbacks of AI Forum Pro.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /** User preference: courses whose full notice the user has already seen, comma-separated. */
    public const NOTICE_PREFERENCE = 'local_aiforumassist_noticeseen';

    /** Most courses remembered in the preference. */
    private const NOTICE_COURSES = 100;

    /**
     * In a forum where the assistant answers questions, tell whoever opens it (the forum, a discussion, the
     * posting form) that an AI reads the questions and that they are sent to the site's AI service, before
     * they write anything. Shown as an information notice at the top of the page: in full the first time in
     * each course, and then as one line with a link to the full text.
     *
     * @param \core\hook\output\before_http_headers $hook The hook.
     */
    public static function before_http_headers(\core\hook\output\before_http_headers $hook): void {
        global $PAGE;
        if (during_initial_install() || !isloggedin() || isguestuser()) {
            return;
        }
        $cm = $PAGE->cm;
        if (!$cm || $cm->modname !== 'forum' || !course_config::answers_in_forum($PAGE->course, (int) $cm->instance)) {
            return;
        }
        $courseid = (int) $PAGE->course->id;
        $seen = self::seen_courses();
        if (in_array($courseid, $seen, true)) {
            \core\notification::info(self::short_notice($courseid));
            return;
        }
        \core\notification::info(s(self::full_notice()));
        $seen[] = $courseid;
        set_user_preference(self::NOTICE_PREFERENCE, implode(',', array_slice($seen, -self::NOTICE_COURSES)));
    }

    /**
     * The full notice: what the assistant does, where the posts go, and how to call it or keep it away.
     *
     * @param string $intro String id of the first sentence: "In this forum..." (forum_notice), or "In those
     *     forums..." (about_how) under the list of forums.
     * @return string Plain text.
     */
    public static function full_notice(string $intro = 'forum_notice'): string {
        $notice = get_string($intro, 'local_aiforumassist', tiko::name());
        if (name_redactor::is_enabled()) {
            $notice .= ' ' . get_string('forum_notice_names', 'local_aiforumassist');
        }
        return $notice . ' ' . get_string('forum_notice_howto', 'local_aiforumassist', tiko::name());
    }

    /**
     * The one-line notice, with a link to the full text.
     *
     * @param int $courseid The course.
     * @return string HTML.
     */
    public static function short_notice(int $courseid): string {
        $link = \html_writer::link(
            new \moodle_url('/local/aiforumassist/about.php', ['courseid' => $courseid]),
            get_string('forum_notice_more', 'local_aiforumassist')
        );
        return s(get_string('forum_notice_short', 'local_aiforumassist', tiko::name())) . ' ' . $link;
    }

    /**
     * Tell AI Course Index which courses need the index of their materials: those where the assistant answers
     * questions.
     *
     * @param \local_aicourseindex\hook\courses_in_use $hook The hook.
     */
    public static function courses_in_use(\local_aicourseindex\hook\courses_in_use $hook): void {
        global $DB;
        $where = 'enabled = 1';
        $params = [];
        if ($hook->courseid !== null) {
            $where .= ' AND courseid = :courseid';
            $params['courseid'] = $hook->courseid;
        }
        $hook->add(...array_map('intval', $DB->get_fieldset_select('local_aiforumassist_course', 'courseid', $where, $params)));
    }

    /**
     * Courses whose full notice the current user has seen.
     *
     * @return int[]
     */
    private static function seen_courses(): array {
        $value = (string) get_user_preferences(self::NOTICE_PREFERENCE, '');
        return array_values(array_filter(array_map('intval', explode(',', $value))));
    }
}
