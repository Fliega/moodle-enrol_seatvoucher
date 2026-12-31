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
 * Dates in forms.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

/**
 * Helps with days that are chosen in a form.
 */
class dates {
    /**
     * Last second of a day, so that "valid until 31 December" includes that day.
     *
     * @param int $time any time on that day, or 0 for no end
     * @return int
     */
    public static function end_of_day(int $time): int {
        if (!$time) {
            return 0;
        }
        $date = usergetdate($time);
        return make_timestamp($date['year'], $date['mon'], $date['mday'], 23, 59, 59);
    }

    /**
     * Day for a page.
     *
     * @param int $time the time, or 0
     * @param string $empty text for 0
     * @return string
     */
    public static function day(int $time, string $empty = ''): string {
        return $time ? userdate($time, get_string('strftimedatemonthabbr', 'langconfig')) : $empty;
    }
}
