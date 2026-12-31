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
 * Portal for the training managers of a client.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_seatvoucher\local\access;
use enrol_seatvoucher\local\dates;
use enrol_seatvoucher\local\managers;
use enrol_seatvoucher\local\orgs;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\local\report;
use enrol_seatvoucher\output\page;
use enrol_seatvoucher\output\pool_view;

$id = optional_param('pool', 0, PARAM_INT);
$tab = optional_param('tab', 'seats', PARAM_ALPHA);
$listpage = optional_param('page', 0, PARAM_INT);
$search = optional_param('search', '', PARAM_NOTAGS);
$batch = optional_param('batch', 0, PARAM_INT);

$PAGE->set_context(context_system::instance());
require_login(null, false);
$title = get_string('clientportal', 'enrol_seatvoucher');

if ($id) {
    $pool = pools::find($id);
    // An unknown pool and a pool of another client get the same answer, so nobody can count the pools of the site.
    if (!$pool) {
        throw new required_capability_exception(context_system::instance(), 'enrol/seatvoucher:clientportal', 'nopermissions', '');
    }
    $access = access::require($pool, true);
    page::start('portal.php', ['pool' => $id, 'tab' => $tab], pools::name($pool), [], true);
    $PAGE->navbar->add(s(pools::name($pool)));
    $view = new pool_view($pool, $access, $tab, $listpage, trim($search), $batch);
    echo $OUTPUT->header();
    echo $OUTPUT->render_from_template('enrol_seatvoucher/pool', $view->export_for_template($OUTPUT));
    echo page::notice(true);
    echo $OUTPUT->footer();
    die();
}

page::start('portal.php', [], $title, [], true);
if (!access::is_client_manager()) {
    throw new required_capability_exception(context_system::instance(), 'enrol/seatvoucher:clientportal', 'nopermissions', '');
}
$orgs = [];
foreach (managers::organisations((int)$USER->id) as $org) {
    $pools = report::org_pools((int)$org->id);
    $started = report::started(array_keys($pools));
    $rows = [];
    foreach ($pools as $pool) {
        $closed = pools::closed($pool, $org);
        $rows[] = page::figures((int)$pool->total_seats, (int)$pool->used_seats, $started[$pool->id] ?? 0) + [
            'name' => pools::name($pool),
            'url' => (new moodle_url('/enrol/seatvoucher/portal.php', ['pool' => $pool->id]))->out(false),
            'validuntil' => dates::day((int)$pool->valid_until, get_string('noend', 'enrol_seatvoucher')),
            'closed' => $closed ? $closed->staff_text() : '',
        ];
    }
    $orgs[] = [
        'name' => orgs::name($org),
        'pools' => $rows,
        'haspools' => (bool)$rows,
        'exporturl' => (new moodle_url('/enrol/seatvoucher/export.php', [
            'type' => 'learners', 'org' => $org->id, 'portal' => 1,
        ]))->out(false),
    ];
}
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('enrol_seatvoucher/portal', ['orgs' => $orgs]);
echo page::notice(true);
echo $OUTPUT->footer();
