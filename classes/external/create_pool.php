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
 * Web service: creates a seat pool with its courses.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use enrol_seatvoucher\local\course_access;
use enrol_seatvoucher\local\pools;

/**
 * Web service: creates a seat pool with its courses.
 */
class create_pool extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'orgid' => new external_value(PARAM_INT, 'organisation id'),
            'name' => new external_value(PARAM_RAW_TRIMMED, 'name'),
            'totalseats' => new external_value(PARAM_INT, 'number of seats'),
            'courseids' => new external_multiple_structure(
                new external_value(PARAM_INT, 'course id'),
                'courses that a seat opens'
            ),
            'validfrom' => new external_value(PARAM_INT, 'start, 0 for none', VALUE_DEFAULT, 0),
            'validuntil' => new external_value(PARAM_INT, 'end, 0 for none', VALUE_DEFAULT, 0),
            'reclaimdays' => new external_value(PARAM_INT, 'days until an unused seat is released, 0 for never', VALUE_DEFAULT, 0),
            'groupname' => new external_value(PARAM_TEXT, 'group for the learners in each course', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Runs the function.
     *
     * @param int $orgid organisation id
     * @param string $name name
     * @param int $totalseats number of seats
     * @param int[] $courseids courses that a seat opens
     * @param int $validfrom start, 0 for none
     * @param int $validuntil end, 0 for none
     * @param int $reclaimdays days until an unused seat is released, 0 for never
     * @param string $groupname group for the learners in each course
     * @return array
     */
    public static function execute(
        int $orgid,
        string $name,
        int $totalseats,
        array $courseids,
        int $validfrom = 0,
        int $validuntil = 0,
        int $reclaimdays = 0,
        string $groupname = ''
    ): array {
        [
            'orgid' => $orgid,
            'name' => $name,
            'totalseats' => $totalseats,
            'courseids' => $courseids,
            'validfrom' => $validfrom,
            'validuntil' => $validuntil,
            'reclaimdays' => $reclaimdays,
            'groupname' => $groupname,
        ] = self::validate_parameters(self::execute_parameters(), [
            'orgid' => $orgid,
            'name' => $name,
            'totalseats' => $totalseats,
            'courseids' => $courseids,
            'validfrom' => $validfrom,
            'validuntil' => $validuntil,
            'reclaimdays' => $reclaimdays,
            'groupname' => $groupname,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('enrol/seatvoucher:managepools', $context);
        $courseids = array_unique($courseids);
        $roleid = (int)get_config('enrol_seatvoucher', 'roleid');
        foreach ($courseids as $courseid) {
            course_access::check((int)$courseid, $roleid, $groupname);
        }

        $id = pools::save((object)[
            'orgid' => $orgid,
            'name' => $name,
            'total_seats' => $totalseats,
            'valid_from' => $validfrom,
            'valid_until' => $validuntil,
            'reclaim_inactive_days' => $reclaimdays,
        ]);
        foreach ($courseids as $courseid) {
            pools::add_course($id, (int)$courseid, $roleid, $groupname);
        }
        return ['id' => $id];
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'pool id'),
        ]);
    }
}
