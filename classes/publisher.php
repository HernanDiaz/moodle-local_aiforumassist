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
 * Publishes in the forum what the teacher approved, and posts Tiko's automatic answers and reminders.
 *
 * Posts are created through mod_forum's own functions and trigger its events, so subscriptions,
 * notifications, completion and logs behave as for any post.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class publisher {
    /** @var string Tag of the posts the assistant writes with the AI, for machines (EU AI Act, article 50(2)). */
    public const AI_TAG = 'ai-generated';

    /** @var string Class of the element around the text the AI wrote, for machines. */
    public const AI_CLASS = 'local-aiforumassist-ai-generated';

    /**
     * Publish an answer draft as the current user's (the teacher's) reply to the student's post.
     *
     * @param \stdClass $draft Draft of kind "answer" or "question" (the teacher wrote the answer).
     * @param string $message The text the teacher approved (HTML).
     * @param bool $note Add "Prepared with the help of AI".
     * @return int Id of the new post.
     */
    public static function publish_answer(\stdClass $draft, string $message, bool $note): int {
        global $USER;
        [$parent, $discussion, $forum, $cm, $context] = self::reply_target($draft);
        require_capability('mod/forum:replypost', $context);

        $message .= $note ? self::note($forum->course, 'ainote') : '';
        $postid = self::reply($parent, $discussion, $forum, $context, $draft->subject, $message, trusttext_trusted($context));
        self::update_completion($forum, $cm);

        self::decided($draft, 'published', $postid, (int) $USER->id);
        return $postid;
    }

    /**
     * Post an answer draft as the assistant's reply to the student's post, with the fixed note saying it is
     * an AI and the student's choices "It helped" / "I'd rather a teacher answered" (forums where the assistant
     * answers by itself). The assistant is the author of the post and of its events. The AI's text is marked for
     * machines too: an element with a fixed class, and a tag.
     *
     * Only from background tasks: mod_forum writes posts as the current user, so the task acts as the
     * assistant while posting (\core\cron::setup_user(), as tasks do to act for a user) and then goes back.
     *
     * @param \stdClass $draft Draft of kind "answer", with its message.
     * @return int Id of the new post.
     */
    public static function autopost_answer(\stdClass $draft): int {
        global $USER;
        if (!CLI_SCRIPT) {
            throw new \coding_exception('The assistant posts by itself only from background tasks.');
        }
        [$parent, $discussion, $forum, , $context] = self::reply_target($draft);
        $language = course_config::language(get_course($forum->course));
        // A link to an earlier discussion is the plugin's own text, not the AI's.
        $byai = ($draft->reason ?? null) !== 'duplicate';
        $message = ($byai ? self::ai_generated($draft->message) : $draft->message)
            . self::note($forum->course, 'tikonote_answer', $language) . feedback::links($draft, $language);

        $previous = $USER;
        \core\cron::setup_user(\core_user::get_user(tiko::user_id(), '*', MUST_EXIST), get_course($forum->course));
        try {
            $postid = self::reply($parent, $discussion, $forum, $context, $draft->subject, $message, 0);
        } finally {
            \core\cron::setup_user($previous);
        }
        if ($byai) {
            self::tag_ai_generated($postid, $context);
        }

        self::decided($draft, 'autoposted', $postid, 0);
        return $postid;
    }

    /**
     * The student's post a draft answers, with its discussion, forum, course module and context.
     *
     * @param \stdClass $draft The draft.
     * @return array{0: \stdClass, 1: \stdClass, 2: \stdClass, 3: \stdClass, 4: \context_module}
     */
    private static function reply_target(\stdClass $draft): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        $parent = $DB->get_record('forum_posts', ['id' => $draft->postid], '*', MUST_EXIST);
        $discussion = $DB->get_record('forum_discussions', ['id' => $parent->discussion], '*', MUST_EXIST);
        $forum = $DB->get_record('forum', ['id' => $discussion->forum], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('forum', $forum->id, $forum->course, false, MUST_EXIST);
        return [$parent, $discussion, $forum, $cm, \context_module::instance($cm->id)];
    }

    /**
     * Add a reply by the current user and trigger mod_forum's post_created event.
     *
     * @param \stdClass $parent Post replied to.
     * @param \stdClass $discussion Its discussion.
     * @param \stdClass $forum Its forum.
     * @param \context_module $context Forum context.
     * @param string $subject Subject.
     * @param string $message Message (HTML).
     * @param int $trust Value of messagetrust.
     * @return int Id of the new post.
     */
    private static function reply(
        \stdClass $parent,
        \stdClass $discussion,
        \stdClass $forum,
        \context_module $context,
        string $subject,
        string $message,
        int $trust
    ): int {
        $post = (object) [
            'discussion' => $discussion->id,
            'parent' => $parent->id,
            'subject' => $subject,
            'message' => $message,
            'messageformat' => FORMAT_HTML,
            'messagetrust' => $trust,
            'itemid' => file_get_unused_draft_itemid(),
            'mailnow' => 0,
            'deleted' => 0,
        ];
        $post->id = forum_add_new_post($post, null);

        $event = \mod_forum\event\post_created::create([
            'context' => $context,
            'objectid' => $post->id,
            'other' => ['discussionid' => $discussion->id, 'forumid' => $forum->id, 'forumtype' => $forum->type],
        ]);
        $event->add_record_snapshot('forum_posts', $post);
        $event->add_record_snapshot('forum_discussions', $discussion);
        $event->trigger();
        return (int) $post->id;
    }

    /**
     * Publish a reminder draft as a new discussion by the current user (the teacher).
     *
     * @param \stdClass $draft Draft of kind "reminder".
     * @param string $message The text the teacher approved (HTML).
     * @param bool $note Add "Prepared with the help of AI".
     * @return int Id of the new discussion.
     */
    public static function publish_reminder(\stdClass $draft, string $message, bool $note): int {
        global $DB, $USER;
        $forum = $DB->get_record('forum', ['id' => $draft->forumid], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('forum', $forum->id, $forum->course, false, MUST_EXIST);
        require_capability('mod/forum:startdiscussion', \context_module::instance($cm->id));
        $message .= $note ? self::note($forum->course, 'ainote') : '';
        $discussionid = self::post_discussion($forum, $draft->subject, $message, (int) $USER->id);
        $firstpost = (int) $DB->get_field('forum_discussions', 'firstpost', ['id' => $discussionid]);
        self::decided($draft, 'published', $firstpost, (int) $USER->id);
        return $discussionid;
    }

    /**
     * Start a discussion in a forum on behalf of a user (the teacher, or Tiko for automatic reminders).
     *
     * @param \stdClass $forum Row of {forum}.
     * @param string $subject Subject.
     * @param string $message Message (HTML).
     * @param int $userid Author.
     * @return int Id of the new discussion.
     */
    public static function post_discussion(\stdClass $forum, string $subject, string $message, int $userid): int {
        global $CFG;
        require_once($CFG->dirroot . '/mod/forum/lib.php');
        $cm = get_coursemodule_from_instance('forum', $forum->id, $forum->course, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        $discussion = (object) [
            'course' => $forum->course,
            'forum' => $forum->id,
            'name' => \core_text::substr($subject, 0, 255),
            'message' => $message,
            'messageformat' => FORMAT_HTML,
            'messagetrust' => 0,
            'mailnow' => 0,
            'groupid' => -1,
            'timestart' => 0,
            'timeend' => 0,
            'pinned' => 0,
        ];
        $discussionid = (int) forum_add_discussion($discussion, null, null, $userid);

        $event = \mod_forum\event\discussion_created::create([
            'context' => $context,
            'objectid' => $discussionid,
            'relateduserid' => $userid,
            'other' => ['forumid' => $forum->id],
        ]);
        $event->trigger();
        return $discussionid;
    }

    /**
     * Start a discussion with a reminder as the assistant, with the fixed note saying it is an AI (automatic
     * reminders). Its text is marked for machines, as in the assistant's answers.
     *
     * @param \stdClass $forum Row of {forum}.
     * @param string $subject Subject.
     * @param string $message The reminder (HTML), without the note.
     * @return int Id of the new discussion.
     */
    public static function autopost_reminder(\stdClass $forum, string $subject, string $message): int {
        global $DB;
        $message = self::ai_generated($message) . self::note((int) $forum->course, 'tikonote_reminder');
        $discussionid = self::post_discussion($forum, $subject, $message, tiko::user_id());
        $cm = get_coursemodule_from_instance('forum', $forum->id, $forum->course, false, MUST_EXIST);
        $firstpost = (int) $DB->get_field('forum_discussions', 'firstpost', ['id' => $discussionid]);
        self::tag_ai_generated($firstpost, \context_module::instance($cm->id));
        return $discussionid;
    }

    /**
     * Mark a draft as discarded by the current user (the teacher).
     *
     * @param \stdClass $draft The draft.
     */
    public static function discard(\stdClass $draft): void {
        global $USER;
        self::decided($draft, 'discarded', 0, (int) $USER->id);
    }

    /**
     * A small italic line for the end of a post, in the course's language or the one given.
     *
     * @param int $courseid Course.
     * @param string $identifier String id (ainote, tikonote_answer, tikonote_reminder).
     * @param string|null $lang Language code, if not the course's.
     * @return string HTML.
     */
    public static function note(int $courseid, string $identifier, ?string $lang = null): string {
        $lang = $lang ?? course_config::language(get_course($courseid));
        $text = get_string_manager()->get_string($identifier, 'local_aiforumassist', tiko::name(), $lang);
        return '<p><em>' . s($text) . '</em></p>';
    }

    /**
     * Mark text the AI wrote so that machines can tell (EU AI Act, article 50(2)): an element with a fixed class,
     * which Moodle keeps when it cleans the post (it removes data attributes).
     *
     * @param string $html The AI's text (HTML).
     * @return string HTML.
     */
    private static function ai_generated(string $html): string {
        return '<div class="' . self::AI_CLASS . '">' . $html . '</div>';
    }

    /**
     * Tag a post as AI-generated, when the site uses tags in forum posts.
     *
     * @param int $postid Post.
     * @param \context_module $context Its forum's context.
     */
    private static function tag_ai_generated(int $postid, \context_module $context): void {
        \core_tag_tag::add_item_tag('mod_forum', 'forum_posts', $postid, $context, self::AI_TAG);
    }

    /**
     * Record what became of a draft: the teacher's decision, or Tiko's automatic post.
     *
     * @param \stdClass $draft The draft.
     * @param string $status published | discarded | autoposted.
     * @param int $postid Published post, or 0.
     * @param int $userid Teacher, or 0 when Tiko posted it.
     */
    private static function decided(\stdClass $draft, string $status, int $postid, int $userid): void {
        global $DB;
        $now = time();
        $DB->update_record('local_aiforumassist_draft', (object) [
            'id' => $draft->id, 'status' => $status, 'publishedpostid' => $postid, 'decidedby' => $userid,
            'timedecided' => $now, 'timemodified' => $now,
        ]);
        $actions = ['published' => 'publish', 'discarded' => 'discard', 'autoposted' => 'autopost'];
        audit::decision($draft, $actions[$status], $userid);
    }

    /**
     * Update the forum's completion state for the current user, as mod_forum does after a post.
     *
     * @param \stdClass $forum Row of {forum}.
     * @param \stdClass $cm Course module.
     */
    private static function update_completion(\stdClass $forum, \stdClass $cm): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        $completion = new \completion_info(get_course($forum->course));
        if ($completion->is_enabled($cm) && ($forum->completionreplies || $forum->completionposts)) {
            $completion->update_state($cm, COMPLETION_COMPLETE);
        }
    }
}
