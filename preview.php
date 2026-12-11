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
 * The teacher tries the assistant: asks a question as a student would, and sees its answer and the materials
 * it read. Nothing is posted in the forums.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use core\output\notification;
use local_aiforumassist\tiko;

$courseid = required_param('courseid', PARAM_INT);
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('local/aiforumassist:manage', $context);
if (!\local_aiforumassist\availability::is_available_in_course($course)) {
    throw new moodle_exception('notavailable', 'local_aiforumassist');
}

$name = tiko::name();
$url = new moodle_url('/local/aiforumassist/preview.php', ['courseid' => $course->id]);
$panelurl = new moodle_url('/local/aiforumassist/panel.php', ['courseid' => $course->id]);
$settingsurl = new moodle_url('/local/aiforumassist/coursesettings.php', ['courseid' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('preview_title', 'local_aiforumassist', $name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->navbar->add(get_string('pluginname', 'local_aiforumassist'), $panelurl);

$form = new \local_aiforumassist\form\preview($url, ['courseid' => $course->id]);
$result = null;
if ($data = $form->get_data()) {
    $result = \local_aiforumassist\question\responder::preview($course, (string) $data->question, (int) $USER->id);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('preview_title', 'local_aiforumassist', $name));
echo html_writer::tag('p', s(get_string('preview_intro', 'local_aiforumassist', $name)));
$form->display();

if ($result) {
    echo $OUTPUT->heading(get_string('preview_result', 'local_aiforumassist', $name), 3);
    if ($result->duplicate) {
        $link = html_writer::link(
            new moodle_url('/mod/forum/discuss.php', ['d' => $result->duplicate->id]),
            format_string($result->duplicate->name)
        );
        echo $OUTPUT->notification(get_string('preview_duplicate', 'local_aiforumassist', $link), notification::NOTIFY_INFO, false);
    }
    if (!$result->isquestion) {
        $message = get_string('preview_notdetected', 'local_aiforumassist', $name);
        echo $OUTPUT->notification($message, notification::NOTIFY_INFO, false);
    }
    if ($result->outcome === 'answer') {
        echo $OUTPUT->box(format_text($result->html, FORMAT_HTML, ['context' => $context]), 'generalbox p-3');
    } else {
        $message = get_string('preview_outcome_' . $result->outcome, 'local_aiforumassist', $name);
        if ($result->outcome === 'not_in_materials') {
            $message .= ' ' . html_writer::link($settingsurl, get_string('preview_addnotes', 'local_aiforumassist', $name));
        }
        if ($result->error) {
            $message .= html_writer::div(s($result->error), 'small text-muted mt-1');
        }
        echo $OUTPUT->notification($message, notification::NOTIFY_WARNING, false);
    }
    $fragments = $result->fragments
        ? html_writer::alist(array_map('s', $result->fragments))
        : html_writer::tag('p', get_string('preview_nofragments', 'local_aiforumassist'));
    echo html_writer::tag(
        'details',
        html_writer::tag('summary', get_string('preview_fragments', 'local_aiforumassist', count($result->fragments))) . $fragments,
        ['class' => 'mt-3']
    );
}
echo $OUTPUT->footer();
