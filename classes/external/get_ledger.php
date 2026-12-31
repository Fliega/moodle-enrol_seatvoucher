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
 * Web service: reads the seat movements of a pool.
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

/**
 * Web service: reads the seat movements of a pool.
 */
class get_ledger extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'poolid' => new external_value(PARAM_INT, 'pool id'),
            'sinceid' => new external_value(PARAM_INT, 'only rows after this id', VALUE_DEFAULT, 0),
            'limit' => new external_value(PARAM_INT, 'number of rows, up to 1000', VALUE_DEFAULT, 200),
        ]);
    }

    /**
     * Runs the function.
     *
     * @param int $poolid pool id
     * @param int $sinceid only rows after this id
     * @param int $limit number of rows, up to 1000
     * @return array
     */
    public static function execute(int $poolid, int $sinceid = 0, int $limit = 200): array {
        [
            'poolid' => $poolid,
            'sinceid' => $sinceid,
            'limit' => $limit,
        ] = self::validate_parameters(self::execute_parameters(), [
            'poolid' => $poolid,
            'sinceid' => $sinceid,
            'limit' => $limit,
        ]);
        self::validate_context(\context_system::instance());
        $pool = pools::get($poolid);
        access::require($pool, false);

        global $DB;
        $rows = $DB->get_records_select(
            'enrol_seatvoucher_ledger',
            'poolid = ? AND id > ?',
            [$poolid, $sinceid],
            'id',
            'id, userid, action, reason, delta, balance, actorid, timecreated',
            0,
            min(1000, max(1, $limit))
        );
        return array_map(fn($row) => ['reason' => (string)$row->reason] + (array)$row, array_values($rows));
    }

    /**
     * Result.
     *
     * @return external_multiple_structure
     */
    public static function execute_returns(): external_multiple_structure {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'row id'),
                'userid' => new external_value(PARAM_INT, 'learner, 0 for changes of the pool'),
                'action' => new external_value(PARAM_ALPHA, 'what happened'),
                'reason' => new external_value(PARAM_RAW, 'remark'),
                'delta' => new external_value(PARAM_INT, 'change of the free seats'),
                'balance' => new external_value(PARAM_INT, 'free seats afterwards'),
                'actorid' => new external_value(PARAM_INT, 'who did it, 0 for a task'),
                'timecreated' => new external_value(PARAM_INT, 'time'),
            ])
        );
    }
}
