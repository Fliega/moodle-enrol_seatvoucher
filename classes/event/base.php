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
 * Common parts of the events.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\event;

/**
 * Base of all events of the plugin.
 *
 * All of them happen in the system context, because a pool can cover courses in several categories. Codes, links and
 * email addresses never go into an event: other plugins may store or send it.
 */
abstract class base extends \core\event\base {
    /**
     * Sets the fixed values.
     */
    protected function init() {
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->context = \context_system::instance();
    }

    /**
     * Creates the event.
     *
     * @param int $objectid row that has changed
     * @param int $relateduserid the person concerned, 0 for none
     * @param array $other further ids
     * @return static
     */
    public static function from_ids(int $objectid, int $relateduserid = 0, array $other = []): static {
        $data = ['objectid' => $objectid, 'other' => $other, 'userid' => \enrol_seatvoucher\local\ledger::actor()];
        if ($relateduserid) {
            $data['relateduserid'] = $relateduserid;
        }
        return static::create($data);
    }

    /**
     * Page of the pool, where there is one.
     *
     * @return \moodle_url|null
     */
    public function get_url() {
        $poolid = $this->other['poolid'] ?? null;
        return $poolid ? new \moodle_url('/enrol/seatvoucher/pool.php', ['id' => $poolid]) : null;
    }

    /**
     * Backups do not contain these tables.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => static::class, 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Backups do not contain these tables.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
