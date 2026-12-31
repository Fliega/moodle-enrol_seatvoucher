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
 * Who may do what with a pool.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

/**
 * Rights of the current person in one pool.
 *
 * There are two ways to a pool. Staff of the site need a capability: in the system for all pools, or in a category or
 * course for pools whose courses all lie there. Training managers of a client need a row in the managers table, and see
 * only the pools of that client. Pages ask for one of the two on purpose, so that somebody who is both never gets more
 * in the portal than the client.
 */
class access {
    /**
     * Constructor.
     *
     * @param bool $staff whether the person is staff of the site
     * @param bool $issue whether codes and invitations can be created
     * @param bool $release whether seats can be taken back
     */
    private function __construct(
        /** @var bool staff of the site */
        public readonly bool $staff,
        /** @var bool can create and revoke codes and invitations */
        public readonly bool $issue,
        /** @var bool can take seats back */
        public readonly bool $release
    ) {
    }

    /**
     * Whether the person manages client organisations.
     *
     * @return bool
     */
    public static function can_manage_orgs(): bool {
        return has_capability('enrol/seatvoucher:manageorgs', \context_system::instance());
    }

    /**
     * Whether the person manages the pools of the whole site.
     *
     * @return bool
     */
    public static function can_manage_all_pools(): bool {
        return has_capability('enrol/seatvoucher:managepools', \context_system::instance());
    }

    /**
     * Courses in which the person may add seats.
     *
     * @return int[]
     */
    public static function managed_courses(): array {
        $courses = get_user_capability_course('enrol/seatvoucher:managepools', null, false) ?: [];
        return array_map(fn($course) => (int)$course->id, $courses);
    }

    /**
     * Whether the administration pages have anything for this person.
     *
     * @return bool
     */
    public static function can_open_admin(): bool {
        if (self::can_manage_orgs() || self::can_manage_all_pools()) {
            return true;
        }
        return (bool)get_user_capability_course('enrol/seatvoucher:managepools', null, false, '', '', 1);
    }

    /**
     * Whether a course can be put into a pool by this person.
     *
     * @param int $courseid the course
     * @return bool
     */
    public static function can_use_course(int $courseid): bool {
        if ($courseid === (int)SITEID) {
            return false;
        }
        $context = \context_course::instance($courseid, IGNORE_MISSING);
        return $context && has_all_capabilities(['enrol/seatvoucher:managepools', 'moodle/course:enrolconfig'], $context);
    }

    /**
     * Rights as staff of the site.
     *
     * @param \stdClass $pool the pool
     * @return self|null null without access
     */
    public static function admin(\stdClass $pool): ?self {
        global $DB;

        if (!self::can_manage_all_pools()) {
            $courses = $DB->get_fieldset_select('enrol_seatvoucher_pool_courses', 'courseid', 'poolid = ?', [$pool->id]);
            // A pool without courses belongs to no category, so only people with the right for the whole site see it.
            if (!$courses) {
                return null;
            }
            foreach ($courses as $courseid) {
                $context = \context_course::instance($courseid, IGNORE_MISSING);
                if (!$context || !has_capability('enrol/seatvoucher:managepools', $context)) {
                    return null;
                }
            }
        }
        return new self(true, true, true);
    }

    /**
     * Rights as training manager of the client.
     *
     * @param int $orgid the organisation
     * @return self|null null without access
     */
    public static function client(int $orgid): ?self {
        global $USER;

        if (!isloggedin() || isguestuser()) {
            return null;
        }
        $row = managers::find($orgid, (int)$USER->id);
        if (!$row || !has_capability('enrol/seatvoucher:clientportal', \context_system::instance())) {
            return null;
        }
        return new self(false, (bool)$row->can_issue_codes, (bool)$row->can_revoke_seats);
    }

    /**
     * Finds a pool and the rights in it. Stops the page without access.
     *
     * An unknown pool and a pool of another client get the same answer, so nobody can count the pools of the site.
     *
     * @param int $poolid the pool
     * @param bool $portal true in the client portal
     * @return array the pool and the rights
     */
    public static function open(int $poolid, bool $portal): array {
        $pool = pools::find($poolid);
        if (!$pool) {
            self::refuse($portal);
        }
        return [$pool, self::require($pool, $portal)];
    }

    /**
     * Rights in a pool, by the way the page was opened. Stops the page without access.
     *
     * @param \stdClass $pool the pool
     * @param bool $portal true in the client portal
     * @return self
     */
    public static function require(\stdClass $pool, bool $portal): self {
        $access = $portal ? self::client((int)$pool->orgid) : self::admin($pool);
        // An archived pool is closed for the client, also by its old address.
        if (!$access || ($portal && (int)$pool->status !== pools::ACTIVE)) {
            self::refuse($portal);
        }
        return $access;
    }

    /**
     * Stops the page.
     *
     * @param bool $portal true in the client portal
     * @throws \required_capability_exception always
     */
    private static function refuse(bool $portal): never {
        throw new \required_capability_exception(
            \context_system::instance(),
            $portal ? 'enrol/seatvoucher:clientportal' : 'enrol/seatvoucher:managepools',
            'nopermissions',
            ''
        );
    }

    /**
     * Whether the current person can open the client portal.
     *
     * @return bool
     */
    public static function is_client_manager(): bool {
        global $USER;
        return managers::is_any((int)$USER->id)
            && has_capability('enrol/seatvoucher:clientportal', \context_system::instance());
    }
}
