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
 * The teacher's panel: what the assistant prepared in a course, waiting for review.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_aiforumassist\content\indexer;
use local_aiforumassist\course_config;
use local_aiforumassist\feedback;
use local_aiforumassist\tiko;

$courseid = required_param('courseid', PARAM_INT);
$show = optional_param('show', 'pending', PARAM_ALPHA);
$action = optional_param('action', '', PARAM_ALPHA);
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('local/aiforumassist:manage', $context);
if (!\local_aiforumassist\availability::is_available_in_course($course)) {
    throw new moodle_exception('notavailable', 'local_aiforumassist');
}

$url = new moodle_url('/local/aiforumassist/panel.php', ['courseid' => $course->id, 'show' => $show]);
if ($action === 'reindex' && confirm_sesskey()) {
    $stats = \local_aiforumassist\content\indexer::index_course($course->id);
    $message = get_string('panel_reindexed', 'local_aiforumassist', (object) $stats);
    redirect($url, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'local_aiforumassist'));
$PAGE->set_heading(format_string($course->fullname));

$config = course_config::get($course->id);
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', 'local_aiforumassist'));

// State of the assistant in this course.
$name = tiko::name();
$settingsurl = new moodle_url('/local/aiforumassist/coursesettings.php', ['courseid' => $course->id]);
$previewurl = new moodle_url('/local/aiforumassist/preview.php', ['courseid' => $course->id]);
$fragments = $DB->count_records('local_aiforumassist_chunk', ['courseid' => $course->id]);
$modes = array_count_values(course_config::active_forum_modes($course->id)) + [
    course_config::MODE_AUTO => 0, course_config::MODE_DRAFT => 0,
];
$state = get_string('panel_state_off', 'local_aiforumassist');
if ($config->enabled && !$modes[course_config::MODE_AUTO]) {
    $state = get_string('panel_state_on', 'local_aiforumassist', $modes[course_config::MODE_DRAFT]);
} else if ($config->enabled && !$modes[course_config::MODE_DRAFT]) {
    $state = get_string('panel_state_auto', 'local_aiforumassist', (object) [
        'forums' => $modes[course_config::MODE_AUTO], 'name' => $name,
    ]);
} else if ($config->enabled) {
    $state = get_string('panel_state_mixed', 'local_aiforumassist', (object) [
        'auto' => $modes[course_config::MODE_AUTO], 'draft' => $modes[course_config::MODE_DRAFT], 'name' => $name,
    ]);
}
$index = $config->indexedtime
    ? get_string('panel_index', 'local_aiforumassist', (object) [
        'fragments' => $fragments, 'time' => userdate($config->indexedtime),
    ])
    : get_string('panel_index_never', 'local_aiforumassist');
$links = html_writer::link($settingsurl, get_string('panel_settings', 'local_aiforumassist')) . ' · '
    . html_writer::link($previewurl, get_string('panel_preview', 'local_aiforumassist', $name));
echo html_writer::div(
    html_writer::tag('p', s($state) . ' ' . $links)
    . html_writer::tag('p', s($index) . ' ' . html_writer::link(
        new moodle_url($url, ['action' => 'reindex', 'sesskey' => sesskey()]),
        get_string('panel_reindex', 'local_aiforumassist')
    ))
    . local_aiforumassist_index_report($course->id, $name),
    'alert alert-info'
);

// Pending first; "all" shows the history too.
$tabs = [];
foreach (['pending', 'all'] as $tab) {
    $tabs[] = new tabobject($tab, new moodle_url($url, ['show' => $tab]), get_string('panel_show_' . $tab, 'local_aiforumassist'));
}
echo $OUTPUT->tabtree($tabs, $show === 'all' ? 'all' : 'pending');

// Waiting for the teacher: drafts, and students who asked for a teacher and have no reply from one yet.
$escalated = feedback::waiting_for_teacher($course->id);
$conditions = ['courseid' => $course->id] + ($show === 'all' ? [] : ['status' => 'pending']);
$drafts = $DB->get_records('local_aiforumassist_draft', $conditions, 'timecreated DESC', '*', 0, 200);
if ($show !== 'all') {
    $drafts += $escalated;
    uasort($drafts, fn($a, $b) => $b->timecreated <=> $a->timecreated);
}
if (!$drafts) {
    echo $OUTPUT->notification(get_string('panel_empty', 'local_aiforumassist'), \core\output\notification::NOTIFY_INFO, false);
    echo $OUTPUT->footer();
    exit;
}

