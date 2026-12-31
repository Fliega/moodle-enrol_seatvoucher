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
 * One pool with its lists.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\output;

use enrol_seatvoucher\local\access;
use enrol_seatvoucher\local\codes;
use enrol_seatvoucher\local\dates;
use enrol_seatvoucher\local\invites;
use enrol_seatvoucher\local\orgs;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\local\report;

/**
 * Data for the template "pool". The administration and the client portal show the same page; what a person can do on it
 * comes from the access object alone.
 */
class pool_view implements \renderable, \templatable {
    /** @var int rows on a page */
    private const PERPAGE = 50;
    /** @var string[] lists of a pool */
    public const TABS = ['seats', 'codes', 'invites', 'courses', 'ledger'];

    /** @var \moodle_url address of the page without tab and page number */
    private \moodle_url $url;

    /**
     * Constructor.
     *
     * @param \stdClass $pool the pool
     * @param access $access rights of the person
     * @param string $tab the open list
     * @param int $page page of the list, from 0
     * @param string $search part of a name, only for the list of people
     * @param int $batchid batch whose codes are shown
     */
    public function __construct(
        /** @var \stdClass the pool */
        private \stdClass $pool,
        /** @var access rights of the person */
        private access $access,
        /** @var string the open list */
        private string $tab,
        /** @var int page of the list, from 0 */
        private int $page,
        /** @var string part of a name */
        private string $search = '',
        /** @var int batch whose codes are shown */
        private int $batchid = 0
    ) {
        $this->tab = in_array($tab, self::TABS, true) ? $tab : 'seats';
        $this->page = max(0, $page);
        $this->url = $access->staff
            ? new \moodle_url('/enrol/seatvoucher/pool.php', ['id' => $pool->id])
            : new \moodle_url('/enrol/seatvoucher/portal.php', ['pool' => $pool->id]);
    }

    /**
     * Address of a page that works on this pool.
     *
     * @param string $file name of the page
     * @param array $params further parameters
     * @return string
     */
    private function link(string $file, array $params = []): string {
        $params += ['pool' => $this->pool->id];
        if (!$this->access->staff) {
            $params['portal'] = 1;
        }
        return (new \moodle_url('/enrol/seatvoucher/' . $file, $params))->out(false);
    }

    /**
     * Address of an action.
     *
     * @param string $action name of the action
     * @param int $id row it works on
     * @return string
     */
    private function action(string $action, int $id): string {
        return $this->link('action.php', ['action' => $action, 'id' => $id]);
    }

    /**
     * Data for the template.
     *
     * @param \renderer_base $output the renderer
     * @return array
     */
    public function export_for_template(\renderer_base $output): array {
        $pool = $this->pool;
        $org = orgs::get((int)$pool->orgid);
        $closed = pools::closed($pool, $org);
        $courses = pools::courses((int)$pool->id, true);
        $started = report::started([(int)$pool->id]);
        $staff = $this->access->staff;

        $tabs = [];
        foreach (self::TABS as $name) {
            $tabs[] = new \tabobject(
                $name,
                new \moodle_url($this->url, ['tab' => $name]),
                get_string('tab_' . $name, 'enrol_seatvoucher')
            );
        }
        $list = $this->{'tab_' . $this->tab}($courses);
        $total = $list['listtotal'] ?? 0;
        $pageurl = new \moodle_url($this->url, array_filter([
            'tab' => $this->tab, 'search' => $this->search, 'batch' => $this->batchid,
        ]));
        return [
            'figures' => page::figures(
                (int)$pool->total_seats,
                (int)$pool->used_seats,
                (int)($started[$pool->id] ?? 0)
            ),
            'organisation' => orgs::name($org),
            'validfrom' => dates::day((int)$pool->valid_from),
            'validuntil' => dates::day((int)$pool->valid_until, get_string('noend', 'enrol_seatvoucher')),
            'reclaimdays' => (int)$pool->reclaim_inactive_days,
            'autoclaim' => (bool)$pool->autoclaim,
            'closed' => $closed ? $closed->staff_text() : '',
            'nocourses' => !$courses,
            'staff' => $staff,
            'issue' => $this->access->issue && !$closed,
            'archived' => (int)$pool->status === pools::ARCHIVED,
            'editurl' => $this->link('editpool.php', ['id' => $pool->id]),
            'coursesurl' => $this->link('addcourses.php'),
            'codesurl' => $this->link('codes.php'),
            'inviteurl' => $this->link('invite.php'),
            'exporturl' => $this->link('export.php', ['type' => 'learners']),
            'ledgerurl' => $this->link('export.php', ['type' => 'ledger']),
            'archiveurl' => $this->action('archive', (int)$pool->id),
            'unarchiveurl' => $this->action('unarchive', (int)$pool->id),
            'deleteurl' => $staff && pools::can_delete((int)$pool->id) ? $this->action('deletepool', (int)$pool->id) : '',
            'tabs' => $output->render(new \tabtree($tabs, $this->tab)),
            'list' . $this->tab => $list,
            'paging' => $output->paging_bar($total, $this->page, self::PERPAGE, $pageurl),
        ];
    }

