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
 * Privacy provider.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\privacy;

use context_course;
use context_system;
use core_group\privacy\provider as group_provider;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use enrol_seatvoucher\local\managers;
use enrol_seatvoucher\local\seats;

/**
 * Describes, exports and deletes personal data.
 *
 * Seats, codes and the ledger belong to the system context, because a pool is not tied to a course. The memberships of
 * groups are in the courses and are handled by Moodle.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string[] tables that note who created something */
    private const CREATORS = ['enrol_seatvoucher_batches', 'enrol_seatvoucher_codes', 'enrol_seatvoucher_invites'];

    /**
     * Describes the data.
     *
     * @param collection $collection the list
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $tables = [
            'seats' => ['poolid', 'userid', 'codeid', 'inviteid', 'source', 'status', 'reason', 'timeclaimed', 'timestarted',
                'timereleased'],
            'ledger' => ['poolid', 'userid', 'codeid', 'action', 'reason', 'actorid', 'timecreated'],
            'invites' => ['poolid', 'email', 'expires_at', 'times_used', 'createdby', 'timecreated', 'timesent'],
            'codes' => ['code', 'createdby', 'timecreated'],
            'batches' => ['name', 'createdby', 'timecreated'],
            'managers' => ['orgid', 'userid', 'can_issue_codes', 'can_revoke_seats', 'timecreated'],
        ];
        foreach ($tables as $table => $fields) {
            $texts = [];
            foreach ($fields as $field) {
                $texts[$field] = 'privacy:metadata:' . $field;
            }
            $collection->add_database_table('enrol_seatvoucher_' . $table, $texts, 'privacy:metadata:' . $table);
        }
        $collection->add_external_location_link('client', [
            'fullname' => 'privacy:metadata:client:fullname',
            'email' => 'privacy:metadata:client:email',
            'progress' => 'privacy:metadata:client:progress',
        ], 'privacy:metadata:client');
        $collection->add_subsystem_link('core_group', [], 'privacy:metadata:core_group');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:core_message');
        return $collection;
    }

    /**
     * Selects the people in all tables.
     *
     * @return string[] queries with the column userid
     */
    private static function user_queries(): array {
        $queries = [
            'SELECT userid FROM {enrol_seatvoucher_seats}',
            'SELECT userid FROM {enrol_seatvoucher_ledger}',
            'SELECT actorid AS userid FROM {enrol_seatvoucher_ledger}',
            'SELECT userid FROM {enrol_seatvoucher_managers}',
            'SELECT u.id AS userid FROM {user} u JOIN {enrol_seatvoucher_invites} i ON i.email = LOWER(u.email)',
        ];
        foreach (self::CREATORS as $table) {
            $queries[] = "SELECT createdby AS userid FROM {{$table}}";
        }
        return $queries;
    }

    /**
     * Contexts with data of a person.
     *
     * @param int $userid the person
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = group_provider::get_contexts_for_group_member($userid, 'enrol_seatvoucher');
        foreach (self::user_queries() as $query) {
            $list->add_from_sql(
                "SELECT c.id FROM {context} c WHERE c.contextlevel = :level
                        AND EXISTS (SELECT 1 FROM ($query) x WHERE x.userid = :userid)",
                ['level' => CONTEXT_SYSTEM, 'userid' => $userid]
            );
        }
        return $list;
    }

    /**
     * People with data in a context.
     *
     * @param userlist $userlist the list
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof context_course) {
            group_provider::get_group_members_in_context($userlist, 'enrol_seatvoucher');
        }
        if ($context instanceof context_system) {
            foreach (self::user_queries() as $query) {
                $userlist->add_from_sql('userid', "SELECT x.userid FROM ($query) x WHERE x.userid > 0", []);
            }
        }
    }

    /**
     * Exports the data of a person.
     *
     * @param approved_contextlist $contextlist the contexts
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $userid = (int)$contextlist->get_user()->id;
        $root = get_string('pluginname', 'enrol_seatvoucher');
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof context_course) {
                group_provider::export_groups($context, 'enrol_seatvoucher', [$root]);
            }
            if (!$context instanceof context_system) {
                continue;
            }
            $pool = 'JOIN {enrol_seatvoucher_pools} p ON p.id = t.poolid JOIN {enrol_seatvoucher_orgs} o ON o.id = p.orgid';
            $queries = [
                'seats' => ["SELECT t.id, p.name AS pool, o.name AS organisation, t.source, t.status, t.reason, t.timeclaimed,
                    t.timestarted, t.timereleased FROM {enrol_seatvoucher_seats} t $pool WHERE t.userid = ?", [$userid]],
                'ledger' => ["SELECT t.id, p.name AS pool, t.action, t.reason, t.timecreated
                    FROM {enrol_seatvoucher_ledger} t $pool WHERE t.userid = ? OR t.actorid = ?", [$userid, $userid]],
                'invites' => ["SELECT t.id, p.name AS pool, t.email, t.timecreated, t.timesent, t.expires_at
                    FROM {enrol_seatvoucher_invites} t $pool WHERE t.email = ?",
                    [\core_text::strtolower($contextlist->get_user()->email)]],
                'batches' => ["SELECT t.id, p.name AS pool, t.name, t.quantity, t.timecreated
                    FROM {enrol_seatvoucher_batches} t $pool WHERE t.createdby = ?", [$userid]],
                'managers' => ['SELECT t.id, o.name AS organisation, t.can_issue_codes, t.can_revoke_seats, t.timecreated
                    FROM {enrol_seatvoucher_managers} t JOIN {enrol_seatvoucher_orgs} o ON o.id = t.orgid
                    WHERE t.userid = ?', [$userid]],
            ];
            foreach ($queries as $name => [$sql, $params]) {
                $rows = array_map([self::class, 'readable'], array_values($DB->get_records_sql("$sql ORDER BY t.id", $params)));
                if ($rows) {
                    $title = get_string('privacy:path:' . $name, 'enrol_seatvoucher');
                    writer::with_context($context)->export_data([$root, $title], (object)['rows' => $rows]);
                }
            }
        }
    }

    /**
     * Turns the times of a row into dates and drops the id.
     *
     * @param \stdClass $row the row
     * @return \stdClass
     */
    private static function readable(\stdClass $row): \stdClass {
        unset($row->id);
        foreach ((array)$row as $name => $value) {
            if (str_starts_with($name, 'time') || $name === 'expires_at') {
                $row->$name = $value ? transform::datetime($value) : null;
            }
        }
        return $row;
    }

    /**
     * Deletes the data of everybody in a context.
     *
     * @param \context $context the context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;

        if ($context instanceof context_course) {
            group_provider::delete_groups_for_all_users($context, 'enrol_seatvoucher');
        }
        if ($context instanceof context_system) {
            $users = $DB->get_fieldset_sql('SELECT DISTINCT x.userid FROM (' . implode(' UNION ', self::user_queries()) . ') x');
            foreach ($users as $userid) {
                self::delete_person((int)$userid);
            }
            $DB->delete_records_select('enrol_seatvoucher_invites', 'email IS NOT NULL');
        }
    }

    /**
     * Deletes the data of one person.
     *
     * @param approved_contextlist $contextlist the contexts
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        if (!$contextlist->count()) {
            return;
        }
        group_provider::delete_groups_for_user($contextlist, 'enrol_seatvoucher');
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof context_system) {
                self::delete_person((int)$contextlist->get_user()->id);
            }
        }
    }

    /**
     * Deletes the data of several people in a context.
     *
     * @param approved_userlist $userlist the people
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        if ($userlist->get_context() instanceof context_course) {
            group_provider::delete_groups_for_users($userlist, 'enrol_seatvoucher');
        }
        if ($userlist->get_context() instanceof context_system) {
            foreach ($userlist->get_userids() as $userid) {
                self::delete_person((int)$userid);
            }
        }
    }

    /**
     * Removes a person from all tables.
     *
     * A seat in use goes back to the pool. The rows of the ledger stay, because the client has paid for these seats, but
     * they no longer say whose they were.
     *
     * @param int $userid the person
     */
    private static function delete_person(int $userid): void {
        global $DB;

        if ($userid < 1) {
            return;
        }
        foreach (seats::active_pools($userid) as $poolid) {
            seats::release($poolid, $userid, seats::USERDELETED);
        }
        $DB->delete_records('enrol_seatvoucher_seats', ['userid' => $userid]);
        $DB->delete_records('enrol_seatvoucher_managers', ['userid' => $userid]);
        managers::reset_cache($userid);
        $DB->set_field('enrol_seatvoucher_ledger', 'userid', 0, ['userid' => $userid]);
        $DB->set_field('enrol_seatvoucher_ledger', 'actorid', 0, ['actorid' => $userid]);
        foreach (self::CREATORS as $table) {
            $DB->set_field($table, 'createdby', 0, ['createdby' => $userid]);
        }
        $email = $DB->get_field('user', 'email', ['id' => $userid]);
        if ($email) {
            $DB->delete_records('enrol_seatvoucher_invites', ['email' => \core_text::strtolower($email)]);
        }
    }
}
