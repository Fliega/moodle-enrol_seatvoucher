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
 * Settings of the plugin.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_heading(
        'enrol_seatvoucher/intro',
        '',
        $OUTPUT->render_from_template('enrol_seatvoucher/settings_intro', [
            'pools' => (new moodle_url('/enrol/seatvoucher/index.php'))->out(false),
            'support' => (new moodle_url('/enrol/seatvoucher/support.php'))->out(false),
        ])
    ));

    $student = get_archetype_roles('student');
    $settings->add(new admin_setting_configselect(
        'enrol_seatvoucher/roleid',
        new lang_string('defaultrole', 'role'),
        new lang_string('defaultrole_desc', 'enrol_seatvoucher'),
        $student ? reset($student)->id : null,
        get_default_enrol_roles(context_system::instance())
    ));

    $settings->add(new admin_setting_configselect(
        'enrol_seatvoucher/codelength',
        new lang_string('codelength', 'enrol_seatvoucher'),
        new lang_string('codelength_desc', 'enrol_seatvoucher'),
        8,
        [8 => 8, 12 => 12, 16 => 16]
    ));

    $settings->add(new admin_setting_configtext(
        'enrol_seatvoucher/invitedays',
        new lang_string('invitedays', 'enrol_seatvoucher'),
        new lang_string('invitedays_desc', 'enrol_seatvoucher'),
        30,
        '/^([1-9]|[1-9][0-9]|[12][0-9][0-9]|3[0-5][0-9]|36[0-5])$/'
    ));

    $settings->add(new admin_setting_configcheckbox(
        'enrol_seatvoucher/inviteemailmatch',
        new lang_string('inviteemailmatch', 'enrol_seatvoucher'),
        new lang_string('inviteemailmatch_desc', 'enrol_seatvoucher'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'enrol_seatvoucher/noticedays',
        new lang_string('noticedays', 'enrol_seatvoucher'),
        new lang_string('noticedays_desc', 'enrol_seatvoucher'),
        '30, 7',
        '/^\s*(\d{1,3}\s*(,\s*\d{1,3}\s*)*)?$/'
    ));

    $settings->add(new admin_setting_configcheckbox(
        'enrol_seatvoucher/shownotices',
        new lang_string('shownotices', 'enrol_seatvoucher'),
        new lang_string('shownotices_desc', 'enrol_seatvoucher'),
        1
    ));
}

$ADMIN->add('enrolments', new admin_externalpage(
    'enrol_seatvoucher_pools',
    new lang_string('seatpools', 'enrol_seatvoucher'),
    new moodle_url('/enrol/seatvoucher/index.php'),
    'enrol/seatvoucher:managepools'
));
