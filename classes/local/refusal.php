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
 * A request that the rules of a pool do not allow.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

/**
 * Refusal with a reason that can be shown to the person.
 *
 * The error code is "refused_" and the reason, so that pages and web services can tell a full pool from a wrong code.
 */
class refusal extends \moodle_exception {
    /**
     * Constructor.
     *
     * @param string $reason short name of the reason, for example "full"
     * @param mixed $a values for the text
     */
    public function __construct(
        /** @var string short name of the reason */
        public readonly string $reason,
        $a = null
    ) {
        parent::__construct('refused_' . $reason, 'enrol_seatvoucher', '', $a);
    }

    /**
     * Text for the staff and the training managers. The message itself speaks to the person who wants a seat.
     *
     * @return string
     */
    public function staff_text(): string {
        return in_array($this->reason, ['disabled', 'ended', 'notyet'])
            ? get_string('closed_' . $this->reason, 'enrol_seatvoucher', $this->a) : $this->getMessage();
    }
}
