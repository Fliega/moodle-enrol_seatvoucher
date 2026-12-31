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
 * Record of seat movements.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

/**
 * Writes the ledger. There is no function to change or delete a row: corrections are further rows.
 * Only a privacy request takes the ids of a person out of it.
 */
class ledger {
    /**
     * Person or process behind the present action.
     *
     * @return int 0 for tasks and scripts
     */
    public static function actor(): int {
        global $USER;
        if (CLI_SCRIPT && !(defined('PHPUNIT_TEST') && PHPUNIT_TEST)) {
            return 0;
        }
        return (int)($USER->id ?? 0);
    }

    /**
     * Adds a row.
     *
     * @param int $poolid the pool
     * @param int $userid the learner, 0 for changes of the pool itself
     * @param string $action what happened: opened, adjusted, claimed or one of the reasons in the class seats
     * @param string|null $reason remark, for example how the seat was claimed
     * @param int $delta change of the free seats
     * @param int $balance free seats afterwards
     * @param int|null $codeid the voucher code
     * @param int|null $actorid who did it, null for the current person
     */
    public static function add(
        int $poolid,
        int $userid,
        string $action,
        ?string $reason,
        int $delta,
        int $balance,
        ?int $codeid = null,
        ?int $actorid = null
    ): void {
        global $DB;
        $DB->insert_record('enrol_seatvoucher_ledger', (object)[
            'poolid' => $poolid,
            'userid' => $userid,
            'codeid' => $codeid,
            'action' => $action,
            'reason' => $reason === null ? null : \core_text::substr($reason, 0, 255),
            'delta' => $delta,
            'balance' => $balance,
            'actorid' => $actorid ?? self::actor(),
            'timecreated' => time(),
        ]);
    }
}
