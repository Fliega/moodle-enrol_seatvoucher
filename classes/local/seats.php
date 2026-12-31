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
 * Claiming and releasing seats.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

use enrol_seatvoucher\event\pool_exhausted;
use enrol_seatvoucher\event\seat_claimed;
use enrol_seatvoucher\event\seat_reclaimed;

/**
 * The heart of the plugin: every seat is taken and given back here, whatever the way.
 *
 * Two locks are used, always in this order. The lock of the person in the pool is held from the first check to the last
 * enrolment, so that a claim and a release of the same seat cannot overlap. The lock of the pool is held only while seats
 * are counted and written, because a whole class may redeem codes in the same minute.
 */
class seats {
    /** @var int the seat is in use */
    public const ACTIVE = 1;
    /** @var int the seat was given back */
    public const RELEASED = 0;

    /** @var string[] tables of the codes and invitations */
    private const TICKETS = ['code' => 'enrol_seatvoucher_codes', 'invite' => 'enrol_seatvoucher_invites'];

    /** @var string taken away by a person */
    public const REVOKED = 'revoked';
    /** @var string not used in time */
    public const INACTIVE = 'inactive';
    /** @var string the account was deleted */
    public const USERDELETED = 'userdeleted';
    /** @var string the enrolment failed right after the claim */
    public const FAILED = 'failed';

    /**
     * Gives a seat to a person and enrols them in all courses of the pool.
     *
     * @param int $poolid the pool
     * @param int $userid the person
     * @param string $source code, invite, domain or manual
     * @param int|null $sourceid id of the code or invitation
     * @return \stdClass row of the table seats
     */
    public static function claim(int $poolid, int $userid, string $source, ?int $sourceid = null): \stdClass {
        $pool = pools::get($poolid);
        self::check_person($pool, $userid, $source);

        $userlock = pools::get_lock("user_{$userid}_{$poolid}");
        try {
            [$seat, $left] = self::book($poolid, $userid, $source, $sourceid);
            try {
                self::enrol($pool, $seat);
            } catch (\Throwable $e) {
                // Nobody pays for a seat that does not open the courses.
                self::give_back($poolid, $userid, self::FAILED);
                self::unenrol($pool, $seat);
                self::return_ticket($source, $sourceid);
                throw $e;
            }
        } finally {
            $userlock->release();
        }

        seat_claimed::from_ids((int)$seat->id, $userid, ['poolid' => $poolid, 'source' => $source])->trigger();
        notifier::seat_claimed($pool, $userid);
        if ($left === 0) {
            pool_exhausted::from_ids($poolid)->trigger();
            notifier::pool_exhausted($pool);
        }
        return $seat;
    }

    /**
     * Checks the person before anything is counted.
     *
     * @param \stdClass $pool the pool
     * @param int $userid the person
     * @param string $source way of the claim
     */
    private static function check_person(\stdClass $pool, int $userid, string $source): void {
        $user = \core_user::get_user($userid, '*', MUST_EXIST);
        if (isguestuser($user)) {
            throw new refusal('guest');
        }
        \core_user::require_active_user($user, true);
        $courses = pools::courses((int)$pool->id);
        if (!$courses) {
            throw new refusal('nocourses');
        }
        if ($source === 'manual') {
            return;
        }
        foreach ($courses as $course) {
            if (!has_capability('enrol/seatvoucher:claim', \context_course::instance($course->courseid), $userid)) {
                throw new refusal('notallowed');
            }
        }
    }

    /**
     * Counts the seat. Everything that decides about it is read inside of the lock.
     *
     * @param int $poolid the pool
     * @param int $userid the person
     * @param string $source way of the claim
     * @param int|null $sourceid id of the code or invitation
     * @return array the seat and the number of free seats afterwards
     */
    private static function book(int $poolid, int $userid, string $source, ?int $sourceid): array {
        global $DB;

        $table = self::TICKETS[$source] ?? null;
        $lock = pools::lock($poolid);
        try {
            // The transaction also sends the reads to the main database if the site has replicas.
            $transaction = $DB->start_delegated_transaction();
            $pool = pools::get($poolid);
            $key = ['poolid' => $poolid, 'userid' => $userid];
            $seat = $DB->get_record('enrol_seatvoucher_seats', $key) ?: null;
            $ticket = $table ? $DB->get_record($table, ['id' => $sourceid, 'poolid' => $poolid]) : null;
            $used = $DB->count_records('enrol_seatvoucher_seats', ['poolid' => $poolid, 'status' => self::ACTIVE]);

            $refusal = pools::closed($pool, orgs::get((int)$pool->orgid));
            if (!$refusal && $seat && (int)$seat->status === self::ACTIVE) {
                $refusal = new refusal('already');
            }
            if (!$refusal && $table) {
                $refusal = self::check_ticket($ticket ?: null, $source);
            }
            if (!$refusal && $used >= $pool->total_seats) {
                $refusal = new refusal('full');
            }
            if ($refusal) {
                // Nothing was written, so there is nothing to roll back.
                $transaction->allow_commit();
                throw $refusal;
            }

            $values = $key + [
                'codeid' => $source === 'code' ? $sourceid : null,
                'inviteid' => $source === 'invite' ? $sourceid : null,
                'source' => $source,
                'status' => self::ACTIVE,
                'reason' => null,
                'cohortid' => null,
                'timeclaimed' => time(),
                'timestarted' => 0,
                'timereleased' => 0,
            ];
            if ($seat) {
                $values['id'] = $seat->id;
                $DB->update_record('enrol_seatvoucher_seats', (object)$values);
            } else {
                $values['id'] = $DB->insert_record('enrol_seatvoucher_seats', (object)$values);
            }
            if ($ticket) {
                $DB->set_field($table, 'times_used', $ticket->times_used + 1, ['id' => $ticket->id]);
            }
            $left = (int)$pool->total_seats - $used - 1;
            $DB->set_field('enrol_seatvoucher_pools', 'used_seats', $used + 1, ['id' => $poolid]);
            ledger::add($poolid, $userid, 'claimed', $source, -1, $left, $values['codeid']);
            $transaction->allow_commit();
        } finally {
            $lock->release();
        }
        return [(object)$values, $left];
    }

