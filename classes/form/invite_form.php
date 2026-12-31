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
 * Form for invitations.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use enrol_seatvoucher\local\invites;

/**
 * Creates invitations by email or a link to hand over.
 */
class invite_form extends \moodleform {
    /**
     * Fields. The custom data holds the pool.
     */
    protected function definition() {
        $mform = $this->_form;

        foreach (['pool', 'portal'] as $name) {
            $mform->addElement('hidden', $name);
            $mform->setType($name, PARAM_INT);
        }

        $mform->addElement('select', 'type', get_string('invitetype', 'enrol_seatvoucher'), [
            'email' => get_string('invitetype_email', 'enrol_seatvoucher'),
            'link' => get_string('invitetype_link', 'enrol_seatvoucher'),
        ]);

        $mform->addElement('textarea', 'emails', get_string('emails', 'enrol_seatvoucher'), ['rows' => 6, 'cols' => 50]);
        $mform->setType('emails', PARAM_RAW);
        $mform->addHelpButton('emails', 'emails', 'enrol_seatvoucher');
        $mform->hideIf('emails', 'type', 'eq', 'link');

        $mform->addElement('text', 'uses', get_string('linkuses', 'enrol_seatvoucher'), ['size' => 8, 'maxlength' => 7]);
        $mform->setType('uses', PARAM_INT);
        $mform->setDefault('uses', 1);
        $mform->hideIf('uses', 'type', 'eq', 'email');

        $this->add_action_buttons(true, get_string('createinvites', 'enrol_seatvoucher'));
    }

    /**
     * Checks the values.
     *
     * @param array $data the values
     * @param array $files not used
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $pool = $this->_customdata['pool'];
        if ($data['type'] === 'link') {
            $problem = (int)$data['uses'] < 1
                ? get_string('error_usesclient', 'enrol_seatvoucher')
                : invites::check_number($pool, (int)$data['uses'], true);
            return $problem ? $errors + ['uses' => $problem] : $errors;
        }
        [$good, $bad] = invites::parse_addresses($data['emails'] ?? '');
        if ($bad) {
            $list = s(implode(', ', array_slice($bad, 0, 5)));
            $errors['emails'] = get_string('error_addresses', 'enrol_seatvoucher', $list);
        } else if (!$good) {
            $errors['emails'] = get_string('required');
        } else if (count($good) > invites::MAX_ADDRESSES) {
            $errors['emails'] = get_string('error_toomany', 'enrol_seatvoucher', invites::MAX_ADDRESSES);
        } else if (
            // Whoever adds one name to a list and pastes all of it again needs a seat for this one only.
            ($new = count(invites::missing((int)$pool->id, $good)))
            && $problem = invites::check_number($pool, $new)
        ) {
            $errors['emails'] = $problem;
        }
        return $errors;
    }
}
