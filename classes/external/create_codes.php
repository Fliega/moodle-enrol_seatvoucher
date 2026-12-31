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
 * Web service: creates voucher codes and returns them.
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
use enrol_seatvoucher\local\codes;
use enrol_seatvoucher\local\pools;

/**
 * Web service: creates voucher codes and returns them.
 */
class create_codes extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'poolid' => new external_value(PARAM_INT, 'pool id'),
            'quantity' => new external_value(PARAM_INT, 'number of codes, up to 500'),
            'maxuses' => new external_value(PARAM_INT, 'uses of each code, 0 for no limit', VALUE_DEFAULT, 1),
            'prefix' => new external_value(PARAM_RAW_TRIMMED, 'text in front of each code', VALUE_DEFAULT, ''),
            'expiresat' => new external_value(PARAM_INT, 'last moment for the codes, 0 for none', VALUE_DEFAULT, 0),
            'name' => new external_value(PARAM_RAW_TRIMMED, 'name of the batch', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Runs the function.
     *
     * @param int $poolid pool id
     * @param int $quantity number of codes, up to 500
     * @param int $maxuses uses of each code, 0 for no limit
     * @param string $prefix text in front of each code
     * @param int $expiresat last moment for the codes, 0 for none
     * @param string $name name of the batch
     * @return array
     */
    public static function execute(
        int $poolid,
        int $quantity,
        int $maxuses = 1,
        string $prefix = '',
        int $expiresat = 0,
        string $name = ''
    ): array {
        [
            'poolid' => $poolid,
            'quantity' => $quantity,
            'maxuses' => $maxuses,
            'prefix' => $prefix,
            'expiresat' => $expiresat,
            'name' => $name,
        ] = self::validate_parameters(self::execute_parameters(), [
            'poolid' => $poolid,
            'quantity' => $quantity,
            'maxuses' => $maxuses,
            'prefix' => $prefix,
            'expiresat' => $expiresat,
            'name' => $name,
        ]);
        self::validate_context(\context_system::instance());
        $pool = pools::get($poolid);
        access::require($pool, false);
        // Larger batches are made in the background, and this function promises to return the codes.
        if ($quantity > codes::DIRECT) {
            throw new \invalid_parameter_exception('quantity is limited to ' . codes::DIRECT);
        }

        global $DB;
        $batch = codes::create_batch($poolid, (object)[
            'name' => $name,
            'prefix' => $prefix,
            'quantity' => $quantity,
            'max_uses' => $maxuses,
            'expires_at' => $expiresat,
        ]);
        return [
            'batchid' => $batch->id,
            'codes' => array_values($DB->get_records('enrol_seatvoucher_codes', ['batchid' => $batch->id], 'id', 'id, code')),
        ];
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'batchid' => new external_value(PARAM_INT, 'batch id'),
            'codes' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'code id'),
                    'code' => new external_value(PARAM_RAW, 'voucher code'),
                ])
            ),
        ]);
    }
}
