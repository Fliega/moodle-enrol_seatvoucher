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
 * Creates or changes a client organisation.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_seatvoucher\form\org_form;
use enrol_seatvoucher\local\orgs;
use enrol_seatvoucher\output\page;

$id = optional_param('id', 0, PARAM_INT);

page::start(
    'editorg.php',
    $id ? ['id' => $id] : [],
    get_string($id ? 'editorg' : 'neworg', 'enrol_seatvoucher'),
    [get_string('organisations', 'enrol_seatvoucher') => new moodle_url('/enrol/seatvoucher/orgs.php')]
);
require_login(null, false);
require_capability('enrol/seatvoucher:manageorgs', context_system::instance());

// As a string the address keeps its parameters, so that people get back here if they have to log in again.
$form = new org_form($PAGE->url->out(false));
$form->set_data($id ? orgs::get($id) : ['id' => 0]);
if ($form->is_cancelled()) {
    redirect($id
        ? new moodle_url('/enrol/seatvoucher/org.php', ['id' => $id])
        : new moodle_url('/enrol/seatvoucher/orgs.php'));
}
if ($data = $form->get_data()) {
    $id = orgs::save($data);
    redirect(new moodle_url('/enrol/seatvoucher/org.php', ['id' => $id]), get_string('changessaved'));
}

echo $OUTPUT->header();
$form->display();
echo page::notice();
echo $OUTPUT->footer();
