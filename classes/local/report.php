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
 * Figures and lists for pages and downloads.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

/**
 * Reads what the pages and downloads show. Nothing here writes.
 *
 * All functions expect that the caller has checked the access to the pool or organisation.
 */
class report {
    /**
     * Pools with their organisation, for the staff of the site.
     *
     * @param bool $archived archived pools instead of open ones
     * @return \stdClass[]
     */
    public static function visible_pools(bool $archived): array {
        global $DB;

        $pools = $DB->get_records_sql(
            'SELECT p.*, o.name AS orgname, o.status AS orgstatus, o.contract_start, o.contract_end
               FROM {enrol_seatvoucher_pools} p
               JOIN {enrol_seatvoucher_orgs} o ON o.id = p.orgid
              WHERE p.status = ?
           ORDER BY o.name, p.name, p.id',
            [$archived ? pools::ARCHIVED : pools::ACTIVE]
        );
        if (access::can_manage_all_pools() || !$pools) {
            return $pools;
        }
        // The same rule as in the class access, for all pools at once: every course has to be in the own area.
        $managed = array_flip(access::managed_courses());
        $own = [];
        foreach ($DB->get_records('enrol_seatvoucher_pool_courses', null, 'id', 'id, poolid, courseid') as $row) {
            $own[$row->poolid] = ($own[$row->poolid] ?? true) && isset($managed[$row->courseid]);
        }
        return array_filter($pools, fn($pool) => !empty($own[$pool->id]));
    }

    /**
     * Pools of an organisation.
     *
     * @param int $orgid the organisation
     * @param bool $all also archived ones
     * @return \stdClass[]
     */
    public static function org_pools(int $orgid, bool $all = false): array {
        global $DB;
        $where = ['orgid' => $orgid] + ($all ? [] : ['status' => pools::ACTIVE]);
        return $DB->get_records('enrol_seatvoucher_pools', $where, 'status DESC, name, id');
    }

    /**
     * Number of people with a seat who have opened a course since the claim.
     *
     * @param int[] $poolids the pools
     * @return int[] pool => number
     */
    public static function started(array $poolids): array {
        global $DB;

        if (!$poolids) {
            return [];
        }
        [$in, $params] = $DB->get_in_or_equal($poolids);
        $counts = $DB->get_records_sql_menu(
            "SELECT s.poolid, COUNT(s.id)
               FROM {enrol_seatvoucher_seats} s
              WHERE s.poolid $in AND s.status = ?
                    AND (s.timestarted > 0 OR EXISTS (
                        SELECT 1
                          FROM {user_lastaccess} la
                          JOIN {enrol_seatvoucher_pool_courses} pc ON pc.courseid = la.courseid
                         WHERE pc.poolid = s.poolid AND la.userid = s.userid AND la.timeaccess >= s.timeclaimed))
           GROUP BY s.poolid",
            [...$params, seats::ACTIVE]
        );
        return array_map('intval', $counts);
    }

    /**
     * People who hold a seat.
     *
     * @param int $poolid the pool
     * @param string $search part of the name or email address
     * @param int $page number of the page, from 0
     * @param int $perpage rows on a page
     * @return array total number and rows with started, completed and all fields of the name
     */
    public static function seats(int $poolid, string $search = '', int $page = 0, int $perpage = 50): array {
        global $DB;

        $params = ['poolid' => $poolid, 'status' => seats::ACTIVE];
        $where = 's.poolid = :poolid AND s.status = :status AND u.deleted = 0';
        if ($search !== '') {
            $like = '%' . $DB->sql_like_escape($search) . '%';
            $name = $DB->sql_fullname('u.firstname', 'u.lastname');
            $where .= ' AND (' . $DB->sql_like($name, ':name', false, false)
                . ' OR ' . $DB->sql_like('u.email', ':email', false, false) . ')';
            $params += ['name' => $like, 'email' => $like];
        }
        $from = "FROM {enrol_seatvoucher_seats} s JOIN {user} u ON u.id = s.userid WHERE $where";
        $total = $DB->count_records_sql("SELECT COUNT(s.id) $from", $params);
        $names = \core_user\fields::for_name()->get_sql('u')->selects;
        $rows = $DB->get_records_sql(
            "SELECT s.*, u.email $names $from ORDER BY u.lastname, u.firstname, s.id",
            $params,
            $page * $perpage,
            $perpage
        );
        self::add_progress($poolid, $rows);
        return [$total, $rows];
    }

    /**
     * Adds the time of the start and the number of completed courses to seats.
     *
     * @param int $poolid the pool
     * @param \stdClass[] $rows rows with userid, timeclaimed and timestarted
     */
    private static function add_progress(int $poolid, array $rows): void {
        global $DB;

        if (!$rows) {
            return;
        }
        [$in, $params] = $DB->get_in_or_equal(array_unique(array_column($rows, 'userid')));
        $access = $DB->get_records_sql_menu(
            "SELECT la.userid, MAX(la.timeaccess)
               FROM {user_lastaccess} la
               JOIN {enrol_seatvoucher_pool_courses} pc ON pc.courseid = la.courseid
              WHERE la.userid $in AND pc.poolid = ?
           GROUP BY la.userid",
            [...$params, $poolid]
        );
        $completed = $DB->get_records_sql_menu(
            "SELECT cc.userid, COUNT(cc.id)
               FROM {course_completions} cc
               JOIN {enrol_seatvoucher_pool_courses} pc ON pc.courseid = cc.course
              WHERE cc.userid $in AND pc.poolid = ? AND pc.status = 1 AND cc.timecompleted > 0
           GROUP BY cc.userid",
            [...$params, $poolid]
        );
        foreach ($rows as $row) {
            $row->lastaccess = (int)($access[$row->userid] ?? 0);
            $row->started = $row->timestarted > 0 || $row->lastaccess >= $row->timeclaimed;
            $row->completed = (int)($completed[$row->userid] ?? 0);
        }
    }

