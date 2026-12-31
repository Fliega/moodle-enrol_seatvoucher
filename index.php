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
 * Seat pools of all clients.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_seatvoucher\local\access;
use enrol_seatvoucher\local\dates;
use enrol_seatvoucher\local\orgs;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\local\report;
use enrol_seatvoucher\output\page;

$archived = optional_param('archived', 0, PARAM_BOOL);
$page = max(0, optional_param('page', 0, PARAM_INT));
$perpage = 50;

page::start('index.php', $archived ? ['archived' => 1] : [], get_string('seatpools', 'enrol_seatvoucher'));
require_login(null, false);
if (!access::can_open_admin()) {
    require_capability('enrol/seatvoucher:managepools', context_system::instance());
}

$visible = report::visible_pools((bool)$archived);
$started = report::started(array_keys($visible));
$sums = ['total' => 0, 'used' => 0];
foreach ($visible as $pool) {
    $sums['total'] += $pool->total_seats;
    $sums['used'] += $pool->used_seats;
}
$rows = [];
foreach (array_slice($visible, $page * $perpage, $perpage) as $pool) {
    $org = (object)[
        'name' => $pool->orgname,
        'status' => $pool->orgstatus,
        'contract_start' => $pool->contract_start,
        'contract_end' => $pool->contract_end,
    ];
    $closed = pools::closed($pool, $org);
    $rows[] = page::figures((int)$pool->total_seats, (int)$pool->used_seats, $started[$pool->id] ?? 0) + [
        'name' => pools::name($pool),
        'organisation' => orgs::name($org),
        'url' => (new moodle_url('/enrol/seatvoucher/pool.php', ['id' => $pool->id]))->out(false),
        'validuntil' => dates::day((int)$pool->valid_until, get_string('noend', 'enrol_seatvoucher')),
        'closed' => $closed ? $closed->staff_text() : '',
    ];
}

echo $OUTPUT->header();
echo page::admin_tabs('pools');
echo $OUTPUT->render_from_template('enrol_seatvoucher/pools', [
    'disabled' => !enrol_is_enabled('seatvoucher'),
    'enableurl' => has_capability('moodle/site:config', context_system::instance())
        ? (new moodle_url('/admin/settings.php', ['section' => 'manageenrols']))->out(false) : '',
    'noorgs' => !$DB->record_exists('enrol_seatvoucher_orgs', []),
    'neworgurl' => access::can_manage_orgs() ? (new moodle_url('/enrol/seatvoucher/editorg.php'))->out(false) : '',
    'newpoolurl' => (new moodle_url('/enrol/seatvoucher/editpool.php'))->out(false),
    'figures' => page::figures($sums['total'], $sums['used'], array_sum($started)),
    'rows' => $rows,
    'archived' => (bool)$archived,
    'switchurl' => (new moodle_url('/enrol/seatvoucher/index.php', $archived ? [] : ['archived' => 1]))->out(false),
    'paging' => $OUTPUT->paging_bar(count($visible), $page, $perpage, $PAGE->url),
]);
echo page::notice();
echo $OUTPUT->footer();
