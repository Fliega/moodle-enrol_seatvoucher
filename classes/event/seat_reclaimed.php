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
 * Event: a seat was given back to its pool.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\event;

/**
 * Event: a seat was given back to its pool.
 */
class seat_reclaimed extends base {
    /**
     * Sets the fixed values.
     */
    protected function init() {
        parent::init();
        $this->data['crud'] = 'u';
        $this->data['objecttable'] = 'enrol_seatvoucher_seats';
    }

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event_seat_reclaimed', 'enrol_seatvoucher');
    }

    /**
     * What happened, for the log.
     *
     * @return string
     */
    public function get_description() {
        return "The seat of the user with id '{$this->relateduserid}' of the pool with id '{$this->other['poolid']}'"
            . " was released ({$this->other['reason']}).";
    }
}
