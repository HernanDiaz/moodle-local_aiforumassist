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
 * Hook callbacks of AI Forum Pro.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    // The notice in forums where the assistant answers questions.
    [
        'hook' => \core\hook\output\before_http_headers::class,
        'callback' => [\local_aiforumassist\hook_callbacks::class, 'before_http_headers'],
    ],
    // AI Course Index keeps the materials index of the courses where the assistant answers questions.
    [
        'hook' => \local_aicourseindex\hook\courses_in_use::class,
        'callback' => [\local_aiforumassist\hook_callbacks::class, 'courses_in_use'],
    ],
];
