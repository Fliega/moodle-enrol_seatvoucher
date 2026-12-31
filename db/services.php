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
 * Web services.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [];
foreach (
    [
        'get_organisations' => ['read', 'Lists client organisations.', 'enrol/seatvoucher:manageorgs'],
        'create_organisation' => ['write', 'Creates a client organisation.', 'enrol/seatvoucher:manageorgs'],
        'get_pools' => ['read', 'Lists seat pools with their balance.', 'enrol/seatvoucher:managepools'],
        'create_pool' => ['write', 'Creates a seat pool with its courses.', 'enrol/seatvoucher:managepools'],
        'update_pool_seats' => ['write', 'Changes the number of seats of a pool.', 'enrol/seatvoucher:managepools'],
        'create_codes' => ['write', 'Creates voucher codes and returns them.', 'enrol/seatvoucher:managepools'],
        'revoke_code' => ['write', 'Revokes a voucher code.', 'enrol/seatvoucher:managepools'],
        'get_seats' => ['read', 'Lists the people who hold a seat in a pool.', 'enrol/seatvoucher:managepools'],
        'assign_seat' => ['write', 'Gives a seat to a person.', 'enrol/seatvoucher:managepools'],
        'release_seat' => ['write', 'Takes a seat back and ends the enrolment.', 'enrol/seatvoucher:managepools'],
        'get_ledger' => ['read', 'Reads the seat movements of a pool.', 'enrol/seatvoucher:managepools'],
        'claim_code' => ['write', 'Redeems a voucher code for the calling person.', 'enrol/seatvoucher:claim'],
    ] as $name => [$type, $description, $capability]
) {
    $functions['enrol_seatvoucher_' . $name] = [
        'classname' => 'enrol_seatvoucher\external\\' . $name,
        'description' => $description,
        'type' => $type,
        'capabilities' => $capability,
    ];
}
unset($name, $type, $description, $capability);

$services = [
    'SeatVoucher' => [
        'shortname' => 'enrol_seatvoucher',
        'functions' => array_keys($functions),
        'restrictedusers' => 1,
        'enabled' => 0,
    ],
];
