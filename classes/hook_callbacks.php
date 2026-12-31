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
 * Callbacks for hooks of Moodle.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher;

use core\hook\navigation\primary_extend;
use enrol_seatvoucher\local\access;

/**
 * Hook callbacks.
 */
class hook_callbacks {
    /**
     * Adds the client portal to the main menu, only for training managers.
     *
     * @param primary_extend $hook the main menu
     */
    public static function primary_extend(primary_extend $hook): void {
        if (during_initial_install() || !isloggedin() || isguestuser() || !access::is_client_manager()) {
            return;
        }
        $hook->get_primaryview()->add(
            get_string('clientportal', 'enrol_seatvoucher'),
            new \moodle_url('/enrol/seatvoucher/portal.php'),
            \navigation_node::TYPE_CUSTOM,
            null,
            'enrol_seatvoucher_portal'
        );
    }
}
