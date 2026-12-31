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
 * Adds a training manager to an organisation, or changes the rights of one.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_seatvoucher\form\manager_form;
use enrol_seatvoucher\local\managers;
use enrol_seatvoucher\local\orgs;
use enrol_seatvoucher\output\page;

$orgid = required_param('org', PARAM_INT);
$id = optional_param('id', 0, PARAM_INT);

$PAGE->set_context(context_system::instance());
require_login(null, false);
require_capability('enrol/seatvoucher:manageorgs', context_system::instance());
$org = orgs::get($orgid);
$back = new moodle_url('/enrol/seatvoucher/org.php', ['id' => $orgid]);
page::start(
    'manager.php',
    ['org' => $orgid] + ($id ? ['id' => $id] : []),
    get_string($id ? 'editmanager' : 'newmanager', 'enrol_seatvoucher'),
    [orgs::name($org) => $back]
);

$defaults = ['org' => $orgid];
$userid = 0;
if ($id) {
    $row = $DB->get_record('enrol_seatvoucher_managers', ['id' => $id, 'orgid' => $orgid], '*', MUST_EXIST);
    $userid = (int)$row->userid;
    $defaults += [
        'issue' => $row->can_issue_codes,
        'revoke' => $row->can_revoke_seats,
    ];
}
// As a string the address keeps its parameters, so that people get back here if they have to log in again.
$form = new manager_form($PAGE->url->out(false), ['userid' => $userid]);
$form->set_data($defaults);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    managers::save($orgid, $form->get_userid(), (bool)$data->issue, (bool)$data->revoke);
    redirect($back, get_string('changessaved'));
}

echo $OUTPUT->header();
$form->display();
echo $OUTPUT->footer();
