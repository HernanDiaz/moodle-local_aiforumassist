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
 * For students: what the AI assistant does in a course's forums, and how to call it or keep it away.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_aiforumassist\course_config;
use local_aiforumassist\tiko;

$courseid = required_param('courseid', PARAM_INT);
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);

$url = new moodle_url('/local/aiforumassist/about.php', ['courseid' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('about_title', 'local_aiforumassist', tiko::name()));
$PAGE->set_heading(format_string($course->fullname));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('about_title', 'local_aiforumassist', tiko::name()));

// The forums of this course where the assistant answers, among those the user can see.
$links = [];
$active = course_config::get($course->id)->enabled && \local_aiforumassist\availability::is_available_in_course($course)
    ? course_config::active_forums($course->id)
    : [];
foreach (get_fast_modinfo($course)->get_instances_of('forum') as $cm) {
    if ($cm->uservisible && in_array((int) $cm->instance, $active, true)) {
        $links[] = html_writer::tag('li', html_writer::link($cm->url, $cm->get_formatted_name()));
    }
}
if ($links) {
    echo html_writer::tag('p', get_string('about_forums', 'local_aiforumassist', tiko::name()));
    echo html_writer::tag('ul', implode('', $links));
    echo html_writer::tag('p', s(\local_aiforumassist\hook_callbacks::full_notice('about_how')));
    echo html_writer::tag('p', s(get_string('about_feedback', 'local_aiforumassist', tiko::name())));
    echo html_writer::tag('p', s(get_string('about_mistakes', 'local_aiforumassist', tiko::name())));
} else {
    echo html_writer::tag('p', get_string('about_noforums', 'local_aiforumassist', tiko::name()));
}
echo $OUTPUT->footer();
