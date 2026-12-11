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
 * The student who asked says whether the assistant's answer helped, or that they would rather a teacher answered.
 *
 * The links under the assistant's post lead here; the choice is confirmed with a button, so it is never made by
 * just following a link.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_aiforumassist\feedback;
use local_aiforumassist\tiko;

$id = required_param('id', PARAM_INT);
$answer = required_param('answer', PARAM_ALPHA);
$confirm = optional_param('confirm', 0, PARAM_BOOL);
if (!in_array($answer, [feedback::HELPFUL, feedback::TEACHER], true)) {
    throw new moodle_exception('invalidparameter', 'debug');
}
$draft = $DB->get_record('local_aiforumassist_draft', ['id' => $id], '*', MUST_EXIST);
[$course, $cm] = get_course_and_cm_from_instance($draft->forumid, 'forum');
require_login($course, false, $cm);

$url = new moodle_url('/local/aiforumassist/feedback.php', ['id' => $draft->id, 'answer' => $answer]);
$discussionurl = new moodle_url('/mod/forum/discuss.php', ['d' => $draft->discussionid], 'p' . $draft->publishedpostid);
$PAGE->set_url($url);
$PAGE->set_title(get_string('feedback_title', 'local_aiforumassist'));
$PAGE->set_heading(format_string($course->fullname));

if ($draft->status !== 'autoposted' || (int) $draft->authorid !== (int) $USER->id) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('feedback_notyours', 'local_aiforumassist'), \core\output\notification::NOTIFY_INFO);
    echo $OUTPUT->continue_button($discussionurl);
    echo $OUTPUT->footer();
    exit;
}

if ($confirm && confirm_sesskey()) {
    feedback::record($draft, $answer);
    $message = get_string('feedback_saved_' . $answer, 'local_aiforumassist', tiko::name());
    redirect($discussionurl, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('feedback_title', 'local_aiforumassist'));
$button = new single_button(
    new moodle_url($url, ['confirm' => 1]),
    get_string('feedback_button_' . $answer, 'local_aiforumassist'),
    'post',
    single_button::BUTTON_PRIMARY
);
echo $OUTPUT->confirm(get_string('feedback_confirm_' . $answer, 'local_aiforumassist', tiko::name()), $button, $discussionurl);
echo $OUTPUT->footer();
