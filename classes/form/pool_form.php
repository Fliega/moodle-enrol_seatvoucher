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
 * Form for a seat pool.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use enrol_seatvoucher\local\access;
use enrol_seatvoucher\local\dates;
use enrol_seatvoucher\local\orgs;
use enrol_seatvoucher\local\pools;

/**
 * Creates and changes a pool. The courses are part of the form only for a new pool.
 */
class pool_form extends \moodleform {
    use course_fields;

    /**
     * Fields. The custom data holds the pool (or null) and the organisations to choose from.
     */
    protected function definition() {
        global $DB;

        $mform = $this->_form;
        $pool = $this->_customdata['pool'];

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        if ($pool) {
            $org = s(orgs::name(orgs::get((int)$pool->orgid)));
            $mform->addElement('static', 'orgname', get_string('organisation', 'enrol_seatvoucher'), $org);
        } else {
            $mform->addElement(
                'select',
                'orgid',
                get_string('organisation', 'enrol_seatvoucher'),
                ['' => get_string('choosedots')] + $this->_customdata['orgs']
            );
            $mform->addRule('orgid', null, 'required', null, 'client');
        }

        $mform->addElement('text', 'name', get_string('poolname', 'enrol_seatvoucher'), ['size' => 50, 'maxlength' => 255]);
        $mform->setType('name', PARAM_RAW_TRIMMED);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addHelpButton('name', 'poolname', 'enrol_seatvoucher');

        $mform->addElement('text', 'total_seats', get_string('totalseats', 'enrol_seatvoucher'), ['size' => 8, 'maxlength' => 7]);
        $mform->setType('total_seats', PARAM_INT);
        $mform->addRule('total_seats', null, 'required', null, 'client');

        $optional = ['optional' => true];
        $mform->addElement('date_selector', 'valid_from', get_string('validfrom', 'enrol_seatvoucher'), $optional);
        $mform->addElement('date_selector', 'valid_until', get_string('validuntil', 'enrol_seatvoucher'), $optional);
        $mform->addHelpButton('valid_until', 'validuntil', 'enrol_seatvoucher');

        $mform->addElement(
            'text',
            'reclaim_inactive_days',
            get_string('reclaimdays', 'enrol_seatvoucher'),
            ['size' => 5, 'maxlength' => 4]
        );
        $mform->setType('reclaim_inactive_days', PARAM_INT);
        $mform->setDefault('reclaim_inactive_days', 0);
        $mform->addHelpButton('reclaim_inactive_days', 'reclaimdays', 'enrol_seatvoucher');

        $mform->addElement(
            'advcheckbox',
            'autoclaim',
            get_string('autoclaim', 'enrol_seatvoucher'),
            get_string('autoclaim_label', 'enrol_seatvoucher')
        );
        $mform->addHelpButton('autoclaim', 'autoclaim', 'enrol_seatvoucher');

        // Only cohorts whose members the person may change. The present one stays in the list in any case.
        $cohorts = [0 => get_string('none')];
        foreach ($DB->get_records('cohort', ['component' => ''], 'name, id', 'id, name, contextid') as $cohort) {
            $context = \context::instance_by_id($cohort->contextid, IGNORE_MISSING);
            if (($pool->cohortid ?? 0) == $cohort->id || ($context && has_capability('moodle/cohort:assign', $context))) {
                $cohorts[$cohort->id] = format_string($cohort->name, true, ['context' => $context, 'escape' => false]);
            }
        }
        $mform->addElement('autocomplete', 'cohortid', get_string('cohort', 'cohort'), $cohorts);
        $mform->addHelpButton('cohortid', 'poolcohort', 'enrol_seatvoucher');

        if (!$pool) {
            $this->add_course_fields(!access::can_manage_all_pools());
        }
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
        $errors = parent::validation($data, $files) + pools::validate($data, $this->_customdata['pool']);
        return $this->_customdata['pool'] ? $errors : $errors + $this->validate_course_fields($data);
    }

    /**
     * Values with whole days.
     *
     * @return \stdClass|null
     */
    public function get_data() {
        if ($data = parent::get_data()) {
            $data->valid_until = dates::end_of_day((int)$data->valid_until);
        }
        return $data;
    }
}
