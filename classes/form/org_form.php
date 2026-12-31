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
 * Form for a client organisation.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use enrol_seatvoucher\local\dates;
use enrol_seatvoucher\local\orgs;

/**
 * Creates and changes an organisation.
 */
class org_form extends \moodleform {
    /**
     * Fields.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'name', get_string('name'), ['size' => 50, 'maxlength' => 255]);
        $mform->setType('name', PARAM_RAW_TRIMMED);
        $mform->addRule('name', null, 'required', null, 'client');

        $mform->addElement('text', 'code', get_string('orgcode', 'enrol_seatvoucher'), ['size' => 20, 'maxlength' => 50]);
        $mform->setType('code', PARAM_RAW_TRIMMED);
        $mform->addRule('code', null, 'required', null, 'client');
        $mform->addHelpButton('code', 'orgcode', 'enrol_seatvoucher');

        $mform->addElement('select', 'status', get_string('status'), [
            orgs::ACTIVE => get_string('active'),
            orgs::SUSPENDED => get_string('suspended'),
        ]);
        $mform->addHelpButton('status', 'orgstatus', 'enrol_seatvoucher');

        $optional = ['optional' => true];
        $mform->addElement('date_selector', 'contract_start', get_string('contractstart', 'enrol_seatvoucher'), $optional);
        $mform->addElement('date_selector', 'contract_end', get_string('contractend', 'enrol_seatvoucher'), $optional);
        $mform->addHelpButton('contract_end', 'contractend', 'enrol_seatvoucher');

        $mform->addElement(
            'textarea',
            'allowed_domains',
            get_string('domains', 'enrol_seatvoucher'),
            ['rows' => 3, 'cols' => 40]
        );
        $mform->setType('allowed_domains', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('allowed_domains', 'domains', 'enrol_seatvoucher');

        $mform->addElement('textarea', 'notes', get_string('notes', 'enrol_seatvoucher'), ['rows' => 3, 'cols' => 40]);
        $mform->setType('notes', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('notes', 'notes', 'enrol_seatvoucher');

        $this->add_action_buttons();
    }

    /**
     * Checks the values.
     *
     * @param array $data the values
     * @param array $files not used
     * @return array
     */
    public function validation($data, $files) {
        return parent::validation($data, $files) + orgs::validate($data, (int)$data['id']);
    }

    /**
     * Values with whole days.
     *
     * @return \stdClass|null
     */
    public function get_data() {
        if ($data = parent::get_data()) {
            $data->contract_end = dates::end_of_day((int)$data->contract_end);
        }
        return $data;
    }
}
