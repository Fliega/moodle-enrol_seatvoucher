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
 * Asks for confirmation and carries out single actions.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_seatvoucher\local\access;
use enrol_seatvoucher\local\codes;
use enrol_seatvoucher\local\invites;
use enrol_seatvoucher\local\managers;
use enrol_seatvoucher\local\orgs;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\local\report;
use enrol_seatvoucher\local\seats;
use enrol_seatvoucher\output\page;

$action = required_param('action', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);
$poolid = optional_param('pool', 0, PARAM_INT);
$portal = (bool)optional_param('portal', 0, PARAM_BOOL);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$PAGE->set_context(context_system::instance());
require_login(null, false);

// Every branch reads its row together with the organisation or pool that was checked, and leaves a function to run.
$params = ['action' => $action, 'id' => $id];
if (in_array($action, ['removemanager', 'deleteorg'], true)) {
    require_capability('enrol/seatvoucher:manageorgs', context_system::instance());
    if ($action === 'removemanager') {
        $row = $DB->get_record('enrol_seatvoucher_managers', ['id' => $id], '*', MUST_EXIST);
        $name = report::names([$row->userid])[$row->userid] ?? '';
        $back = new moodle_url('/enrol/seatvoucher/org.php', ['id' => $row->orgid]);
        $run = fn() => managers::remove($id);
    } else {
        $name = orgs::name(orgs::get($id));
        $back = new moodle_url('/enrol/seatvoucher/orgs.php');
        $run = fn() => orgs::delete($id);
    }
} else {
    $pool = pools::get($poolid);
    $access = access::require($pool, $portal);
    $params += ['pool' => $poolid, 'portal' => (int)$portal];
    $back = $portal
        ? new moodle_url('/enrol/seatvoucher/portal.php', ['pool' => $poolid])
        : new moodle_url('/enrol/seatvoucher/pool.php', ['id' => $poolid]);
    $allowed = match ($action) {
        'release' => $access->release,
        'revokecode', 'revokebatch', 'revokeinvite' => $access->issue,
        'removecourse', 'archive', 'unarchive', 'deletepool' => $access->staff,
        default => false,
    };
    if (!$allowed) {
        throw new moodle_exception('error_noaction', 'enrol_seatvoucher', $back);
    }
    $where = ['id' => $id, 'poolid' => $poolid];
    switch ($action) {
        case 'release':
            // One seat by its link, or several by the boxes of the list.
            $ids = optional_param_array('seats', [], PARAM_INT)
                ?: array_filter(explode(',', optional_param('ids', (string)$id, PARAM_SEQUENCE)));
            $ids = array_slice(array_map('intval', $ids), 0, 100);
            [$in, $inparams] = $DB->get_in_or_equal($ids ?: [0]);
            $rows = $DB->get_records_select('enrol_seatvoucher_seats', "id $in AND poolid = ? AND status = ?", [
                ...$inparams, $poolid, seats::ACTIVE,
            ]);
            if (!$rows) {
                // Nothing chosen, or somebody else has taken these seats back in the meantime.
                redirect($back, get_string('noselection', 'enrol_seatvoucher'));
            }
            $params['ids'] = implode(',', array_keys($rows));
            $name = implode(', ', report::names(array_column($rows, 'userid')));
            $run = function () use ($rows, $poolid) {
                foreach ($rows as $row) {
                    seats::release($poolid, (int)$row->userid, seats::REVOKED);
                }
            };
            break;
        case 'revokecode':
            $row = $DB->get_record('enrol_seatvoucher_codes', $where, '*', MUST_EXIST);
            $name = $row->code;
            $back->params(['tab' => 'codes', 'batch' => $row->batchid]);
            $run = fn() => codes::revoke($row);
            break;
        case 'revokebatch':
            $row = $DB->get_record('enrol_seatvoucher_batches', $where, '*', MUST_EXIST);
            $name = $row->name;
            $back->param('tab', 'codes');
            $run = fn() => codes::revoke_batch($row);
            break;
        case 'revokeinvite':
            $row = $DB->get_record('enrol_seatvoucher_invites', $where, '*', MUST_EXIST);
            $name = $row->email ?? get_string('invitetype_link', 'enrol_seatvoucher');
            $back->param('tab', 'invites');
            $run = fn() => invites::revoke($row);
            break;
        case 'removecourse':
            $row = $DB->get_record('enrol_seatvoucher_pool_courses', $where, '*', MUST_EXIST);
            $name = format_string(get_course($row->courseid)->fullname, true, ['escape' => false]);
            $back->param('tab', 'courses');
            if (!access::can_manage_all_pools() && count(pools::courses($poolid)) < 2) {
                // The pool would vanish from the pages of a person who only has rights in the category.
                throw new moodle_exception('error_lastcourse', 'enrol_seatvoucher', $back);
            }
            $run = fn() => pools::remove_course($id);
            break;
        case 'deletepool':
            $name = pools::name($pool);
            $back = new moodle_url('/enrol/seatvoucher/index.php');
            $run = fn() => pools::delete($poolid);
            break;
        default:
            $name = pools::name($pool);
            $run = fn() => pools::set_archived($poolid, $action === 'archive');
    }
}

if ($confirm && data_submitted()) {
    require_sesskey();
    $run();
    redirect($back, get_string('done_' . $action, 'enrol_seatvoucher'), null, \core\output\notification::NOTIFY_SUCCESS);
}

page::start('action.php', $params, get_string('action_' . $action, 'enrol_seatvoucher'), [], $portal);
echo $OUTPUT->header();
echo $OUTPUT->confirm(
    get_string('confirm_' . $action, 'enrol_seatvoucher', s($name)),
    new single_button(
        new moodle_url('/enrol/seatvoucher/action.php', $params + ['confirm' => 1]),
        get_string('action_' . $action, 'enrol_seatvoucher'),
        'post'
    ),
    $back
);
echo $OUTPUT->footer();
