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
 * Upgrade steps of AI Forum Pro.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin's tables.
 *
 * @param int $oldversion The version being upgraded from.
 * @return bool
 */
function xmldb_local_aiforumassist_upgrade($oldversion) {
    global $DB;
    require_once(__DIR__ . '/upgradelib.php');
    $dbman = $DB->get_manager();

    if ($oldversion < 2026112800) {
        // The waiting time is now in seconds, and teachers can turn their review of the answers off.
        $table = new xmldb_table('local_aiforumassist_course');

        $field = new xmldb_field('waitseconds', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '7200', 'enabled');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $old = new xmldb_field('waitminutes');
        if ($dbman->field_exists($table, $old)) {
            $DB->execute('UPDATE {local_aiforumassist_course} SET waitseconds = waitminutes * 60');
            $dbman->drop_field($table, $old);
        }

        $field = new xmldb_field('review', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'waitseconds');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026112800, 'local', 'aiforumassist');
    }

    if ($oldversion < 2026121100) {
        // Teacher's notes, weekly summary, students' feedback, index report, and the review mode per forum.
        $table = new xmldb_table('local_aiforumassist_course');
        $fields = [
            new xmldb_field('notes', XMLDB_TYPE_TEXT, null, null, null, null, null, 'remindermode'),
            new xmldb_field('summary', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'notes'),
            new xmldb_field('lastsummary', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'summary'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        $table = new xmldb_table('local_aiforumassist_draft');
        $fields = [
            new xmldb_field('feedback', XMLDB_TYPE_CHAR, '10', null, null, null, null, 'sources'),
            new xmldb_field('timefeedback', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'feedback'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        $table = new xmldb_table('local_aiforumassist_source');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('cmid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('title', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL);
        $table->add_field('status', XMLDB_TYPE_CHAR, '16', null, XMLDB_NOTNULL);
        $table->add_field('fragments', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timeindexed', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('courseid_fk', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // The course's review setting becomes the mode of each of its forums.
        $DB->execute(
            "UPDATE {local_aiforumassist_forum}
                SET mode = 'auto'
              WHERE courseid IN (SELECT courseid FROM {local_aiforumassist_course} WHERE review = 0)"
        );

        upgrade_plugin_savepoint(true, 2026121100, 'local', 'aiforumassist');
    }

    if ($oldversion < 2026121203) {
        // The reason "personal" becomes the neutral "for_teacher": a draft no longer says why.
        $DB->set_field('local_aiforumassist_draft', 'reason', 'for_teacher', ['reason' => 'personal']);
        upgrade_plugin_savepoint(true, 2026121203, 'local', 'aiforumassist');
    }

    if ($oldversion < 2026121300) {
        // AI Forum Pro: the materials index, the teacher's notes, the AI log and the assistant move to AI Course
        // Index, shared with the other AI course plugins.
        local_aiforumassist_move_to_course_index();
        upgrade_plugin_savepoint(true, 2026121300, 'local', 'aiforumassist');
    }

    return true;
}
