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
 * One client organisation with its pools and training managers.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_seatvoucher\local\access;
use enrol_seatvoucher\local\dates;
use enrol_seatvoucher\local\domains;
use enrol_seatvoucher\local\orgs;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\local\report;
use enrol_seatvoucher\output\page;

$id = required_param('id', PARAM_INT);

$PAGE->set_context(context_system::instance());
require_login(null, false);
require_capability('enrol/seatvoucher:manageorgs', context_system::instance());
$org = orgs::get($id);
$orgsurl = new moodle_url('/enrol/seatvoucher/orgs.php');
page::start('org.php', ['id' => $id], orgs::name($org), [get_string('organisations', 'enrol_seatvoucher') => $orgsurl]);

$action = fn($name, $row) => (new moodle_url('/enrol/seatvoucher/action.php', ['action' => $name, 'id' => $row]))->out(false);
$allpools = report::org_pools($id, true);
$started = report::started(array_keys($allpools));
$pools = [];
foreach ($allpools as $pool) {
    // Somebody may look after organisations without the right to open their pools.
    $url = access::admin($pool) ? (new moodle_url('/enrol/seatvoucher/pool.php', ['id' => $pool->id]))->out(false) : '';
    $pools[] = page::figures((int)$pool->total_seats, (int)$pool->used_seats, $started[$pool->id] ?? 0) + [
        'name' => pools::name($pool),
        'url' => $url,
        'validuntil' => dates::day((int)$pool->valid_until, get_string('noend', 'enrol_seatvoucher')),
        'archived' => (int)$pool->status === pools::ARCHIVED,
    ];
}

$managers = [];
$rows = $DB->get_records('enrol_seatvoucher_managers', ['orgid' => $id], 'id');
$names = report::names(array_column($rows, 'userid'));
foreach ($rows as $row) {
    $managers[] = [
        'name' => $names[$row->userid] ?? '',
        'issue' => (bool)$row->can_issue_codes,
        'revoke' => (bool)$row->can_revoke_seats,
        'editurl' => (new moodle_url('/enrol/seatvoucher/manager.php', ['org' => $id, 'id' => $row->id]))->out(false),
        'removeurl' => $action('removemanager', $row->id),
    ];
}

$closed = orgs::closed($org);
$domains = array_filter(explode("\n", (string)$org->allowed_domains));
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('enrol_seatvoucher/org', [
    'code' => $org->code,
    'closed' => $closed ? $closed->staff_text() : '',
    'contractstart' => dates::day((int)$org->contract_start),
    'contractend' => dates::day((int)$org->contract_end, get_string('noend', 'enrol_seatvoucher')),
    'domains' => implode(', ', $domains),
    'domainwarning' => $domains && !domains::trusted((object)['auth' => 'manual']),
    'notes' => format_text((string)$org->notes, FORMAT_PLAIN),
    'editurl' => (new moodle_url('/enrol/seatvoucher/editorg.php', ['id' => $id]))->out(false),
    'deleteurl' => $allpools ? '' : $action('deleteorg', $id),
    'newpoolurl' => access::can_manage_all_pools()
        ? (new moodle_url('/enrol/seatvoucher/editpool.php', ['org' => $id]))->out(false) : '',
    'newmanagerurl' => (new moodle_url('/enrol/seatvoucher/manager.php', ['org' => $id]))->out(false),
    'pools' => $pools,
    'managers' => $managers,
]);
echo page::notice();
echo $OUTPUT->footer();
