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

use local_aiforumassist\question\responder;

/**
 * Tests for the assistant around the forums: its name and picture, the notice students see, who counts as
 * teaching staff, uninstalling, and course backup and restore.
 *
 * @package    local_aiforumassist
 * @category   test
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_aiforumassist\tiko
 * @covers     \local_aiforumassist\hook_callbacks
 * @covers     \local_aiforumassist\course_config
 * @covers     \backup_local_aiforumassist_plugin
 * @covers     \restore_local_aiforumassist_plugin
 */
final class assistant_test extends \advanced_testcase {
    /**
     * The name and picture chosen in the site settings are given to the assistant's user, and its notes, prompt
     * and notifications use the name. Emptied, they bring Tiko back.
     */
    public function test_name_and_picture(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/aiforumassist/lib.php');
        $this->resetAfterTest();
        $plugin = $this->getDataGenerator()->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum(['review' => 0]);
        $id = tiko::user_id();
        $fox = $this->picture_hash($id);
        $this->assertNotSame('', $fox);

        set_config('assistantname', ' <b>Nova</b> ', 'local_aiforumassist');
        $files = get_file_storage();
        $area = [
            'contextid' => \context_system::instance()->id, 'component' => 'local_aiforumassist',
            'filearea' => tiko::PICTURE_AREA, 'itemid' => 0,
        ];
        $files->create_file_from_string($area + ['filepath' => '/', 'filename' => 'nova.png'], $this->png());
        local_aiforumassist_assistant_updated('s_local_aiforumassist_assistantname');

        $user = $DB->get_record('user', ['id' => $id], '*', MUST_EXIST);
        $this->assertSame('Nova', tiko::name());
        $this->assertSame('Nova', $user->firstname);
        $this->assertSame('(AI assistant)', $user->lastname);
        $this->assertStringContainsString('I am Nova, an AI assistant.', $user->description);
        $this->assertNotSame($fox, $this->picture_hash($id));
        $this->assertSame($id, tiko::user_id());

        $ai = $plugin->stub_ai([$plugin->ai_answer()]);
        $messages = $this->redirectMessages();
        $question = $plugin->create_question($setup['forum'], $setup['student'], 'Dropout', '<p>What is dropout?</p>');
        $this->assertSame(responder::POSTED, responder::process((int) $question->firstpost));
        $post = $DB->get_record('forum_posts', ['discussion' => $question->id, 'userid' => $id], '*', MUST_EXIST);
        $this->assertStringContainsString('<p><em>I am Nova, an AI assistant. This answer was written automatically and '
            . 'may contain mistakes; your teacher can see it.</em></p>', $post->message);
        $this->assertStringContainsString('You are Nova, ', $ai->prompts[0]);
        $this->assertSame('Nova answered a question in Deep Learning', $messages->get_messages()[0]->subject);

        set_config('assistantname', '', 'local_aiforumassist');
        $files->delete_area_files($area['contextid'], $area['component'], $area['filearea'], 0);
        local_aiforumassist_assistant_updated();
        $this->assertSame('Tiko', $DB->get_field('user', 'firstname', ['id' => $id]));
        $this->assertSame($fox, $this->picture_hash($id));
    }

    /**
     * Content hash of a user's profile picture.
     *
     * @param int $userid The user.
     * @return string Empty without a picture.
     */
    private function picture_hash(int $userid): string {
        $file = get_file_storage()->get_file(\context_user::instance($userid)->id, 'user', 'icon', 0, '/', 'f1.png');
        return $file ? $file->get_contenthash() : '';
    }

