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
 * Upgrade steps of AI Forum Assistant.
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

    return true;
}
