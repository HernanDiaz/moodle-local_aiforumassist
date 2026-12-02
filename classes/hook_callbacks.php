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
 * Hook callbacks of AI Forum Assistant.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * In a forum where the assistant answers questions, tell whoever opens it (the forum, a discussion, the
     * posting form) that an AI reads the questions and that they are sent to the site's AI service, before
     * they write anything. Shown as an information notice at the top of the page.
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
        $notice = get_string('forum_notice', 'local_aiforumassist', tiko::name());
        if (name_redactor::is_enabled()) {
            $notice .= ' ' . get_string('forum_notice_names', 'local_aiforumassist');
        }
        \core\notification::info($notice);
    }
}
