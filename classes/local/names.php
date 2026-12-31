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
 * Names that people have typed.
 *
 * @package    enrol_seatvoucher
 * @copyright  2027 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

/**
 * Prepares names of organisations and pools for output.
 */
class names {
    /**
     * Applies the filters for multilingual names and removes tags, but keeps a sign as in "Under <30".
     *
     * @param string $name the name as it is stored
     * @return string plain text, to be escaped on output
     */
    public static function plain(string $name): string {
        // The function format_string() cuts everything after a "<" that does not belong to a tag.
        $sign = "\u{E000}";
        $name = preg_replace('~<(?![a-z/!?][^<>]*>)~i', $sign, str_replace($sign, '', $name));
        return str_replace($sign, '<', format_string($name, true, [
            'context' => \context_system::instance(), 'escape' => false,
        ]));
    }
}
