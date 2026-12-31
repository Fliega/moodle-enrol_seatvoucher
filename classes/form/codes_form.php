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
 * Form for a batch of voucher codes.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use enrol_seatvoucher\local\codes;
use enrol_seatvoucher\local\dates;

/**
 * Orders voucher codes.
 */
class codes_form extends \moodleform {
    /**
     * Fields. The custom data holds the free seats, and whether the form is shown in the client portal.
     */
    protected function definition() {
        $mform = $this->_form;

        foreach (['pool', 'portal'] as $name) {
            $mform->addElement('hidden', $name);
            $mform->setType($name, PARAM_INT);
        }

        $mform->addElement('text', 'name', get_string('batchname', 'enrol_seatvoucher'), ['size' => 40, 'maxlength' => 255]);
        $mform->setType('name', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('name', 'batchname', 'enrol_seatvoucher');

        $mform->addElement('text', 'quantity', get_string('quantity', 'enrol_seatvoucher'), ['size' => 8, 'maxlength' => 5]);
        $mform->setType('quantity', PARAM_INT);
        $mform->addRule('quantity', null, 'required', null, 'client');

        $mform->addElement('text', 'max_uses', get_string('maxuses', 'enrol_seatvoucher'), ['size' => 8, 'maxlength' => 7]);
        $mform->setType('max_uses', PARAM_INT);
        $mform->setDefault('max_uses', 1);
        $mform->addHelpButton('max_uses', $this->_customdata['portal'] ? 'maxusesclient' : 'maxuses', 'enrol_seatvoucher');

        $mform->addElement('text', 'prefix', get_string('prefix', 'enrol_seatvoucher'), ['size' => 20, 'maxlength' => 20]);
        $mform->setType('prefix', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('prefix', 'prefix', 'enrol_seatvoucher');

        $mform->addElement('date_selector', 'expires_at', get_string('expires', 'enrol_seatvoucher'), ['optional' => true]);

        $this->add_action_buttons(true, get_string('createcodes', 'enrol_seatvoucher'));
    }

    /**
     * Checks the values.
     *
     * @param array $data the values
     * @param array $files not used
     * @return array
     */
    public function validation($data, $files) {
        $data['expires_at'] = dates::end_of_day((int)$data['expires_at']);
        $errors = parent::validation($data, $files) + codes::validate($data);
        // A client cannot promise more seats than there are.
        if ($this->_customdata['portal'] && !$errors) {
            if ($data['max_uses'] < 1) {
                $errors['max_uses'] = get_string('error_usesclient', 'enrol_seatvoucher');
            } else if ($data['quantity'] * $data['max_uses'] > $this->_customdata['free']) {
                $errors['quantity'] = get_string('error_codesfree', 'enrol_seatvoucher', $this->_customdata['free']);
            }
        }
        return $errors;
    }

    /**
     * Values with whole days.
     *
     * @return \stdClass|null
     */
    public function get_data() {
        if ($data = parent::get_data()) {
            $data->expires_at = dates::end_of_day((int)$data->expires_at);
        }
        return $data;
    }
}
