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
 * Web service: lists client organisations.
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
use enrol_seatvoucher\local\orgs;

/**
 * Web service: lists client organisations.
 */
class get_organisations extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([]);
    }

    /**
     * Runs the function.
     *
     * @return array
     */
    public static function execute(): array {
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('enrol/seatvoucher:manageorgs', $context);

        global $DB;
        $result = [];
        foreach ($DB->get_records('enrol_seatvoucher_orgs', null, 'name, id') as $org) {
            $result[] = [
                'id' => $org->id,
                'name' => orgs::name($org),
                'code' => $org->code,
                'domains' => (string)$org->allowed_domains,
                'contractstart' => $org->contract_start,
                'contractend' => $org->contract_end,
                'active' => (int)$org->status === orgs::ACTIVE,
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
                'id' => new external_value(PARAM_INT, 'organisation id'),
                'name' => new external_value(PARAM_RAW, 'name'),
                'code' => new external_value(PARAM_RAW, 'short code'),
                'domains' => new external_value(PARAM_RAW, 'email domains, one on each line'),
                'contractstart' => new external_value(PARAM_INT, 'start of the contract, 0 for none'),
                'contractend' => new external_value(PARAM_INT, 'end of the contract, 0 for none'),
                'active' => new external_value(PARAM_BOOL, 'whether seats can be claimed'),
            ])
        );
    }
}
