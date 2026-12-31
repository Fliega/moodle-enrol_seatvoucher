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
 * Web service: takes a seat back and ends the enrolment.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use enrol_seatvoucher\local\access;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\local\seats;

/**
 * Web service: takes a seat back and ends the enrolment.
 */
class release_seat extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'poolid' => new external_value(PARAM_INT, 'pool id'),
            'userid' => new external_value(PARAM_INT, 'user id'),
        ]);
    }

    /**
     * Runs the function.
     *
     * @param int $poolid pool id
     * @param int $userid user id
     * @return array
     */
    public static function execute(int $poolid, int $userid): array {
        [
            'poolid' => $poolid,
            'userid' => $userid,
        ] = self::validate_parameters(self::execute_parameters(), [
            'poolid' => $poolid,
            'userid' => $userid,
        ]);
        self::validate_context(\context_system::instance());
        $pool = pools::get($poolid);
        access::require($pool, false);

        return ['released' => seats::release($poolid, $userid, seats::REVOKED)];
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'released' => new external_value(PARAM_BOOL, 'false if the person had no seat'),
        ]);
    }
}
