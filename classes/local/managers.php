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
 * Training managers of a client.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

use enrol_seatvoucher\event\manager_added;
use enrol_seatvoucher\event\manager_removed;

/**
 * People who may use the client portal for an organisation.
 */
class managers {
    /**
     * Makes a person training manager, or changes what they may do.
     *
     * @param int $orgid the organisation
     * @param int $userid the person
     * @param bool $issue may create codes and invitations
     * @param bool $revoke may take seats back
     * @return int id of the row
     */
    public static function save(int $orgid, int $userid, bool $issue, bool $revoke): int {
        global $DB;

        orgs::get($orgid);
        $user = \core_user::get_user($userid, '*', MUST_EXIST);
        \core_user::require_active_user($user, true);
        $row = $DB->get_record('enrol_seatvoucher_managers', ['orgid' => $orgid, 'userid' => $userid]);
        if ($row) {
            $row->can_issue_codes = (int)$issue;
            $row->can_revoke_seats = (int)$revoke;
            $DB->update_record('enrol_seatvoucher_managers', $row);
            return (int)$row->id;
        }
        $id = (int)$DB->insert_record('enrol_seatvoucher_managers', (object)[
            'orgid' => $orgid,
            'userid' => $userid,
            'can_issue_codes' => (int)$issue,
            'can_revoke_seats' => (int)$revoke,
            'timecreated' => time(),
        ]);
        self::reset_cache($userid);
        manager_added::from_ids($id, $userid, ['orgid' => $orgid])->trigger();
        return $id;
    }

    /**
     * Removes a training manager.
     *
     * @param int $id the row
     */
    public static function remove(int $id): void {
        global $DB;

        $row = $DB->get_record('enrol_seatvoucher_managers', ['id' => $id], '*', MUST_EXIST);
        $DB->delete_records('enrol_seatvoucher_managers', ['id' => $id]);
        self::reset_cache((int)$row->userid);
        manager_removed::from_ids($id, (int)$row->userid, ['orgid' => (int)$row->orgid])->trigger();
    }

    /**
     * Rights of a person in an organisation.
     *
     * @param int $orgid the organisation
     * @param int $userid the person
     * @return \stdClass|null
     */
    public static function find(int $orgid, int $userid): ?\stdClass {
        global $DB;
        return $DB->get_record('enrol_seatvoucher_managers', ['orgid' => $orgid, 'userid' => $userid]) ?: null;
    }

    /**
     * Organisations of a training manager.
     *
     * @param int $userid the person
     * @return \stdClass[]
     */
    public static function organisations(int $userid): array {
        global $DB;
        return $DB->get_records_sql(
            'SELECT o.*
               FROM {enrol_seatvoucher_orgs} o
               JOIN {enrol_seatvoucher_managers} m ON m.orgid = o.id
              WHERE m.userid = ?
           ORDER BY o.name, o.id',
            [$userid]
        );
    }

    /**
     * Whether a person is training manager of any organisation. Asked on every page for the menu, so it is cached.
     *
     * @param int $userid the person
     * @return bool
     */
    public static function is_any(int $userid): bool {
        global $DB;

        $cache = \cache::make('enrol_seatvoucher', 'managers');
        $known = $cache->get($userid);
        if ($known === false) {
            $known = $DB->record_exists('enrol_seatvoucher_managers', ['userid' => $userid]) ? 1 : 0;
            $cache->set($userid, $known);
        }
        return (bool)$known;
    }

    /**
     * Forgets the cached answer.
     *
     * @param int $userid the person
     */
    public static function reset_cache(int $userid): void {
        \cache::make('enrol_seatvoucher', 'managers')->delete($userid);
    }
}
