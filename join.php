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
 * Opens an invitation.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_seatvoucher\local\invites;
use enrol_seatvoucher\local\orgs;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\local\refusal;
use enrol_seatvoucher\local\seats;
use enrol_seatvoucher\output\page;

$token = required_param('token', PARAM_ALPHANUM);

page::start('join.php', ['token' => $token], get_string('invitation', 'enrol_seatvoucher'));
require_login(null, false);

$data = ['error' => ''];
try {
    $invite = invites::find($token, $USER);
    $pool = pools::get((int)$invite->poolid);
    $org = orgs::get((int)$pool->orgid);
    if ($closed = pools::closed($pool, $org)) {
        throw $closed;
    }
    if (in_array((int)$pool->id, seats::active_pools((int)$USER->id), true)) {
        throw new refusal('already');
    }
    // Mail scanners open links, so the seat is only taken when the button is pressed.
    if (data_submitted() && confirm_sesskey()) {
        seats::claim((int)$pool->id, (int)$USER->id, 'invite', (int)$invite->id);
        redirect(
            new moodle_url('/my/courses.php'),
            get_string('claimed', 'enrol_seatvoucher'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    $data += [
        'intro' => get_string('invitation_intro', 'enrol_seatvoucher', orgs::name($org)),
        'courses' => array_values(array_map(fn($course) => [
            'name' => format_string($course->fullname, true, [
                'context' => context_course::instance($course->courseid), 'escape' => false,
            ]),
        ], pools::courses((int)$pool->id))),
        'action' => (new moodle_url('/enrol/seatvoucher/join.php'))->out(false),
        'token' => $token,
        'sesskey' => sesskey(),
    ];
} catch (refusal $e) {
    $data['error'] = $e->getMessage();
    $data['homeurl'] = (new moodle_url('/my/courses.php'))->out(false);
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('enrol_seatvoucher/join', $data);
echo $OUTPUT->footer();
