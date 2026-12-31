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
 * Creates or changes a seat pool.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_seatvoucher\form\pool_form;
use enrol_seatvoucher\local\access;
use enrol_seatvoucher\local\orgs;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\output\page;

$id = optional_param('id', 0, PARAM_INT);
$orgid = optional_param('org', 0, PARAM_INT);

page::start('editpool.php', $id ? ['id' => $id] : [], get_string($id ? 'editpool' : 'newpool', 'enrol_seatvoucher'));
require_login(null, false);
$pool = null;
if ($id) {
    $pool = pools::get($id);
    access::require($pool, false);
} else if (!access::can_manage_all_pools() && !access::managed_courses()) {
    require_capability('enrol/seatvoucher:managepools', context_system::instance());
}

$orgs = [];
foreach ($DB->get_records('enrol_seatvoucher_orgs', ['status' => orgs::ACTIVE], 'name, id') as $org) {
    // The options of a list are printed as HTML.
    $orgs[$org->id] = s(orgs::name($org));
}
if (!$pool && !$orgs) {
    redirect(new moodle_url('/enrol/seatvoucher/index.php'), get_string('noorgs', 'enrol_seatvoucher'));
}
// As a string the address keeps its parameters, so that people get back here if they have to log in again.
$form = new pool_form($PAGE->url->out(false), ['pool' => $pool, 'orgs' => $orgs]);
$form->set_data($pool ?: ['id' => 0, 'orgid' => isset($orgs[$orgid]) ? $orgid : '']);
if ($form->is_cancelled()) {
    redirect($id
        ? new moodle_url('/enrol/seatvoucher/pool.php', ['id' => $id])
        : new moodle_url('/enrol/seatvoucher/index.php'));
}
if ($data = $form->get_data()) {
    $id = pools::save($data);
    foreach ($data->courses ?? [] as $courseid) {
        pools::add_course($id, (int)$courseid, (int)$data->roleid, $data->groupname);
    }
    redirect(new moodle_url('/enrol/seatvoucher/pool.php', ['id' => $id]), get_string('changessaved'));
}

echo $OUTPUT->header();
$form->display();
echo page::notice();
echo $OUTPUT->footer();
