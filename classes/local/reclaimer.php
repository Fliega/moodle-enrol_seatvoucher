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
 * Release of seats that nobody uses.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

/**
 * Takes seats back from people who have not opened any course of the pool in time.
 *
 * Whoever has opened a course once keeps the seat until the pool ends, also after a long break.
 */
class reclaimer {
    /**
     * Works through all pools.
     *
     * @return int number of released seats
     */
    public static function run(): int {
        global $DB;

        $released = 0;
        $pools = $DB->get_records_select('enrol_seatvoucher_pools', 'used_seats > 0 AND status = ?', [pools::ACTIVE], 'id');
        foreach ($pools as $pool) {
            self::mark_started((int)$pool->id);
            if ($pool->reclaim_inactive_days > 0) {
                $released += self::release_unused($pool);
            }
        }
        return $released;
    }

    /**
     * Notes who has opened a course since the claim. Moodle forgets the last access when an enrolment ends.
     *
     * @param int $poolid the pool
     */
    private static function mark_started(int $poolid): void {
        global $DB;

        $last = 0;
        do {
            $rows = $DB->get_records_sql(
                'SELECT s.id, MIN(la.timeaccess) AS started
                   FROM {enrol_seatvoucher_seats} s
                   JOIN {enrol_seatvoucher_pool_courses} pc ON pc.poolid = s.poolid
                   JOIN {user_lastaccess} la ON la.userid = s.userid AND la.courseid = pc.courseid
                  WHERE s.poolid = ? AND s.status = ? AND s.timestarted = 0 AND la.timeaccess >= s.timeclaimed AND s.id > ?
               GROUP BY s.id
               ORDER BY s.id',
                [$poolid, seats::ACTIVE, $last],
                0,
                1000
            );
            foreach ($rows as $row) {
                $last = (int)$row->id;
                $DB->set_field('enrol_seatvoucher_seats', 'timestarted', $row->started, ['id' => $row->id]);
            }
        } while ($rows);
    }

    /**
     * Moment from which the days count, apart from the claim itself.
     *
     * Nobody can start a course that is hidden or begins next month, so the days run from the first course that is open.
     *
     * @param int $poolid the pool
     * @return int|null null while no course is open
     */
    private static function opened(int $poolid): ?int {
        $starts = [];
        foreach (pools::courses($poolid) as $course) {
            if ($course->visible) {
                $starts[] = (int)$course->startdate;
            }
        }
        $first = $starts ? min($starts) : null;
        return $first === null || $first > time() ? null : $first;
    }

    /**
     * Releases the unused seats of a pool.
     *
     * @param \stdClass $pool the pool
     * @return int number of released seats
     */
    private static function release_unused(\stdClass $pool): int {
        global $DB;

        $limit = time() - $pool->reclaim_inactive_days * DAYSECS;
        $opened = self::opened((int)$pool->id);
        if ($opened === null || $opened > $limit) {
            return 0;
        }
        $released = $last = 0;
        do {
            $rows = $DB->get_records_select(
                'enrol_seatvoucher_seats',
                'poolid = ? AND status = ? AND timestarted = 0 AND timeclaimed <= ? AND id > ?',
                [$pool->id, seats::ACTIVE, $limit, $last],
                'id',
                'id, userid, timeclaimed',
                0,
                500
            );
            foreach ($rows as $row) {
                $last = (int)$row->id;
                $done = seats::release(
                    (int)$pool->id,
                    (int)$row->userid,
                    seats::INACTIVE,
                    // Somebody may have opened the course while the others were being released.
                    fn() => !self::has_started((int)$pool->id, (int)$row->userid, (int)$row->timeclaimed)
                );
                $released += (int)$done;
            }
        } while ($rows);
        return $released;
    }

    /**
     * Whether a person has opened a course of the pool since the claim.
     *
     * @param int $poolid the pool
     * @param int $userid the person
     * @param int $since time of the claim
     * @return bool
     */
    private static function has_started(int $poolid, int $userid, int $since): bool {
        global $DB;
        return $DB->record_exists_sql(
            'SELECT 1
               FROM {user_lastaccess} la
               JOIN {enrol_seatvoucher_pool_courses} pc ON pc.courseid = la.courseid
              WHERE pc.poolid = ? AND la.userid = ? AND la.timeaccess >= ?',
            [$poolid, $userid, $since]
        );
    }
}
