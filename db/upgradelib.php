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
 * Helpers of the upgrade steps of AI Forum Pro.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * v0.6: move what the AI course plugins share to AI Course Index (local_aicourseindex), which Moodle installs
 * before this upgrade runs (it is a dependency, and plugins of the same type go in alphabetical order): the index
 * of the course materials, the teacher's notes, the AI log and the assistant's settings and picture. AI Course
 * Index already took over the assistant's user when it was installed. Then remove them from this plugin.
 *
 * Plain SQL and the file API only, so the step keeps working whatever later versions change in either plugin.
 */
function local_aiforumassist_move_to_course_index(): void {
    global $DB;
    $dbman = $DB->get_manager();
    $now = time();

    // The index: chunks and the report of what was read, unless AI Course Index already has the course's.
    $indexed = [];
    $tables = [
        'chunk' => 'cmid, title, chunkno, content, timecreated',
        'source' => 'cmid, title, status, fragments, timeindexed',
    ];
    foreach ($tables as $name => $fields) {
        if (!$dbman->table_exists('local_aiforumassist_' . $name)) {
            continue;
        }
        $done = $DB->get_fieldset_sql("SELECT DISTINCT courseid FROM {local_aicourseindex_$name}");
        [$notin, $params] = $done ? $DB->get_in_or_equal($done, SQL_PARAMS_NAMED, 'c', false) : ['IS NOT NULL', []];
        $DB->execute(
            "INSERT INTO {local_aicourseindex_$name} (courseid, $fields)
             SELECT courseid, $fields FROM {local_aiforumassist_$name} WHERE courseid $notin ORDER BY id",
            $params
        );
        if ($name === 'chunk') {
            $indexed = array_flip(array_map('intval', $DB->get_fieldset_sql(
                "SELECT DISTINCT courseid FROM {local_aiforumassist_chunk} WHERE courseid $notin",
                $params
            )));
        }
    }

    // The teacher's notes and when each course was indexed.
    $coursetable = new xmldb_table('local_aiforumassist_course');
    $hasnotes = $dbman->field_exists($coursetable, new xmldb_field('notes'));
    $hastime = $dbman->field_exists($coursetable, new xmldb_field('indexedtime'));
    if ($hasnotes || $hastime) {
        $fields = 'id, courseid, usermodified' . ($hasnotes ? ', notes' : '') . ($hastime ? ', indexedtime' : '');
        $rows = $DB->get_recordset('local_aiforumassist_course', null, 'id', $fields);
        foreach ($rows as $row) {
            $notes = $hasnotes && trim((string) $row->notes) !== '' ? (string) $row->notes : null;
            $time = $hastime && isset($indexed[(int) $row->courseid]) ? (int) $row->indexedtime : 0;
            $target = $DB->get_record('local_aicourseindex_course', ['courseid' => $row->courseid]);
            if (!$target) {
                if ($notes !== null || $time) {
                    $DB->insert_record('local_aicourseindex_course', (object) [
                        'courseid' => $row->courseid, 'notes' => $notes, 'indexedtime' => $time,
                        'usermodified' => $notes !== null ? (int) $row->usermodified : 0,
                        'timecreated' => $now, 'timemodified' => $now,
                    ]);
                }
                continue;
            }
            $update = ['id' => $target->id];
            if ($notes !== null && trim((string) $target->notes) === '') {
                $update += ['notes' => $notes, 'usermodified' => (int) $row->usermodified];
            }
            if ($time && !$target->indexedtime) {
                $update['indexedtime'] = $time;
            }
            if (count($update) > 1) {
                $DB->update_record('local_aicourseindex_course', (object) ($update + ['timemodified' => $now]));
            }
        }
        $rows->close();
    }

    // The AI log, with the draft each entry is about.
    if ($dbman->table_exists('local_aiforumassist_log')) {
        $fields = 'userid, action, provider, model, prompthash, prompt, response, tokensin, tokensout, durationms, error, '
            . 'timecreated';
        $DB->execute(
            "INSERT INTO {local_aicourseindex_log} (courseid, component, itemid, $fields)
             SELECT courseid, 'local_aiforumassist', draftid, $fields FROM {local_aiforumassist_log} ORDER BY id"
        );
    }

    // Site settings now shared by the AI course plugins, and the assistant's picture.
    foreach (['redactnames', 'logretention', 'assistantname', 'assistantpicture'] as $name) {
        $value = get_config('local_aiforumassist', $name);
        if ($value !== false) {
            set_config($name, $value, 'local_aicourseindex');
        }
        unset_config($name, 'local_aiforumassist');
    }
    unset_config('tikouserid', 'local_aiforumassist');
    $fs = get_file_storage();
    $systemid = context_system::instance()->id;
    $pictures = $fs->get_area_files($systemid, 'local_aiforumassist', 'assistantpicture', 0, 'id', false);
    if ($pictures) {
        $fs->delete_area_files($systemid, 'local_aicourseindex', 'assistantpicture', 0);
        foreach ($pictures as $picture) {
            $fs->create_file_from_storedfile(['component' => 'local_aicourseindex'], $picture);
        }
    }
    $fs->delete_area_files($systemid, 'local_aiforumassist', 'assistantpicture');

    // Indexing tasks queued by this plugin: AI Course Index indexes the courses now, and a course without an index
    // is indexed before its first question is answered.
    $DB->delete_records('task_adhoc', ['classname' => '\local_aiforumassist\task\reindex_course']);

    foreach (['local_aiforumassist_chunk', 'local_aiforumassist_source', 'local_aiforumassist_log'] as $name) {
        $table = new xmldb_table($name);
        if ($dbman->table_exists($table)) {
            $dbman->drop_table($table);
        }
    }
    foreach (['notes', 'indexedtime'] as $name) {
        $field = new xmldb_field($name);
        if ($dbman->field_exists($coursetable, $field)) {
            $dbman->drop_field($coursetable, $field);
        }
    }
}