    /**
     * Makes a code or an invitation usable again after a failed enrolment.
     *
     * @param string $source way of the claim
     * @param int|null $sourceid id of the code or invitation
     */
    private static function return_ticket(string $source, ?int $sourceid): void {
        global $DB;
        if ($table = self::TICKETS[$source] ?? null) {
            $DB->execute("UPDATE {{$table}} SET times_used = times_used - 1 WHERE id = ? AND times_used > 0", [$sourceid]);
        }
    }

    /**
     * Checks a code or an invitation.
     *
     * @param \stdClass|null $ticket the row
     * @param string $source code or invite
     * @return refusal|null
     */
    public static function check_ticket(?\stdClass $ticket, string $source): ?refusal {
        if (!$ticket || (int)$ticket->status !== codes::ACTIVE) {
            return new refusal('invalid' . $source);
        }
        if ($ticket->expires_at && $ticket->expires_at <= time()) {
            return new refusal('expired' . $source);
        }
        if ($ticket->max_uses && $ticket->times_used >= $ticket->max_uses) {
            return new refusal('used' . $source);
        }
        return null;
    }

    /**
     * Takes a seat back and ends the enrolments.
     *
     * @param int $poolid the pool
     * @param int $userid the person
     * @param string $reason one of the constants of this class
     * @param callable|null $check asked again inside of the lock; the seat stays if it returns false
     * @return bool false if there was nothing to release
     */
    public static function release(int $poolid, int $userid, string $reason, ?callable $check = null): bool {
        $userlock = pools::get_lock("user_{$userid}_{$poolid}");
        try {
            if ($check && !$check()) {
                return false;
            }
            $seat = self::give_back($poolid, $userid, $reason);
            if (!$seat) {
                return false;
            }
            $pool = pools::get($poolid);
            self::unenrol($pool, $seat);
        } finally {
            $userlock->release();
        }
        seat_reclaimed::from_ids((int)$seat->id, $userid, ['poolid' => $poolid, 'reason' => $reason])->trigger();
        if ($reason !== self::USERDELETED) {
            notifier::seat_released($pool, $userid, $reason);
        }
        return true;
    }

    /**
     * Books a seat back into the pool.
     *
     * @param int $poolid the pool
     * @param int $userid the person
     * @param string $reason one of the constants of this class
     * @return \stdClass|null the seat, null if it was not in use
     */
    private static function give_back(int $poolid, int $userid, string $reason): ?\stdClass {
        global $DB;

        $lock = pools::lock($poolid);
        try {
            $transaction = $DB->start_delegated_transaction();
            $pool = pools::get($poolid);
            $seat = $DB->get_record('enrol_seatvoucher_seats', [
                'poolid' => $poolid, 'userid' => $userid, 'status' => self::ACTIVE,
            ]) ?: null;
            if ($seat) {
                $DB->update_record('enrol_seatvoucher_seats', (object)[
                    'id' => $seat->id, 'status' => self::RELEASED, 'reason' => $reason, 'timereleased' => time(),
                ]);
                $used = $DB->count_records('enrol_seatvoucher_seats', ['poolid' => $poolid, 'status' => self::ACTIVE]);
                $DB->set_field('enrol_seatvoucher_pools', 'used_seats', $used, ['id' => $poolid]);
                $codeid = $seat->codeid === null ? null : (int)$seat->codeid;
                ledger::add($poolid, $userid, $reason, null, 1, (int)$pool->total_seats - $used, $codeid);
            }
            $transaction->allow_commit();
        } finally {
            $lock->release();
        }
        return $seat;
    }