    /**
     * People with a seat.
     *
     * @param \stdClass[] $courses courses of the pool
     * @return array
     */
    protected function tab_seats(array $courses): array {
        [$total, $rows] = report::seats((int)$this->pool->id, $this->search, $this->page, self::PERPAGE);
        $number = count(array_filter($courses, fn($course) => (int)$course->status === 1));
        $list = [];
        foreach ($rows as $row) {
            $done = $number > 0 && $row->completed >= $number;
            $status = $done ? 'completed' : ($row->started ? 'inprogress' : 'notstarted');
            $list[] = [
                'id' => $row->id,
                'name' => fullname($row),
                'email' => $row->email,
                'source' => get_string('source_' . $row->source, 'enrol_seatvoucher'),
                'claimed' => dates::day((int)$row->timeclaimed),
                'lastaccess' => dates::day($row->lastaccess, get_string('never')),
                'status' => get_string('status_' . $status, 'enrol_seatvoucher'),
                'statusname' => $status,
                'progress' => $number > 1 ? $row->completed . ' / ' . $number : '',
                'releaseurl' => $this->action('release', (int)$row->id),
            ];
        }
        return [
            'listtotal' => $total,
            'rows' => $list,
            'release' => $this->access->release,
            'search' => $this->search,
            'searchurl' => $this->url->out_omit_querystring(),
            'searchparams' => array_map(
                fn($name, $value) => ['name' => $name, 'value' => $value],
                array_keys($this->url->params()),
                $this->url->params()
            ),
            'action' => $this->action('release', 0),
            'bulkurl' => (new \moodle_url('/enrol/seatvoucher/action.php'))->out(false),
            'pool' => $this->pool->id,
            'portal' => $this->access->staff ? 0 : 1,
            'filtered' => $this->search !== '',
        ];
    }

    /**
     * Status of a code, batch or invitation.
     *
     * @param \stdClass $row row with status, expires_at and maybe the uses
     * @return array text, short name and whether it can still be revoked
     */
    private function ticket_status(\stdClass $row): array {
        $name = 'active';
        if ((int)$row->status === codes::REVOKED) {
            $name = 'revoked';
        } else if (isset($row->times_used) && $row->max_uses && $row->times_used >= $row->max_uses) {
            $name = 'used';
        } else if ($row->expires_at && $row->expires_at <= time()) {
            $name = 'expired';
        }
        return [
            'status' => get_string('status_' . $name, 'enrol_seatvoucher'),
            'statusname' => $name,
            'revocable' => $name === 'active' && $this->access->issue,
        ];
    }

