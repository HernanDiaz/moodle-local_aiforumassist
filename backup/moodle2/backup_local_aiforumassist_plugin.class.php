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

/**
 * Backup of AI Forum Pro in a course.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Backs up what the teacher configured in a course and the forums where the assistant answers, so the
 * assistant keeps working when the course is copied, imported or restored for a new year.
 *
 * Drafts stay with the original course. The teacher's notes travel with AI Course Index, and the index of
 * the materials is rebuilt after the restore.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_local_aiforumassist_plugin extends backup_local_plugin {
    /**
     * The course settings and the active forums, inside course.xml.
     *
     * @return backup_plugin_element
     */
    protected function define_course_plugin_structure() {
        $plugin = $this->get_plugin_element();
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($wrapper);

        $config = new backup_nested_element('aiforumassist_config', ['id'], [
            'enabled', 'waitseconds', 'review', 'helplevel', 'ainote', 'reminders', 'reminderforumid', 'reminderday',
            'reminderhour', 'reminderdays', 'remindermode', 'summary',
        ]);
        $forums = new backup_nested_element('aiforumassist_forums');
        $forum = new backup_nested_element('aiforumassist_forum', ['id'], ['forumid', 'mode']);
        $wrapper->add_child($config);
        $wrapper->add_child($forums);
        $forums->add_child($forum);

        $config->set_source_table('local_aiforumassist_course', ['courseid' => backup::VAR_COURSEID]);
        $forum->set_source_table('local_aiforumassist_forum', ['courseid' => backup::VAR_COURSEID]);
        return $plugin;
    }
}
