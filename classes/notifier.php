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
 * Tells the course's teachers that something is waiting for them, or that Tiko answered a question,
 * through Moodle's notifications.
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
        self::send($draft, 'pending', 'notify_' . $draft->kind, $url);
    }

    /**
     * Notify the teachers that Tiko posted an answer in the forum, with a link to it.
     *
     * @param \stdClass $draft The answer draft Tiko posted.
     * @param int $postid The post.
     */
    public static function posted(\stdClass $draft, int $postid): void {
        $url = new \moodle_url('/mod/forum/discuss.php', ['d' => $draft->discussionid], 'p' . $postid);
        self::send($draft, 'posted', 'notify_autoposted', $url);
    }

    /**
     * Send one notification to each teacher of the draft's course, in their language.
     *
     * @param \stdClass $draft The draft.
     * @param string $provider Message provider (pending, posted).
     * @param string $prefix String id prefix: {prefix}_subject and {prefix}_body.
     * @param \moodle_url $url Where the notification leads.
     */
    private static function send(\stdClass $draft, string $provider, string $prefix, \moodle_url $url): void {
        global $DB;
        $course = get_course($draft->courseid);
        $context = \context_course::instance($course->id);
        $teachers = get_enrolled_users($context, 'local/aiforumassist:manage', 0, 'u.*', null, 0, 0, true);
        if (!$teachers) {
            return;
        }
        $from = $DB->get_record('user', ['id' => tiko::user_id()]);
        $strings = get_string_manager();
        foreach ($teachers as $teacher) {
            $lang = $teacher->lang ?: get_config('core', 'lang');
            $a = (object) ['course' => format_string($course->fullname), 'url' => $url->out(false), 'name' => tiko::name()];
            $subject = $strings->get_string($prefix . '_subject', 'local_aiforumassist', $a, $lang);
            $body = $strings->get_string($prefix . '_body', 'local_aiforumassist', $a, $lang);

            $message = new \core\message\message();
            $message->component = 'local_aiforumassist';
            $message->name = $provider;
            $message->userfrom = $from ?: \core_user::get_noreply_user();
            $message->userto = $teacher;
            $message->courseid = $course->id;
            $message->subject = $subject;
            $message->fullmessage = $body . "\n\n" . $url->out(false);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = '<p>' . s($body) . '</p><p>' . \html_writer::link($url, s($url->out(false))) . '</p>';
            $message->smallmessage = $subject;
            $message->notification = 1;
            $message->contexturl = $url->out(false);
            $message->contexturlname = $strings->get_string('panel', 'local_aiforumassist', null, $lang);
            message_send($message);
        }
    }
}
