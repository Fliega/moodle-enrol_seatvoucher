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
 * Form that adds courses to a pool.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Adds courses to a pool.
 */
class courses_form extends \moodleform {
    use course_fields;

    /**
     * Fields.
     */
    protected function definition() {
        $this->_form->addElement('hidden', 'pool');
        $this->_form->setType('pool', PARAM_INT);
        $this->add_course_fields(true);
        $this->add_action_buttons(true, get_string('addcourses', 'enrol_seatvoucher'));
    }

    /**
     * Checks the values.
     *
     * @param array $data the values
     * @param array $files not used
     * @return array
     */
    public function validation($data, $files) {
        return parent::validation($data, $files) + $this->validate_course_fields($data);
    }
}
