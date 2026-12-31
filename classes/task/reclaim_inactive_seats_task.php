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
 * Releases seats that nobody uses.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\task;

use enrol_seatvoucher\local\invites;
use enrol_seatvoucher\local\reclaimer;

/**
 * Scheduled task: unused seats go back to their pools, and old invitations are deleted.
 */
class reclaim_inactive_seats_task extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_reclaim', 'enrol_seatvoucher');
    }

    /**
     * Runs the task.
     */
    public function execute() {
        if (enrol_is_enabled('seatvoucher')) {
            mtrace('Released seats: ' . reclaimer::run());
        }
        invites::delete_old();
    }
}
