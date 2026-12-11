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

namespace local_aiforumassist\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * The teacher asks the assistant a question, as a student would, to see what it answers.
 *
 * Custom data: courseid.
 *
 * @package    local_aiforumassist
 * @copyright  2026 Hernán Díaz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class preview extends \moodleform {
    /** Longest question, in characters. */
    public const MAX_LENGTH = 2000;

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'courseid', $this->_customdata['courseid']);
        $mform->setType('courseid', PARAM_INT);

        $mform->addElement('textarea', 'question', get_string('preview_question', 'local_aiforumassist'), [
            'rows' => 4, 'cols' => 70, 'maxlength' => self::MAX_LENGTH,
        ]);
        $mform->setType('question', PARAM_TEXT);
        $mform->addRule('question', null, 'required', null, 'client');
        $mform->addRule('question', null, 'maxlength', self::MAX_LENGTH, 'client');

        $this->add_action_buttons(false, get_string('preview_submit', 'local_aiforumassist', \local_aiforumassist\tiko::name()));
    }
}
