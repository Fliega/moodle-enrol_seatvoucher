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
 * Web service: creates a client organisation.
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
use enrol_seatvoucher\local\orgs;

/**
 * Web service: creates a client organisation.
 */
class create_organisation extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'name' => new external_value(PARAM_RAW_TRIMMED, 'name'),
            'code' => new external_value(PARAM_RAW_TRIMMED, 'short code: letters, digits and hyphens'),
            'domains' => new external_value(PARAM_RAW, 'email domains, separated by spaces', VALUE_DEFAULT, ''),
            'contractstart' => new external_value(PARAM_INT, 'start of the contract, 0 for none', VALUE_DEFAULT, 0),
            'contractend' => new external_value(PARAM_INT, 'end of the contract, 0 for none', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Runs the function.
     *
     * @param string $name name
     * @param string $code short code: letters, digits and hyphens
     * @param string $domains email domains, separated by spaces
     * @param int $contractstart start of the contract, 0 for none
     * @param int $contractend end of the contract, 0 for none
     * @return array
     */
    public static function execute(
        string $name,
        string $code,
        string $domains = '',
        int $contractstart = 0,
        int $contractend = 0
    ): array {
        [
            'name' => $name,
            'code' => $code,
            'domains' => $domains,
            'contractstart' => $contractstart,
            'contractend' => $contractend,
        ] = self::validate_parameters(self::execute_parameters(), [
            'name' => $name,
            'code' => $code,
            'domains' => $domains,
            'contractstart' => $contractstart,
            'contractend' => $contractend,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('enrol/seatvoucher:manageorgs', $context);

        return ['id' => orgs::save((object)[
            'name' => $name,
            'code' => $code,
            'allowed_domains' => $domains,
            'contract_start' => $contractstart,
            'contract_end' => $contractend,
        ])];
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'organisation id'),
        ]);
    }
}
