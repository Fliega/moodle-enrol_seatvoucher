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
 * Rights needed to put a course into a pool.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

/**
 * Checks a course, a role and a group before they go into a pool. Used by the form and the web service.
 */
class course_access {
    /**
     * Returns what is missing.
     *
     * @param int $courseid the course
     * @param int $roleid the role for the learners
     * @param string $groupname the group for the learners, empty for none
     * @return string|null message, null when all is well
     */
    public static function problem(int $courseid, int $roleid, string $groupname): ?string {
        if (!access::can_use_course($courseid)) {
            return get_string('error_course', 'enrol_seatvoucher', $courseid);
        }
        $context = \context_course::instance($courseid);
        // A pool must not hand out a role that the person could not give to anybody directly.
        if (!array_key_exists($roleid, get_assignable_roles($context))) {
            return get_string('error_role', 'enrol_seatvoucher');
        }
        if (
            trim($groupname) !== '' && !groups_get_group_by_name($courseid, trim($groupname))
            && !has_capability('moodle/course:managegroups', $context)
        ) {
            return get_string('error_group', 'enrol_seatvoucher');
        }
        return null;
    }

    /**
     * Stops when something is missing.
     *
     * @param int $courseid the course
     * @param int $roleid the role for the learners
     * @param string $groupname the group for the learners, empty for none
     */
    public static function check(int $courseid, int $roleid, string $groupname): void {
        if ($problem = self::problem($courseid, $roleid, $groupname)) {
            throw new \moodle_exception('error_invalid', 'enrol_seatvoucher', '', $problem);
        }
    }
}
