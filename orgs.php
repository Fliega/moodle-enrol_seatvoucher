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
 * Client organisations.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_seatvoucher\local\dates;
use enrol_seatvoucher\local\orgs;
use enrol_seatvoucher\output\page;

$page = max(0, optional_param('page', 0, PARAM_INT));
$perpage = 50;

page::start('orgs.php', [], get_string('organisations', 'enrol_seatvoucher'));
require_login(null, false);
require_capability('enrol/seatvoucher:manageorgs', context_system::instance());

$rows = [];
$records = $DB->get_records_sql(
    'SELECT o.*, (SELECT COUNT(p.id) FROM {enrol_seatvoucher_pools} p WHERE p.orgid = o.id) AS pools,
            (SELECT COUNT(m.id) FROM {enrol_seatvoucher_managers} m WHERE m.orgid = o.id) AS managers
       FROM {enrol_seatvoucher_orgs} o
   ORDER BY o.name, o.id',
    [],
    $page * $perpage,
    $perpage
);
foreach ($records as $org) {
    $closed = orgs::closed($org);
    $rows[] = [
        'name' => orgs::name($org),
        'code' => $org->code,
        'url' => (new moodle_url('/enrol/seatvoucher/org.php', ['id' => $org->id]))->out(false),
        'pools' => $org->pools,
        'managers' => $org->managers,
        'contractend' => dates::day((int)$org->contract_end, get_string('noend', 'enrol_seatvoucher')),
        'closed' => $closed ? $closed->staff_text() : '',
    ];
}

echo $OUTPUT->header();
echo page::admin_tabs('organisations');
echo $OUTPUT->render_from_template('enrol_seatvoucher/orgs', [
    'neworgurl' => (new moodle_url('/enrol/seatvoucher/editorg.php'))->out(false),
    'rows' => $rows,
    'paging' => $OUTPUT->paging_bar($DB->count_records('enrol_seatvoucher_orgs'), $page, $perpage, $PAGE->url),
]);
echo page::notice();
echo $OUTPUT->footer();
