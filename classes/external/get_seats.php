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
 * Web service: lists the people who hold a seat in a pool.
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
use enrol_seatvoucher\local\access;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\local\report;

/**
 * Web service: lists the people who hold a seat in a pool.
 */
class get_seats extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'poolid' => new external_value(PARAM_INT, 'pool id'),
            'page' => new external_value(PARAM_INT, 'page, from 0', VALUE_DEFAULT, 0),
            'perpage' => new external_value(PARAM_INT, 'rows on a page, up to 500', VALUE_DEFAULT, 100),
        ]);
    }

    /**
     * Runs the function.
     *
     * @param int $poolid pool id
     * @param int $page page, from 0
     * @param int $perpage rows on a page, up to 500
     * @return array
     */
    public static function execute(int $poolid, int $page = 0, int $perpage = 100): array {
        [
            'poolid' => $poolid,
            'page' => $page,
            'perpage' => $perpage,
        ] = self::validate_parameters(self::execute_parameters(), [
            'poolid' => $poolid,
            'page' => $page,
            'perpage' => $perpage,
        ]);
        self::validate_context(\context_system::instance());
        $pool = pools::get($poolid);
        access::require($pool, false);

        [$total, $rows] = report::seats($poolid, '', max(0, $page), min(500, max(1, $perpage)));
        $seats = [];
        foreach ($rows as $row) {
            $seats[] = [
                'userid' => $row->userid,
                'fullname' => fullname($row),
                'email' => $row->email,
                'source' => $row->source,
                'timeclaimed' => $row->timeclaimed,
                'started' => $row->started,
                'completedcourses' => $row->completed,
            ];
        }
        return ['total' => $total, 'seats' => $seats];
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'total' => new external_value(PARAM_INT, 'number of seats in use'),
            'seats' => new external_multiple_structure(
                new external_single_structure([
                    'userid' => new external_value(PARAM_INT, 'user id'),
                    'fullname' => new external_value(PARAM_RAW, 'name'),
                    'email' => new external_value(PARAM_RAW, 'email address'),
                    'source' => new external_value(PARAM_ALPHA, 'code, invite, domain or manual'),
                    'timeclaimed' => new external_value(PARAM_INT, 'time of the claim'),
                    'started' => new external_value(PARAM_BOOL, 'whether a course was opened'),
                    'completedcourses' => new external_value(PARAM_INT, 'completed courses of the pool'),
                ])
            ),
        ]);
    }
}
