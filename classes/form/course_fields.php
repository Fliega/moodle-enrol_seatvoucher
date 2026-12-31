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
 * Fields for courses, role and group.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\form;

use enrol_seatvoucher\local\course_access;

/**
 * The part that the forms for a new pool and for further courses share.
 */
trait course_fields {
    /**
     * Adds the fields.
     *
     * @param bool $required whether a course has to be chosen
     */
    protected function add_course_fields(bool $required): void {
        $mform = $this->_form;

        $mform->addElement('course', 'courses', get_string('courses'), [
            'multiple' => true,
            'requiredcapabilities' => ['enrol/seatvoucher:managepools', 'moodle/course:enrolconfig'],
        ]);
        $mform->addHelpButton('courses', 'poolcourses', 'enrol_seatvoucher');
        if ($required) {
            $mform->addRule('courses', null, 'required', null, 'client');
        }

        $roles = get_default_enrol_roles(\context_system::instance());
        $mform->addElement('select', 'roleid', get_string('role'), $roles);
        $mform->setDefault('roleid', get_config('enrol_seatvoucher', 'roleid'));

        $mform->addElement('text', 'groupname', get_string('groupname', 'enrol_seatvoucher'), ['maxlength' => 254]);
        $mform->setType('groupname', PARAM_TEXT);
        $mform->addHelpButton('groupname', 'groupname', 'enrol_seatvoucher');
    }

    /**
     * Checks the fields.
     *
     * @param array $data the values
     * @return string[] field name => message
     */
    protected function validate_course_fields(array $data): array {
        foreach ($data['courses'] ?? [] as $courseid) {
            if ($problem = course_access::problem((int)$courseid, (int)$data['roleid'], (string)$data['groupname'])) {
                return ['courses' => $problem];
            }
        }
        return [];
    }
}
