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
 * Adds courses to a seat pool.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_seatvoucher\form\courses_form;
use enrol_seatvoucher\local\access;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\output\page;

$id = required_param('pool', PARAM_INT);

$PAGE->set_context(context_system::instance());
require_login(null, false);
$pool = pools::get($id);
access::require($pool, false);
$back = new moodle_url('/enrol/seatvoucher/pool.php', ['id' => $id, 'tab' => 'courses']);
page::start('addcourses.php', ['pool' => $id], get_string('addcourses', 'enrol_seatvoucher'), [pools::name($pool) => $back]);

// As a string the address keeps its parameters, so that people get back here if they have to log in again.
$form = new courses_form($PAGE->url->out(false));
$form->set_data(['pool' => $id]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    $present = array_column(pools::courses($id), 'courseid');
    foreach (array_diff($data->courses, $present) as $courseid) {
        pools::add_course($id, (int)$courseid, (int)$data->roleid, $data->groupname);
    }
    redirect($back, get_string('changessaved'));
}

echo $OUTPUT->header();
$form->display();
echo page::notice();
echo $OUTPUT->footer();