    /**
     * Batches of codes, or the codes of one batch.
     *
     * @return array
     */
    protected function tab_codes(): array {
        global $DB;

        $batch = $this->batchid
            ? $DB->get_record('enrol_seatvoucher_batches', ['id' => $this->batchid, 'poolid' => $this->pool->id])
            : null;
        $never = get_string('noend', 'enrol_seatvoucher');
        $list = [];
        if ($batch) {
            $where = ['batchid' => $batch->id];
            $rows = $DB->get_records('enrol_seatvoucher_codes', $where, 'id', '*', $this->page * self::PERPAGE, self::PERPAGE);
            foreach ($rows as $row) {
                $list[] = [
                    'code' => $row->code,
                    'uses' => $row->times_used . ' / ' . ($row->max_uses ?: get_string('unlimited')),
                    'expires' => dates::day((int)$row->expires_at, $never),
                    'revokeurl' => $this->action('revokecode', (int)$row->id),
                ] + $this->ticket_status($row);
            }
            return [
                'listtotal' => $DB->count_records('enrol_seatvoucher_codes', $where),
                'batch' => ['name' => $batch->name, 'backurl' => (new \moodle_url($this->url, ['tab' => 'codes']))->out(false)],
                'rows' => $list,
            ];
        }
        // The number of an unknown batch must not end up in the address of the next page.
        $this->batchid = 0;
        [$total, $rows] = report::batches((int)$this->pool->id, $this->page, self::PERPAGE);
        foreach ($rows as $row) {
            $status = $this->ticket_status($row);
            $list[] = [
                'name' => $row->name,
                'openurl' => (new \moodle_url($this->url, ['tab' => 'codes', 'batch' => $row->id]))->out(false),
                'created' => $row->created,
                'quantity' => $row->quantity,
                'waiting' => $row->created < $row->quantity && $status['statusname'] !== 'revoked',
                'used' => $row->used,
                'expires' => dates::day((int)$row->expires_at, $never),
                'time' => dates::day((int)$row->timecreated),
                'downloadurl' => $this->link('export.php', ['type' => 'codes', 'batch' => $row->id]),
                'revokeurl' => $this->action('revokebatch', (int)$row->id),
            ] + $status;
        }
        return ['listtotal' => $total, 'batches' => true, 'rows' => $list];
    }

    /**
     * Invitations.
     *
     * @return array
     */
    protected function tab_invites(): array {
        global $DB;

        $where = ['poolid' => $this->pool->id];
        $rows = $DB->get_records('enrol_seatvoucher_invites', $where, 'id DESC', '*', $this->page * self::PERPAGE, self::PERPAGE);
        $list = [];
        foreach ($rows as $row) {
            $status = $this->ticket_status($row);
            if ($status['statusname'] === 'active' && (int)$row->status !== invites::ACTIVE) {
                $status['statusname'] = (int)$row->status === invites::FAILED ? 'failed' : 'waiting';
                $status['status'] = get_string('status_' . $status['statusname'], 'enrol_seatvoucher');
            }
            $list[] = [
                'email' => $row->email ?? get_string('invitetype_link', 'enrol_seatvoucher'),
                'uses' => $row->times_used . ' / ' . $row->max_uses,
                'expires' => dates::day((int)$row->expires_at),
                'time' => dates::day((int)$row->timecreated),
                'revokeurl' => $this->action('revokeinvite', (int)$row->id),
            ] + $status;
        }
        return ['listtotal' => $DB->count_records('enrol_seatvoucher_invites', $where), 'rows' => $list];
    }

    /**
     * Courses.
     *
     * @param \stdClass[] $courses courses of the pool
     * @return array
     */
    protected function tab_courses(array $courses): array {
        $roles = role_get_names(\context_system::instance(), ROLENAME_ORIGINAL, true);
        $list = [];
        foreach ($courses as $course) {
            $context = \context_course::instance($course->courseid);
            $staff = $this->access->staff;
            $list[] = [
                'name' => format_string($course->fullname, true, ['context' => $context, 'escape' => false]),
                'url' => $staff ? course_get_url($course->courseid)->out(false) : '',
                'hidden' => !$course->visible,
                'role' => $roles[$course->roleid] ?? '',
                'group' => $course->groupname === null ? '' : format_string($course->groupname, true, [
                    'context' => $context, 'escape' => false,
                ]),
                'removing' => (int)$course->status === 0,
                'removable' => $staff && (int)$course->status === 1,
                'removeurl' => $this->action('removecourse', (int)$course->id),
            ];
        }
        return ['rows' => $list, 'staff' => $this->access->staff];
    }

    /**
     * Movements.
     *
     * @return array
     */
    protected function tab_ledger(): array {
        [$total, $rows] = report::ledger((int)$this->pool->id, $this->page, self::PERPAGE);
        $names = report::names([...array_column($rows, 'userid'), ...array_column($rows, 'actorid')]);
        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'time' => userdate($row->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
                'action' => report::action($row),
                'learner' => $names[$row->userid] ?? '',
                'delta' => ($row->delta > 0 ? '+' : '') . $row->delta,
                'balance' => $row->balance,
                // A client sees that somebody of the site did it, but not who.
                'actor' => $this->access->staff ? ($names[$row->actorid] ?? get_string('automatic', 'enrol_seatvoucher')) : '',
            ];
        }
        return ['listtotal' => $total, 'rows' => $list, 'staff' => $this->access->staff];
    }
}
