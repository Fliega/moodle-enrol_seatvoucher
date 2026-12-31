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
 * Brings enrolments in line with a pool.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\task;

use enrol_seatvoucher\local\pools;

/**
 * Ad hoc task: brings the enrolments of all seats in line with the pool.
 */
class sync_pool_task extends \core\task\adhoc_task {
    /**
     * Orders the task, unless the same one is already waiting. One that is running does not count, because it may
     * have read the data before the change that this order is about.
     *
     * @param int $id the pool
     */
    public static function queue(int $id): void {
        foreach (\core\task\manager::get_adhoc_tasks(self::class, false, true) as $waiting) {
            if ((int)$waiting->get_custom_data()->id === $id) {
                return;
            }
        }
        $task = new self();
        $task->set_custom_data(['id' => $id]);
        \core\task\manager::queue_adhoc_task($task);
    }

    /**
     * Runs the task.
     */
    public function execute() {
        pools::sync((int)$this->get_custom_data()->id);
    }
}