    /**
     * Enrols the holder of a seat in all courses, and adds them to group and cohort. It can be repeated at any time.
     *
     * @param \stdClass $pool the pool
     * @param \stdClass $seat the seat
     */
    private static function enrol(\stdClass $pool, \stdClass $seat): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/group/lib.php');
        require_once($CFG->dirroot . '/cohort/lib.php');

        $plugin = enrol_get_plugin('seatvoucher');
        $roles = get_all_roles();
        foreach (pools::courses((int)$pool->id) as $course) {
            $instance = $DB->get_record('enrol', ['id' => $course->enrolid], '*', MUST_EXIST);
            $roleid = isset($roles[$course->roleid]) ? (int)$course->roleid : null;
            $plugin->enrol_user(
                $instance,
                $seat->userid,
                $roleid,
                // One second earlier: lists of courses leave out what begins in the current second.
                (int)$seat->timeclaimed - 1,
                (int)$pool->valid_until,
                ENROL_USER_ACTIVE
            );
            if ($course->groupid) {
                groups_add_member($course->groupid, $seat->userid, 'enrol_seatvoucher', $instance->id);
            }
        }
        if ($seat->cohortid && (int)$seat->cohortid !== (int)$pool->cohortid) {
            self::leave_cohort($seat);
        }
        $cohort = ['cohortid' => (int)$pool->cohortid, 'userid' => $seat->userid];
        if ($pool->cohortid && !$DB->record_exists('cohort_members', $cohort)) {
            cohort_add_member($cohort['cohortid'], $cohort['userid']);
            $DB->set_field('enrol_seatvoucher_seats', 'cohortid', $cohort['cohortid'], ['id' => $seat->id]);
        }
    }

    /**
     * Ends what a seat has opened.
     *
     * @param \stdClass $pool the pool
     * @param \stdClass $seat the seat
     */
    private static function unenrol(\stdClass $pool, \stdClass $seat): void {
        global $DB;

        $plugin = enrol_get_plugin('seatvoucher');
        foreach (pools::courses((int)$pool->id, true) as $course) {
            if ($instance = $DB->get_record('enrol', ['id' => $course->enrolid])) {
                $plugin->unenrol_user($instance, $seat->userid);
            }
        }
        // Read again, because the cohort was noted after the seat had been booked.
        self::leave_cohort($DB->get_record('enrol_seatvoucher_seats', ['id' => $seat->id], '*', MUST_EXIST));
    }

    /**
     * Takes a person out of the cohort, if this seat has put them there and no other seat needs it.
     *
     * @param \stdClass $seat the seat; its cohortid is empty if the person was a member before
     */
    private static function leave_cohort(\stdClass $seat): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/cohort/lib.php');

        if (!$seat->cohortid) {
            return;
        }
        $other = $DB->get_records_sql(
            'SELECT s.id
               FROM {enrol_seatvoucher_seats} s
               JOIN {enrol_seatvoucher_pools} p ON p.id = s.poolid
              WHERE s.userid = ? AND s.status = ? AND p.cohortid = ? AND s.id <> ?
           ORDER BY s.id',
            [$seat->userid, self::ACTIVE, $seat->cohortid, $seat->id],
            0,
            1
        );
        if ($other) {
            // That seat found the person in the cohort already. It answers for the membership from now on.
            $DB->set_field('enrol_seatvoucher_seats', 'cohortid', $seat->cohortid, ['id' => reset($other)->id]);
        } else if ($DB->record_exists('cohort', ['id' => $seat->cohortid])) {
            // Somebody may have deleted the cohort in the meantime, and with it all memberships.
            cohort_remove_member($seat->cohortid, $seat->userid);
        }
        $DB->set_field('enrol_seatvoucher_seats', 'cohortid', null, ['id' => $seat->id]);
    }

    /**
     * Brings the enrolments of one seat in line with the pool.
     *
     * @param int $poolid the pool
     * @param int $userid the person
     */
    public static function refresh(int $poolid, int $userid): void {
        global $DB;

        $lock = pools::get_lock("user_{$userid}_{$poolid}");
        try {
            $seat = $DB->get_record('enrol_seatvoucher_seats', [
                'poolid' => $poolid, 'userid' => $userid, 'status' => self::ACTIVE,
            ]);
            if ($seat && \core_user::get_user($userid, 'id, deleted')) {
                self::enrol(pools::get($poolid), $seat);
            }
        } finally {
            $lock->release();
        }
    }

    /**
     * Pools in which a person holds a seat.
     *
     * @param int $userid the person
     * @return int[]
     */
    public static function active_pools(int $userid): array {
        global $DB;
        return array_map('intval', $DB->get_fieldset_select(
            'enrol_seatvoucher_seats',
            'poolid',
            'userid = ? AND status = ?',
            [$userid, self::ACTIVE]
        ));
    }
}
