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
 * Form for a training manager.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Adds a training manager to an organisation, or changes the rights of one.
 */
class manager_form extends \moodleform {
    /** @var int the account that was found */
    private int $userid = 0;

    /**
     * Fields.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'org');
        $mform->setType('org', PARAM_INT);

        if ($this->_customdata['userid']) {
            $name = fullname(\core_user::get_user($this->_customdata['userid'], '*', MUST_EXIST));
            $mform->addElement('static', 'person', get_string('fullname'), s($name));
        } else {
            $mform->addElement('text', 'account', get_string('account', 'enrol_seatvoucher'), ['size' => 40, 'maxlength' => 100]);
            $mform->setType('account', PARAM_RAW_TRIMMED);
            $mform->addRule('account', null, 'required', null, 'client');
            $mform->addHelpButton('account', 'account', 'enrol_seatvoucher');
        }

        $mform->addElement('advcheckbox', 'issue', get_string('canissue', 'enrol_seatvoucher'));
        $mform->setDefault('issue', 1);
        $mform->addElement('advcheckbox', 'revoke', get_string('canrevoke', 'enrol_seatvoucher'));
        $mform->addHelpButton('revoke', 'canrevoke', 'enrol_seatvoucher');

        $this->add_action_buttons();
    }

    /**
     * Finds the account.
     *
     * @param array $data the values
     * @param array $files not used
     * @return array
     */
    public function validation($data, $files) {
        global $CFG, $DB;

        $errors = parent::validation($data, $files);
        if ($this->_customdata['userid']) {
            $this->userid = (int)$this->_customdata['userid'];
            return $errors;
        }
        $account = \core_text::strtolower($data['account']);
        $users = $DB->get_records_select(
            'user',
            '(username = ? OR LOWER(email) = ?) AND deleted = 0 AND suspended = 0 AND mnethostid = ?',
            [$account, $account, $CFG->mnet_localhost_id],
            'id',
            'id, username',
            0,
            2
        );
        if (count($users) > 1) {
            $errors['account'] = get_string('error_accounts', 'enrol_seatvoucher');
        } else if (!$users || isguestuser(reset($users))) {
            $errors['account'] = get_string('error_account', 'enrol_seatvoucher');
        } else {
            $this->userid = (int)reset($users)->id;
        }
        return $errors;
    }

    /**
     * The account that was entered. Only after get_data().
     *
     * @return int
     */
    public function get_userid(): int {
        return $this->userid;
    }
}
