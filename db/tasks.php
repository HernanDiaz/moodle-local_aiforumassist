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
 * Scheduled tasks of AI Forum Assistant.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$tasks = [
    // Weekly reminders: checks every hour which courses are due one.
    [
        'classname' => '\local_aiforumassist\task\send_reminders',
        'blocking'  => 0,
        'minute'    => '5',
        'hour'      => '*',
        'day'       => '*',
        'month'     => '*',
        'dayofweek' => '*',
    ],
    // Weekly summaries for the teachers who chose them, on Monday morning.
    [
        'classname' => '\local_aiforumassist\task\send_summaries',
        'blocking'  => 0,
        'minute'    => '0',
        'hour'      => '7',
        'day'       => '*',
        'month'     => '*',
        'dayofweek' => '1',
    ],
    // Nightly removal of the old texts sent to the AI from the log.
    [
        'classname' => '\local_aiforumassist\task\clean_log',
        'blocking'  => 0,
        'minute'    => 'R',
        'hour'      => '4',
        'day'       => '*',
        'month'     => '*',
        'dayofweek' => '*',
    ],
    // Nightly refresh of the course material indexes.
    [
        'classname' => '\local_aiforumassist\task\refresh_indexes',
        'blocking'  => 0,
        'minute'    => 'R',
        'hour'      => '3',
        'day'       => '*',
        'month'     => '*',
        'dayofweek' => '*',
    ],
];
