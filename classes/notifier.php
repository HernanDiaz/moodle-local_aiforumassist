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

namespace local_aiforumassist;

/**
 * Tells the course's teachers that something is waiting for them, that the assistant answered a question, that
 * a student asked for a teacher, or how the week went, through Moodle's notifications.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class notifier {
    /**
     * Notify the teachers of a new draft (answer, question that needs them, or reminder).
     *
     * @param \stdClass $draft Row of {local_aiforumassist_draft}.
     */
    public static function pending(\stdClass $draft): void {
        $url = new \moodle_url('/local/aiforumassist/draft.php', ['id' => $draft->id]);
        $prefix = $draft->reason === 'duplicate' ? 'notify_duplicate' : 'notify_' . $draft->kind;
        self::send($draft, 'pending', $prefix, $url);
    }

    /**
     * Notify the teachers that the assistant posted an answer in the forum, with a link to it.
     *
     * @param \stdClass $draft The answer draft the assistant posted.
     * @param int $postid The post.
     */
    public static function posted(\stdClass $draft, int $postid): void {
        $url = new \moodle_url('/mod/forum/discuss.php', ['d' => $draft->discussionid], 'p' . $postid);
        self::send($draft, 'posted', 'notify_autoposted', $url);
    }

    /**
     * Notify the teachers that a student would rather a teacher answered their question.
     *
     * @param \stdClass $draft The answer the assistant posted.
     */
    public static function escalated(\stdClass $draft): void {
        $url = new \moodle_url('/mod/forum/discuss.php', ['d' => $draft->discussionid], 'p' . $draft->publishedpostid);
        self::send($draft, 'pending', 'notify_escalated', $url);
    }

    /**
     * Send a course's weekly summary to its teachers.
     *
     * @param \stdClass $course The course.
     * @param callable $render Function (string $language): [subject, plain text, HTML].
     * @return int Teachers notified.
     */
    public static function summary(\stdClass $course, callable $render): int {
        $url = new \moodle_url('/local/aiforumassist/panel.php', ['courseid' => $course->id]);
        return self::deliver($course, 'summary', $url, $render);
    }

    /**
     * Send one notification about a draft to each teacher of its course, in their language.
     *
     * @param \stdClass $draft The draft.
     * @param string $provider Message provider (pending, posted).
     * @param string $prefix String id prefix: {prefix}_subject and {prefix}_body.
     * @param \moodle_url $url Where the notification leads.
     */
    private static function send(\stdClass $draft, string $provider, string $prefix, \moodle_url $url): void {
        $course = get_course($draft->courseid);
        self::deliver($course, $provider, $url, function (string $lang) use ($course, $prefix, $url): array {
            $strings = get_string_manager();
            $a = (object) ['course' => format_string($course->fullname), 'url' => $url->out(false), 'name' => tiko::name()];
            $subject = $strings->get_string($prefix . '_subject', 'local_aiforumassist', $a, $lang);
            $body = $strings->get_string($prefix . '_body', 'local_aiforumassist', $a, $lang);
            return [
                $subject,
                $body . "\n\n" . $url->out(false),
                '<p>' . s($body) . '</p><p>' . \html_writer::link($url, s($url->out(false))) . '</p>',
            ];
        });
    }

    /**
     * Send one notification to each teacher of a course, in their language.
     *
     * @param \stdClass $course The course.
     * @param string $provider Message provider.
     * @param \moodle_url $url Where the notification leads.
     * @param callable $render Function (string $language): [subject, plain text, HTML].
     * @return int Teachers notified.
     */
    private static function deliver(\stdClass $course, string $provider, \moodle_url $url, callable $render): int {
        global $DB;
        $context = \context_course::instance($course->id);
        $teachers = get_enrolled_users($context, 'local/aiforumassist:manage', 0, 'u.*', null, 0, 0, true);
        $from = $DB->get_record('user', ['id' => tiko::user_id()]);
        $strings = get_string_manager();
        foreach ($teachers as $teacher) {
            $lang = $teacher->lang ?: get_config('core', 'lang');
            [$subject, $text, $html] = $render($lang);

            $message = new \core\message\message();
            $message->component = 'local_aiforumassist';
            $message->name = $provider;
            $message->userfrom = $from ?: \core_user::get_noreply_user();
            $message->userto = $teacher;
            $message->courseid = $course->id;
            $message->subject = $subject;
            $message->fullmessage = $text;
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = $html;
            $message->smallmessage = $subject;
            $message->notification = 1;
            $message->contexturl = $url->out(false);
            $message->contexturlname = $strings->get_string('panel', 'local_aiforumassist', null, $lang);
            message_send($message);
        }
        return count($teachers);
    }
}