    /**
     * Rows of the enrolment and completion report: one for each learner and course.
     *
     * @param \stdClass[] $pools the pools
     * @return \Generator arrays with the columns of the download
     */
    public static function learner_rows(array $pools): \Generator {
        global $DB;

        $format = get_string('strftimedatetimeshort', 'langconfig');
        $date = fn($time) => $time > 0 ? userdate($time, $format) : '';
        $names = \core_user\fields::for_name()->get_sql('u')->selects;
        foreach ($pools as $pool) {
            $courses = pools::courses((int)$pool->id);
            $last = 0;
            while (true) {
                // In portions, because the database driver would load the whole result at once.
                $rows = $DB->get_records_sql(
                    "SELECT s.id, s.userid, s.source, s.timeclaimed, s.timestarted, u.email $names
                       FROM {enrol_seatvoucher_seats} s
                       JOIN {user} u ON u.id = s.userid
                      WHERE s.poolid = ? AND s.status = ? AND u.deleted = 0 AND s.id > ?
                   ORDER BY s.id",
                    [$pool->id, seats::ACTIVE, $last],
                    0,
                    1000
                );
                if (!$rows) {
                    break;
                }
                [$in, $params] = $DB->get_in_or_equal(array_column($rows, 'userid'));
                foreach ($courses as $course) {
                    $courseparams = [$course->courseid, ...$params];
                    $access = $DB->get_records_select_menu(
                        'user_lastaccess',
                        "courseid = ? AND userid $in",
                        $courseparams,
                        '',
                        'userid, timeaccess'
                    );
                    $completions = $DB->get_records_select_menu(
                        'course_completions',
                        "course = ? AND userid $in AND timecompleted > 0",
                        $courseparams,
                        '',
                        'userid, timecompleted'
                    );
                    $name = format_string($course->fullname, true, [
                        'context' => \context_course::instance($course->courseid), 'escape' => false,
                    ]);
                    foreach ($rows as $row) {
                        $visited = (int)($access[$row->userid] ?? 0);
                        $done = (int)($completions[$row->userid] ?? 0);
                        $status = $done ? 'completed' : ($visited >= $row->timeclaimed ? 'inprogress' : 'notstarted');
                        yield [
                            pools::name($pool),
                            fullname($row),
                            $row->email,
                            $name,
                            $date($row->timeclaimed),
                            get_string('source_' . $row->source, 'enrol_seatvoucher'),
                            get_string('status_' . $status, 'enrol_seatvoucher'),
                            $date($visited),
                            $date($done),
                        ];
                    }
                }
                $last = (int)array_key_last($rows);
            }
        }
    }

    /**
     * Batches of codes with the number of codes and uses.
     *
     * @param int $poolid the pool
     * @param int $page number of the page, from 0
     * @param int $perpage rows on a page
     * @return array total number and rows with created and used
     */
    public static function batches(int $poolid, int $page, int $perpage): array {
        global $DB;

        $total = $DB->count_records('enrol_seatvoucher_batches', ['poolid' => $poolid]);
        $rows = $DB->get_records('enrol_seatvoucher_batches', ['poolid' => $poolid], 'id DESC', '*', $page * $perpage, $perpage);
        if ($rows) {
            [$in, $params] = $DB->get_in_or_equal(array_keys($rows));
            $sums = $DB->get_records_sql(
                "SELECT batchid, COUNT(id) AS created, SUM(times_used) AS used
                   FROM {enrol_seatvoucher_codes}
                  WHERE batchid $in
               GROUP BY batchid",
                $params
            );
            foreach ($rows as $row) {
                $row->created = (int)($sums[$row->id]->created ?? 0);
                $row->used = (int)($sums[$row->id]->used ?? 0);
            }
        }
        return [$total, $rows];
    }

    /**
     * Movements of a pool, the newest first.
     *
     * @param int $poolid the pool
     * @param int $page number of the page, from 0
     * @param int $perpage rows on a page
     * @return array total number and rows
     */
    public static function ledger(int $poolid, int $page, int $perpage): array {
        global $DB;
        $total = $DB->count_records('enrol_seatvoucher_ledger', ['poolid' => $poolid]);
        $rows = $DB->get_records('enrol_seatvoucher_ledger', ['poolid' => $poolid], 'id DESC', '*', $page * $perpage, $perpage);
        return [$total, $rows];
    }

    /**
     * Names of people by id.
     *
     * @param int[] $ids the people
     * @return string[] id => name, plain text
     */
    public static function names(array $ids): array {
        global $DB;

        $ids = array_filter(array_unique($ids));
        if (!$ids) {
            return [];
        }
        $names = \core_user\fields::for_name()->get_sql('', false, '', '', false)->selects;
        $users = $DB->get_records_list('user', 'id', $ids, '', "id, deleted, $names");
        return array_map(
            fn($user) => $user->deleted ? get_string('deleteduser', 'enrol_seatvoucher') : fullname($user),
            $users
        );
    }

    /**
     * Text of a movement in the ledger.
     *
     * @param \stdClass $row row of the table ledger
     * @return string
     */
    public static function action(\stdClass $row): string {
        $text = get_string('ledger_' . $row->action, 'enrol_seatvoucher');
        if ($row->action === 'claimed' && $row->reason) {
            $text .= ': ' . get_string('source_' . $row->reason, 'enrol_seatvoucher');
        }
        return $text;
    }
}
