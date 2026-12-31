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
 * Reactions to events of Moodle.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher;

use enrol_seatvoucher\local\domains;
use enrol_seatvoucher\local\invites;
use enrol_seatvoucher\local\managers;
use enrol_seatvoucher\local\seats;

/**
 * Event observers.
 */
class observer {
    /**
     * Gives a seat to people whose email domain belongs to a client.
     *
     * The login is the right moment: the account is confirmed by then, whatever way it was created. A fault here
     * must never keep somebody from logging in.
     *
     * @param \core\event\user_loggedin $event the login
     */
    public static function user_loggedin(\core\event\user_loggedin $event): void {
        if (!enrol_is_enabled('seatvoucher')) {
            return;
        }
        try {
            $user = \core_user::get_user($event->userid);
            if ($user) {
                domains::claim_for_user($user);
            }
        } catch (\Throwable $e) {
            debugging('enrol_seatvoucher: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Gives the seats of a deleted account back to the pools.
     *
     * @param \core\event\user_deleted $event the deletion
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        global $DB;

        $userid = (int)$event->objectid;
        foreach (seats::active_pools($userid) as $poolid) {
            seats::release($poolid, $userid, seats::USERDELETED);
        }
        $DB->delete_records('enrol_seatvoucher_managers', ['userid' => $userid]);
        managers::reset_cache($userid);
        invites::forget((string)($event->other['email'] ?? ''));
    }

    /**
     * Forgets a deleted cohort.
     *
     * @param \core\event\cohort_deleted $event the deletion
     */
    public static function cohort_deleted(\core\event\cohort_deleted $event): void {
        global $DB;
        $DB->set_field('enrol_seatvoucher_pools', 'cohortid', null, ['cohortid' => $event->objectid]);
    }

    /**
     * Forgets a deleted group.
     *
     * @param \core\event\group_deleted $event the deletion
     */
    public static function group_deleted(\core\event\group_deleted $event): void {
        global $DB;
        $DB->set_field('enrol_seatvoucher_pool_courses', 'groupid', null, ['groupid' => $event->objectid]);
    }
}
