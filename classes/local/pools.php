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
 * Seat pools and their courses.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

use enrol_seatvoucher\event\pool_created;
use enrol_seatvoucher\event\pool_deleted;
use enrol_seatvoucher\event\pool_updated;
use enrol_seatvoucher\task\send_invites_task;
use enrol_seatvoucher\task\sync_pool_task;

/**
 * Reads and writes seat pools.
 *
 * Changes that touch the enrolments of many people (a new course, another end date) only write the pool here.
 * {@see sync_pool_task} then brings the enrolments in line, so that no page has to wait for it.
 */
class pools {
    /** @var int seats can be taken */
    public const ACTIVE = 1;
    /** @var int closed for good; kept because of its ledger */
    public const ARCHIVED = 0;
    /** @var int highest number of seats, to catch slips of the finger */
    public const MAX_SEATS = 1000000;

    /**
     * Returns a pool.
     *
     * @param int $id the pool
     * @return \stdClass
     */
    public static function get(int $id): \stdClass {
        global $DB;
        return $DB->get_record('enrol_seatvoucher_pools', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Returns a pool if there is one.
     *
     * @param int $id the pool
     * @return \stdClass|null
     */
    public static function find(int $id): ?\stdClass {
        global $DB;
        return $DB->get_record('enrol_seatvoucher_pools', ['id' => $id]) ?: null;
    }

    /**
     * Name for templates and plain text. It is not escaped.
     *
     * @param \stdClass $pool the pool
     * @return string
     */
    public static function name(\stdClass $pool): string {
        return names::plain($pool->name);
    }

    /**
     * Checks the values of a pool.
     *
     * @param array $data values as in the table
     * @param \stdClass|null $old the pool that is changed
     * @return string[] field name => message
     */
    public static function validate(array $data, ?\stdClass $old = null): array {
        $errors = [];
        if (trim(names::plain($data['name'] ?? '')) === '') {
            $errors['name'] = get_string('required');
        }
        $seats = (int)($data['total_seats'] ?? 0);
        if ($seats < 1 || $seats > self::MAX_SEATS) {
            $errors['total_seats'] = get_string('error_seats', 'enrol_seatvoucher', self::MAX_SEATS);
        } else if ($old && $seats < $old->used_seats) {
            $errors['total_seats'] = get_string('error_seatsused', 'enrol_seatvoucher', (int)$old->used_seats);
        }
        $days = (int)($data['reclaim_inactive_days'] ?? 0);
        if ($days < 0 || $days > 3650) {
            $errors['reclaim_inactive_days'] = get_string('error_days', 'enrol_seatvoucher');
        }
        if (!empty($data['valid_from']) && !empty($data['valid_until']) && $data['valid_until'] <= $data['valid_from']) {
            $errors['valid_until'] = get_string('error_enddate', 'enrol_seatvoucher');
        }
        return $errors;
    }

    /**
     * Creates or changes a pool.
     *
     * @param \stdClass $data values as in the table; with an id the pool is changed
     * @return int the pool
     */
    public static function save(\stdClass $data): int {
        global $DB;

        $id = (int)($data->id ?? 0);
        $fields = ['name', 'total_seats', 'reclaim_inactive_days', 'cohortid', 'valid_from', 'valid_until', 'autoclaim'];
        if (!$id) {
            orgs::get((int)$data->orgid);
            $fields[] = 'orgid';
        }
        $values = array_intersect_key((array)$data, array_flip($fields));
        if (array_key_exists('cohortid', $values)) {
            $values['cohortid'] = $values['cohortid'] ?: null;
        }

        // The number of seats is compared with the seats in use, so nobody may claim one in between.
        $lock = $id ? self::lock($id) : null;
        try {
            $old = $id ? self::get($id) : null;
            $new = array_merge(
                $old ? (array)$old : ['reclaim_inactive_days' => 0, 'valid_from' => 0, 'valid_until' => 0, 'autoclaim' => 0,
                    'used_seats' => 0, 'status' => self::ACTIVE, 'noticesent' => 0, 'timecreated' => time()],
                $values
            );
            if ($errors = self::validate($new, $old)) {
                throw new \moodle_exception('error_invalid', 'enrol_seatvoucher', '', reset($errors));
            }
            $new['name'] = \core_text::substr(trim($new['name']), 0, 255);
            $new['timemodified'] = time();
            $moved = $old && (int)$old->valid_until !== (int)$new['valid_until'];
            if ($moved) {
                $new['noticesent'] = 0;
            }
            $transaction = $DB->start_delegated_transaction();
            if ($old) {
                $DB->update_record('enrol_seatvoucher_pools', (object)$new);
            } else {
                $id = (int)$DB->insert_record('enrol_seatvoucher_pools', (object)$new);
            }
            $delta = (int)$new['total_seats'] - (int)($old->total_seats ?? 0);
            if ($delta) {
                $balance = (int)$new['total_seats'] - (int)$new['used_seats'];
                ledger::add($id, 0, $old ? 'adjusted' : 'opened', null, $delta, $balance);
            }
            $transaction->allow_commit();
        } finally {
            $lock?->release();
        }

        if ($old) {
            if ($old->name !== $new['name']) {
                $DB->set_field_select(
                    'enrol',
                    'name',
                    $new['name'],
                    'id IN (SELECT enrolid FROM {enrol_seatvoucher_pool_courses} WHERE poolid = ?)',
                    [$id]
                );
            }
            if ($moved || (int)$old->cohortid !== (int)$new['cohortid']) {
                sync_pool_task::queue($id);
            }
            pool_updated::from_ids($id)->trigger();
        } else {
            pool_created::from_ids($id)->trigger();
        }
        return $id;
    }

    /**
     * Closes a pool for good, or opens it again. Enrolments stay as they are.
     *
     * @param int $id the pool
     * @param bool $archived true to close it
     */
    public static function set_archived(int $id, bool $archived): void {
        global $DB;
        $DB->update_record('enrol_seatvoucher_pools', (object)[
            'id' => $id,
            'status' => $archived ? self::ARCHIVED : self::ACTIVE,
            'timemodified' => time(),
        ]);
        if (!$archived && $DB->record_exists('enrol_seatvoucher_invites', ['poolid' => $id, 'status' => invites::WAITING])) {
            // Their task has found the pool closed and will not run again by itself.
            send_invites_task::queue($id);
        }
        pool_updated::from_ids($id)->trigger();
    }

    /**
     * Whether a pool can be deleted. Once somebody had a seat, the ledger has to stay and the pool can only be archived.
     *
     * @param int $id the pool
     * @return bool
     */
    public static function can_delete(int $id): bool {
        global $DB;
        return !$DB->record_exists('enrol_seatvoucher_seats', ['poolid' => $id])
            && !$DB->record_exists_select('enrol_seatvoucher_ledger', 'poolid = ? AND action NOT IN (?, ?)', [
                $id, 'opened', 'adjusted',
            ]);
    }

    /**
     * Deletes a pool nobody has ever used.
     *
     * @param int $id the pool
     */
    public static function delete(int $id): void {
        global $DB;

        $lock = self::lock($id);
        try {
            if (!self::can_delete($id)) {
                throw new \moodle_exception('error_poolused', 'enrol_seatvoucher');
            }
            foreach ($DB->get_records('enrol_seatvoucher_pool_courses', ['poolid' => $id]) as $row) {
                self::delete_course_row($row);
            }
            foreach (['codes', 'batches', 'invites', 'ledger'] as $table) {
                $DB->delete_records('enrol_seatvoucher_' . $table, ['poolid' => $id]);
            }
            $DB->delete_records('enrol_seatvoucher_pools', ['id' => $id]);
        } finally {
            $lock->release();
        }
        pool_deleted::from_ids($id)->trigger();
    }

    /**
     * Puts a course into a pool. People who already hold a seat are enrolled in the background.
     *
     * @param int $poolid the pool
     * @param int $courseid the course
     * @param int $roleid the role in the course
     * @param string $groupname group for the learners, created if there is none with that name; empty for no group
     * @return int id of the row
     */
    public static function add_course(int $poolid, int $courseid, int $roleid, string $groupname = ''): int {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/group/lib.php');

        $pool = self::get($poolid);
        $course = get_course($courseid);
        if ((int)$course->id === (int)SITEID) {
            throw new \moodle_exception('invalidcourseid');
        }
        $lock = self::lock($poolid);
        try {
            $row = $DB->get_record('enrol_seatvoucher_pool_courses', ['poolid' => $poolid, 'courseid' => $courseid]);
            if ($row && (int)$row->status === 0) {
                // It was removed a moment ago, and the task has not taken it away yet. Role and group stay as they were.
                $DB->set_field('enrol_seatvoucher_pool_courses', 'status', 1, ['id' => $row->id]);
                sync_pool_task::queue($poolid);
                pool_updated::from_ids($poolid)->trigger();
                return (int)$row->id;
            }
            if ($row) {
                throw new \moodle_exception('error_coursetwice', 'enrol_seatvoucher', '', format_string($course->fullname));
            }
            $groupid = null;
            $groupname = \core_text::substr(trim($groupname), 0, 254);
            if ($groupname !== '') {
                $groupid = groups_get_group_by_name($courseid, $groupname)
                    ?: groups_create_group((object)['courseid' => $courseid, 'name' => $groupname]);
            }
            $enrolid = enrol_get_plugin('seatvoucher')->add_instance($course, [
                'name' => $pool->name,
                'status' => ENROL_INSTANCE_ENABLED,
                'customint1' => $poolid,
                'roleid' => $roleid,
            ]);
            $id = (int)$DB->insert_record('enrol_seatvoucher_pool_courses', (object)[
                'poolid' => $poolid,
                'courseid' => $courseid,
                'enrolid' => $enrolid,
                'groupid' => $groupid,
                'roleid' => $roleid,
                'status' => 1,
            ]);
        } finally {
            $lock->release();
        }
        if ($pool->used_seats > 0) {
            sync_pool_task::queue($poolid);
        }
        pool_updated::from_ids($poolid)->trigger();
        return $id;
    }

    /**
     * Takes a course out of a pool. Without learners it is gone at once, else in the background.
     *
     * @param int $id the row
     */
    public static function remove_course(int $id): void {
        global $DB;

        $row = $DB->get_record('enrol_seatvoucher_pool_courses', ['id' => $id], '*', MUST_EXIST);
        if ($DB->record_exists('user_enrolments', ['enrolid' => $row->enrolid])) {
            $DB->set_field('enrol_seatvoucher_pool_courses', 'status', 0, ['id' => $id]);
            sync_pool_task::queue((int)$row->poolid);
        } else {
            self::delete_course_row($row);
        }
        pool_updated::from_ids((int)$row->poolid)->trigger();
    }

    /**
     * Deletes the enrolment instance of a course and the row.
     *
     * @param \stdClass $row row of the table pool_courses
     */
    private static function delete_course_row(\stdClass $row): void {
        global $DB;

        $instance = $DB->get_record('enrol', ['id' => $row->enrolid, 'enrol' => 'seatvoucher']);
        if ($instance) {
            enrol_get_plugin('seatvoucher')->delete_instance($instance);
        }
        $DB->delete_records('enrol_seatvoucher_pool_courses', ['id' => $row->id]);
    }

    /**
     * Brings the enrolments of all seats in line with the pool. Only for background tasks.
     *
     * @param int $id the pool
     */
    public static function sync(int $id): void {
        global $DB;

        $pool = self::find($id);
        if (!$pool) {
            return;
        }
        foreach ($DB->get_records('enrol_seatvoucher_pool_courses', ['poolid' => $id, 'status' => 0]) as $row) {
            self::delete_course_row($row);
        }
        $last = 0;
        do {
            $rows = $DB->get_records_select(
                'enrol_seatvoucher_seats',
                'poolid = ? AND status = ? AND id > ?',
                [$id, seats::ACTIVE, $last],
                'id',
                'id, userid',
                0,
                500
            );
            foreach ($rows as $row) {
                $last = (int)$row->id;
                seats::refresh($id, (int)$row->userid);
            }
        } while ($rows);
    }

    /**
     * Courses of a pool with their enrolment instances.
     *
     * @param int $id the pool
     * @param bool $all also courses that are being removed
     * @return \stdClass[]
     */
    public static function courses(int $id, bool $all = false): array {
        global $DB;
        return $DB->get_records_sql(
            'SELECT pc.*, c.fullname, c.shortname, c.visible, c.startdate, g.name AS groupname
               FROM {enrol_seatvoucher_pool_courses} pc
               JOIN {course} c ON c.id = pc.courseid
          LEFT JOIN {groups} g ON g.id = pc.groupid
              WHERE pc.poolid = :poolid ' . ($all ? '' : 'AND pc.status = 1') . '
           ORDER BY c.fullname, pc.id',
            ['poolid' => $id]
        );
    }

    /**
     * Why no seat can be taken at the moment, apart from a full pool.
     *
     * @param \stdClass $pool the pool
     * @param \stdClass $org its organisation
     * @return refusal|null null when the pool is open
     */
    public static function closed(\stdClass $pool, \stdClass $org): ?refusal {
        $now = time();
        if (!enrol_is_enabled('seatvoucher')) {
            return new refusal('disabled');
        }
        if ((int)$pool->status !== self::ACTIVE || ($pool->valid_until && $pool->valid_until <= $now)) {
            return new refusal('ended');
        }
        if ($pool->valid_from > $now) {
            return new refusal('notyet', userdate($pool->valid_from, get_string('strftimedate', 'langconfig')));
        }
        return orgs::closed($org);
    }

    /**
     * Lock around every change of the seats of a pool. Hold it only for the counting, never while people are enrolled.
     *
     * @param int $id the pool
     * @return \core\lock\lock
     */
    public static function lock(int $id): \core\lock\lock {
        return self::get_lock('pool_' . $id);
    }

    /**
     * Takes a lock or tells the person to try again.
     *
     * @param string $name name of the lock
     * @return \core\lock\lock
     */
    public static function get_lock(string $name): \core\lock\lock {
        $lock = \core\lock\lock_config::get_lock_factory('enrol_seatvoucher')->get_lock($name, 30);
        if (!$lock) {
            throw new refusal('busy');
        }
        return $lock;
    }
}
