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
 * Event: a voucher code or a batch of codes was revoked.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\event;

/**
 * Event: a voucher code or a batch of codes was revoked.
 */
class code_revoked extends base {
    /**
     * Sets the fixed values.
     */
    protected function init() {
        parent::init();
        $this->data['crud'] = 'u';
        $this->data['objecttable'] = 'enrol_seatvoucher_codes';
    }

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event_code_revoked', 'enrol_seatvoucher');
    }

    /**
     * What happened, for the log.
     *
     * @return string
     */
    public function get_description() {
        $what = empty($this->other['batch']) ? 'code' : 'batch';
        return "The user with id '{$this->userid}' revoked the $what with id '{$this->objectid}'"
            . " of the pool with id '{$this->other['poolid']}'.";
    }
}
