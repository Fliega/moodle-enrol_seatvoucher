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
 * Web service: lists seat pools with their balance.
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
 * Web service: lists seat pools with their balance.
 */
class get_pools extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'orgid' => new external_value(PARAM_INT, 'organisation, 0 for all', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Runs the function.
     *
     * @param int $orgid organisation, 0 for all
     * @return array
     */
    public static function execute(int $orgid = 0): array {
        [
            'orgid' => $orgid,
        ] = self::validate_parameters(self::execute_parameters(), [
            'orgid' => $orgid,
        ]);
        self::validate_context(\context_system::instance());
        if (!access::can_open_admin()) {
            require_capability('enrol/seatvoucher:managepools', \context_system::instance());
        }

        $result = [];
        foreach (report::visible_pools(false) as $pool) {
            if ($orgid && $orgid !== (int)$pool->orgid) {
                continue;
            }
            $result[] = [
                'id' => $pool->id,
                'orgid' => $pool->orgid,
                'name' => pools::name($pool),
                'totalseats' => $pool->total_seats,
                'usedseats' => $pool->used_seats,
                'freeseats' => $pool->total_seats - $pool->used_seats,
                'reclaimdays' => $pool->reclaim_inactive_days,
                'validfrom' => $pool->valid_from,
                'validuntil' => $pool->valid_until,
            ];
        }
        return $result;
    }

    /**
     * Result.
     *
     * @return external_multiple_structure
     */
    public static function execute_returns(): external_multiple_structure {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'pool id'),
                'orgid' => new external_value(PARAM_INT, 'organisation id'),
                'name' => new external_value(PARAM_RAW, 'name'),
                'totalseats' => new external_value(PARAM_INT, 'seats of the pool'),
                'usedseats' => new external_value(PARAM_INT, 'seats in use'),
                'freeseats' => new external_value(PARAM_INT, 'free seats'),
                'reclaimdays' => new external_value(PARAM_INT, 'days until an unused seat is released, 0 for never'),
                'validfrom' => new external_value(PARAM_INT, 'start, 0 for none'),
                'validuntil' => new external_value(PARAM_INT, 'end, 0 for none'),
            ])
        );
    }
}