$table = new html_table();
$table->head = [
    get_string('panel_when', 'local_aiforumassist'),
    get_string('panel_what', 'local_aiforumassist'),
    get_string('panel_from', 'local_aiforumassist'),
    get_string('subject', 'forum'),
    get_string('status'),
    '',
];
$table->attributes['class'] = 'generaltable local-aiforumassist-panel';
foreach ($drafts as $draft) {
    $author = $draft->authorid ? $DB->get_record('user', ['id' => $draft->authorid]) : null;
    $what = get_string(isset($escalated[$draft->id]) ? 'kind_escalated' : 'kind_' . $draft->kind, 'local_aiforumassist');
    if ($draft->reason) {
        $what .= html_writer::div(get_string('reason_' . $draft->reason, 'local_aiforumassist'), 'small text-muted');
    }
    $status = get_string('status_' . $draft->status, 'local_aiforumassist', $name);
    if ($draft->feedback) {
        $status .= html_writer::div(get_string('feedback_badge_' . $draft->feedback, 'local_aiforumassist'), 'small text-muted');
    }
    $review = '';
    if (isset($escalated[$draft->id])) {
        $review = html_writer::link(
            new moodle_url('/mod/forum/discuss.php', ['d' => $draft->discussionid], 'p' . $draft->publishedpostid),
            get_string('draft_opendiscussion', 'local_aiforumassist'),
            ['class' => 'btn btn-primary btn-sm']
        );
    } else if ($draft->status === 'pending') {
        $review = html_writer::link(
            new moodle_url('/local/aiforumassist/draft.php', ['id' => $draft->id]),
            get_string('panel_review', 'local_aiforumassist'),
            ['class' => 'btn btn-primary btn-sm']
        );
    } else if ($draft->publishedpostid && $draft->discussionid) {
        $review = html_writer::link(
            new moodle_url('/mod/forum/discuss.php', ['d' => $draft->discussionid], 'p' . $draft->publishedpostid),
            get_string('draft_opendiscussion', 'local_aiforumassist')
        );
    }
    $table->data[] = [
        userdate($draft->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
        $what,
        $author ? fullname($author) : '-',
        format_string($draft->subject),
        $status,
        $review,
    ];
}
echo html_writer::table($table);
echo $OUTPUT->footer();

/**
 * What the last indexing could read of each activity and file, folded, with the problems first.
 *
 * @param int $courseid The course.
 * @param string $name The assistant's name.
 * @return string HTML.
 */
function local_aiforumassist_index_report(int $courseid, string $name): string {
    $rows = indexer::report($courseid);
    // A resource or folder read fine is told by its files: leave out its own row (its name and description).
    $titles = array_map(fn($row) => $row->title, $rows);
    $rows = array_filter($rows, fn($row) => $row->status !== indexer::OK
        || !preg_grep('/^' . preg_quote($row->title . ' · ', '/') . '/u', $titles));
    if (!$rows) {
        return '';
    }
    $fine = [indexer::OK, indexer::HIDDEN, indexer::LINK];
    $problems = count(array_filter($rows, fn($row) => !in_array($row->status, $fine, true)));
    $links = count(array_filter($rows, fn($row) => $row->status === indexer::LINK));
    $items = [];
    foreach ($rows as $row) {
        $label = get_string('source_' . $row->status, 'local_aiforumassist');
        if ($row->status === indexer::OK) {
            $label = get_string('source_ok_fragments', 'local_aiforumassist', $row->fragments);
        }
        $class = in_array($row->status, $fine, true) ? 'text-muted' : 'text-danger';
        $items[] = s($row->title) . ' — ' . html_writer::span(s($label), $class);
    }
    $summary = get_string('source_summary', 'local_aiforumassist', (object) [
        'name' => $name, 'total' => count($rows), 'problems' => $problems, 'links' => $links,
    ]);
    $list = html_writer::alist($items, ['class' => 'small mb-0']);
    return html_writer::tag('details', html_writer::tag('summary', s($summary)) . $list);
}
