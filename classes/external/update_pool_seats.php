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
 * Web service: changes the number of seats of a pool.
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

/**
 * Web service: changes the number of seats of a pool.
 */
class update_pool_seats extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'poolid' => new external_value(PARAM_INT, 'pool id'),
            'totalseats' => new external_value(PARAM_INT, 'new number of seats'),
        ]);
    }

    /**
     * Runs the function.
     *
     * @param int $poolid pool id
     * @param int $totalseats new number of seats
     * @return array
     */
    public static function execute(int $poolid, int $totalseats): array {
        [
            'poolid' => $poolid,
            'totalseats' => $totalseats,
        ] = self::validate_parameters(self::execute_parameters(), [
            'poolid' => $poolid,
            'totalseats' => $totalseats,
        ]);
        self::validate_context(\context_system::instance());
        $pool = pools::get($poolid);
        access::require($pool, false);

        pools::save((object)['id' => $poolid, 'total_seats' => $totalseats]);
        $pool = pools::get($poolid);
        return ['totalseats' => $pool->total_seats, 'freeseats' => $pool->total_seats - $pool->used_seats];
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'totalseats' => new external_value(PARAM_INT, 'seats of the pool'),
            'freeseats' => new external_value(PARAM_INT, 'free seats'),
        ]);
    }
}