    /**
     * A small red square.
     *
     * @return string PNG image.
     */
    private function png(): string {
        $image = imagecreatetruecolor(64, 64);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 30, 30));
        ob_start();
        imagepng($image);
        return ob_get_clean();
    }

    /**
     * Whoever opens a forum where the assistant answers is told so, whether names are removed, and how to call it
     * or keep it away: in full the first time in a course, then in one line with a link to the full text. Other
     * forums, disabled courses and visitors who are not logged in get no notice.
     */
    public function test_forum_notice(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $setup = $generator->get_plugin_generator('local_aiforumassist')->create_course_with_forum();
        $other = $generator->create_module('forum', ['course' => $setup['course']->id]);
        set_config('redactnames', 1, 'local_aiforumassist');

        $this->setUser($setup['student']);
        $this->assertSame([], $this->notices($other));
        $notices = $this->notices($setup['forum']);
        $this->assertCount(1, $notices);
        $this->assertStringStartsWith('In this forum, Tiko, an AI assistant, reads the posts', $notices[0]);
        $this->assertStringContainsString("Students' names are removed first.", $notices[0]);
        $this->assertStringEndsWith('Write @Tiko in your post to get an answer without waiting, or #noIA if you do not want '
            . 'it to answer.', $notices[0]);
        $this->assertEquals($setup['course']->id, get_user_preferences(hook_callbacks::NOTICE_PREFERENCE));

        // From then on, one line with a link to the full text.
        $short = $this->notices($setup['forum']);
        $this->assertCount(1, $short);
        $this->assertStringStartsWith('Tiko (AI assistant) answers questions in this forum. <a href=', $short[0]);
        $this->assertStringContainsString('/local/aiforumassist/about.php?courseid=' . $setup['course']->id, $short[0]);
        $this->assertStringNotContainsString("names are removed", hook_callbacks::short_notice((int) $setup['course']->id));
        set_config('redactnames', 0, 'local_aiforumassist');
        $this->assertStringNotContainsString('names are removed', hook_callbacks::full_notice());

        // Another student still gets the full notice first.
        $this->setUser($generator->create_and_enrol($setup['course'], 'student'));
        $this->assertStringStartsWith('In this forum, Tiko', $this->notices($setup['forum'])[0]);

        course_config::save((int) $setup['course']->id, ['enabled' => 0]);
        $this->assertSame([], $this->notices($setup['forum']));
        course_config::save((int) $setup['course']->id, ['enabled' => 1]);
        $this->setUser(0);
        $this->assertSame([], $this->notices($setup['forum']));

        $listeners = \core\di::get(\core\hook\manager::class)->getListenersForEvent(
            new \core\hook\output\before_http_headers($GLOBALS['PAGE']->get_renderer('core'))
        );
        $listeners = is_array($listeners) ? $listeners : iterator_to_array($listeners, false);
        $this->assertContains(hook_callbacks::class . '::before_http_headers', $listeners);
    }

    /**
     * Notices queued while the header of a forum page is being prepared.
     *
     * @param \stdClass $forum The forum.
     * @return string[]
     */
    private function notices(\stdClass $forum): array {
        global $PAGE;
        \core\notification::fetch();
        [$course, $cm] = get_course_and_cm_from_instance($forum->id, 'forum');
        $PAGE = new \moodle_page();
        $PAGE->set_url('/mod/forum/view.php', ['id' => $cm->id]);
        $PAGE->set_cm($cm, $course);
        hook_callbacks::before_http_headers(new \core\hook\output\before_http_headers($PAGE->get_renderer('core')));
        return array_map(fn($notice) => html_entity_decode($notice->get_message(), ENT_QUOTES), \core\notification::fetch());
    }

    /**
     * Non-editing teachers are teaching staff: their posts are not answered, and the assistant stays out of the
     * discussions they reply to.
     */
    public function test_non_editing_teachers_are_staff(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $plugin = $generator->get_plugin_generator('local_aiforumassist');
        $setup = $plugin->create_course_with_forum(['review' => 0]);
        $tutor = $generator->create_and_enrol($setup['course'], 'teacher');
        $this->assertTrue(course_config::is_teaching_staff((int) $tutor->id, \context_course::instance($setup['course']->id)));

        publisher::post_discussion($setup['forum'], 'Office hours', '<p>What are the office hours?</p>', (int) $tutor->id);
        $this->assertSame([], \core\task\manager::get_adhoc_tasks('\\local_aiforumassist\\task\\answer_question'));

        $plugin->stub_ai([$plugin->ai_answer()]);
        $this->redirectMessages();
        $forums = $generator->get_plugin_generator('mod_forum');
        $question = $plugin->create_question($setup['forum'], $setup['student'], 'L2', '<p>What is L2?</p>');
        $forums->create_post([
            'discussion' => $question->id, 'parent' => $question->firstpost, 'userid' => $tutor->id,
            'message' => '<p>Look at the page on regularisation.</p>', 'created' => time() + 10,
        ]);
        $this->assertSame(responder::SKIPPED, responder::process((int) $question->firstpost));

        $followup = $forums->create_post([
            'discussion' => $question->id, 'parent' => $question->firstpost, 'userid' => $setup['student']->id,
            'message' => '<p>And how is L2 different from dropout?</p>', 'created' => time() + 20,
        ]);
        $this->assertSame(responder::DRAFTED, responder::process((int) $followup->id));
        $this->assertEquals(0, $DB->count_records('forum_posts', ['discussion' => $question->id, 'userid' => tiko::user_id()]));
    }

    /**
     * Uninstalling the plugin deletes the assistant's user.
     */
    public function test_uninstall_deletes_the_assistant(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/aiforumassist/db/uninstall.php');
        $this->resetAfterTest();
        $id = tiko::user_id();

        $this->assertTrue(xmldb_local_aiforumassist_uninstall());
        $this->assertEquals(1, $DB->get_field('user', 'deleted', ['id' => $id]));
        $this->assertTrue(xmldb_local_aiforumassist_uninstall());
    }

    /**
     * A copy of a course keeps the assistant's settings, notes and active forums with their modes, with the new forum
     * ids; what belongs to the original (last reminder and summary, index time) starts again, and the copy's
     * materials are queued for indexing.
     */
    public function test_backup_and_restore(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $setup = $generator->get_plugin_generator('local_aiforumassist')->create_course_with_forum([
            'review' => 0, 'waitseconds' => 60, 'helplevel' => 'explain', 'reminders' => 1, 'remindermode' => 'auto',
            'notes' => 'Office hours: Tuesdays.', 'summary' => 1, 'lastsummary' => 789,
        ]);
        $course = $setup['course'];
        $news = $generator->create_module('forum', ['course' => $course->id, 'name' => 'News']);
        $social = $generator->create_module('forum', ['course' => $course->id, 'name' => 'Social']);
        $generator->create_module('forum', ['course' => $course->id, 'name' => 'Off']);
        course_config::save((int) $course->id, ['reminderforumid' => $news->id, 'lastreminder' => 123, 'indexedtime' => 456]);
        course_config::set_active_forums((int) $course->id, [(int) $setup['forum']->id => 'auto', (int) $social->id => 'draft']);

        $copyid = $this->copy_course($course);

        $config = course_config::get($copyid);
        $this->assertNotEquals(0, $config->id);
        $this->assertEquals(1, $config->enabled);
        $this->assertEquals(0, $config->review);
        $this->assertEquals(60, $config->waitseconds);
        $this->assertSame('explain', $config->helplevel);
        $this->assertEquals(1, $config->reminders);
        $this->assertSame('auto', $config->remindermode);
        $this->assertSame('Office hours: Tuesdays.', $config->notes);
        $this->assertEquals(1, $config->summary);
        $this->assertEquals(0, $config->lastsummary);
        $this->assertEquals(0, $config->lastreminder);
        $this->assertEquals(0, $config->indexedtime);
        $forums = $DB->get_records_menu('forum', ['course' => $copyid], '', 'name, id');
        $this->assertSame(
            [(int) $forums['Questions'] => 'auto', (int) $forums['Social'] => 'draft'],
            course_config::active_forum_modes($copyid)
        );
        $this->assertEquals($forums['News'], $config->reminderforumid);
        $this->assertSame([(int) $setup['forum']->id, (int) $social->id], course_config::active_forums((int) $course->id));

        $tasks = \core\task\manager::get_adhoc_tasks('\\local_aiforumassist\\task\\reindex_course');
        $courses = array_map(fn($task) => (int) $task->get_custom_data()->courseid, $tasks);
        $this->assertContains($copyid, $courses);
    }

    /**
     * Back up a course and restore it as a new course, as "Copy course" and "Import" do.
     *
     * @param \stdClass $course The course.
     * @return int The new course.
     */
    private function copy_course(\stdClass $course): int {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

        $backup = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $backup->get_backupid();
        $backup->execute_plan();
        $backup->destroy();

        $copyid = \restore_dbops::create_new_course('Deep Learning (copy)', 'DL-COPY', $course->category);
        $restore = new \restore_controller(
            $backupid,
            $copyid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $restore->execute_precheck();
        $restore->execute_plan();
        $restore->destroy();
        return (int) $copyid;
    }
}
