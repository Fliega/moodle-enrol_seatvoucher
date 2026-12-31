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
 * Creates voucher codes, for staff and for training managers.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_seatvoucher\form\codes_form;
use enrol_seatvoucher\local\access;
use enrol_seatvoucher\local\codes;
use enrol_seatvoucher\local\orgs;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\output\page;

$id = required_param('pool', PARAM_INT);
$portal = optional_param('portal', 0, PARAM_BOOL);

$PAGE->set_context(context_system::instance());
require_login(null, false);
[$pool, $access] = access::open($id, (bool)$portal);
$params = ['tab' => 'codes'] + ($portal ? ['pool' => $id] : ['id' => $id]);
$back = new moodle_url('/enrol/seatvoucher/' . ($portal ? 'portal.php' : 'pool.php'), $params);
if (!$access->issue) {
    throw new moodle_exception('error_noissue', 'enrol_seatvoucher', $back);
}
page::start(
    'codes.php',
    ['pool' => $id, 'portal' => $portal],
    get_string('createcodes', 'enrol_seatvoucher'),
    [pools::name($pool) => $back],
    (bool)$portal
);

$free = max(0, $pool->total_seats - $pool->used_seats - codes::open($id));
// As a string the address keeps its parameters, so that people get back here if they have to log in again.
$form = new codes_form($PAGE->url->out(false), ['free' => $free, 'portal' => $portal]);
$form->set_data(['pool' => $id, 'portal' => $portal, 'prefix' => core_text::substr(orgs::get((int)$pool->orgid)->code, 0, 20)]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    $batch = codes::create_batch($id, $data);
    $direct = $batch->quantity <= codes::DIRECT;
    redirect($back, get_string($direct ? 'codescreated' : 'codesordered', 'enrol_seatvoucher', $batch->quantity));
}

echo $OUTPUT->header();
$form->display();
echo page::notice((bool)$portal);
echo $OUTPUT->footer();
