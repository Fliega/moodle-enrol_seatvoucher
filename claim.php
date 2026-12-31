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
 * Redeems a voucher code.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_seatvoucher\local\codes;
use enrol_seatvoucher\local\refusal;
use enrol_seatvoucher\output\page;

// A printed address or QR code may bring the code along. It only fills in the field: a seat is taken by the button.
$code = optional_param('code', '', PARAM_RAW_TRIMMED);
$code = core_text::substr($code, 0, 100);

page::start('claim.php', $code === '' ? [] : ['code' => $code], get_string('redeemcode', 'enrol_seatvoucher'));
require_login(null, false);

$error = '';
if (data_submitted() && confirm_sesskey()) {
    try {
        codes::redeem($code, (int)$USER->id);
        redirect(
            new moodle_url('/my/courses.php'),
            get_string('claimed', 'enrol_seatvoucher'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } catch (refusal $e) {
        $error = $e->getMessage();
    }
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('enrol_seatvoucher/claim', [
    'action' => (new moodle_url('/enrol/seatvoucher/claim.php'))->out(false),
    'sesskey' => sesskey(),
    'code' => $code,
    'error' => $error,
]);
echo $OUTPUT->footer();
