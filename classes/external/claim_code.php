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
 * Web service: redeems a voucher code for the calling person.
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
use enrol_seatvoucher\local\codes;
use enrol_seatvoucher\local\pools;

/**
 * Web service: redeems a voucher code for the calling person.
 */
class claim_code extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'code' => new external_value(PARAM_RAW, 'voucher code'),
        ]);
    }

    /**
     * Runs the function.
     *
     * @param string $code voucher code
     * @return array
     */
    public static function execute(string $code): array {
        [
            'code' => $code,
        ] = self::validate_parameters(self::execute_parameters(), [
            'code' => $code,
        ]);
        global $USER;

        self::validate_context(\context_system::instance());
        // The right to claim is checked in each course of the pool, which is known only after the code was found.
        $seat = codes::redeem($code, (int)$USER->id);
        return ['courseids' => array_values(array_map(
            fn($course) => (int)$course->courseid,
            pools::courses((int)$seat->poolid)
        ))];
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'courseids' => new external_multiple_structure(new external_value(PARAM_INT, 'course id'), 'courses that are now open'),
        ]);
    }
}
