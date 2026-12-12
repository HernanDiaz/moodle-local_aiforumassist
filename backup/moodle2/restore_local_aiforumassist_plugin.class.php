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
 * Restore of AI Forum Pro in a course.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Restores the course settings and the forums where the assistant answers.
 *
 * Moodle restores course.xml only into a new course or when "Overwrite course configuration" is chosen,
 * so the settings replace the target course's ones, and the restored forums join its active forums.
 * Importing activities into an existing course keeps that course's settings and active forums as they are.
 *
 * The course settings are read before the activities exist, so they wait until the end of the restore,
 * when the new ids of the forums are known.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_local_aiforumassist_plugin extends restore_local_plugin {
    /** @var stdClass|null Course settings waiting for the new forum ids. */
    private ?stdClass $config = null;

    /** @var array Old ids of the forums where the assistant answered => their mode ('' in older backups). */
    private array $forums = [];

    /**
     * Paths of the assistant's elements inside course.xml.
     *
     * @return restore_path_element[]
     */
    protected function define_course_plugin_structure() {
        return [
            new restore_path_element('aiforumassist_config', $this->get_pathfor('/aiforumassist_config')),
            new restore_path_element('aiforumassist_forum', $this->get_pathfor('/aiforumassist_forums/aiforumassist_forum')),
        ];
    }

    /**
     * Keep the course settings for the end of the restore.
     *
     * @param array $data Decoded element data.
     */
    public function process_aiforumassist_config($data) {
        $this->config = (object) $data;
    }

    /**
     * Keep an active forum for the end of the restore.
     *
     * @param array $data Decoded element data.
     */
    public function process_aiforumassist_forum($data) {
        $this->forums[(int) $data['forumid']] = (string) ($data['mode'] ?? '');
    }

    /**
     * With the activities restored: store the settings, turn the assistant on in the restored forums, and
     * queue the indexing of the course materials.
     */
    public function after_restore_course() {
        $courseid = (int) $this->task->get_courseid();
        $newforum = fn(int $oldid): int => $oldid ? (int) $this->get_mappingid('forum', $oldid) : 0;

        if ($this->config) {
            $values = array_intersect_key((array) $this->config, \local_aiforumassist\course_config::DEFAULTS);
            // A reminder forum that was not restored falls back to the announcements forum (0).
            $values['reminderforumid'] = $newforum((int) ($values['reminderforumid'] ?? 0));
            $values = ['lastreminder' => 0, 'lastsummary' => 0] + $values;
            \local_aiforumassist\course_config::save($courseid, $values);
            // Backups made before v0.6 have the teacher's notes here; later ones, in AI Course Index.
            if (trim((string) ($this->config->notes ?? '')) !== '') {
                \local_aicourseindex\notes::set($courseid, (string) $this->config->notes);
            }
        }

        // Backups made before the mode of each forum existed take the course's review setting.
        $config = \local_aiforumassist\course_config::get($courseid);
        $default = $config->review ? \local_aiforumassist\course_config::MODE_DRAFT : \local_aiforumassist\course_config::MODE_AUTO;
        $forums = [];
        foreach ($this->forums as $oldid => $mode) {
            $newid = $newforum((int) $oldid);
            if ($newid) {
                $forums[$newid] = $mode !== '' ? $mode : $default;
            }
        }
        if ($forums) {
            \local_aiforumassist\course_config::set_active_forums(
                $courseid,
                $forums + \local_aiforumassist\course_config::active_forum_modes($courseid)
            );
        }

        if (\local_aiforumassist\course_config::get($courseid)->enabled) {
            \local_aicourseindex\content\indexer::queue($courseid);
        }
    }
}
