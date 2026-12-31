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
 * Enrolment plugin and navigation callbacks.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core_user\output\myprofile\category;
use core_user\output\myprofile\node;
use core_user\output\myprofile\tree;
use enrol_seatvoucher\local\access;
use enrol_seatvoucher\local\pools;

/**
 * Enrolment by seat pools.
 *
 * Every course of a pool has one enrolment instance (customint1 holds the pool id). The instances only carry the
 * enrolments; who may have one is decided by the seats of the pool. That is why nothing can be added, hidden or
 * removed on the enrolment page of a course: seat and enrolment would then disagree.
 */
class enrol_seatvoucher_plugin extends enrol_plugin {
    /**
     * Enrolments belong to a seat and are not added by hand.
     *
     * @param stdClass $instance the enrolment instance
     * @return bool
     */
    public function allow_enrol(stdClass $instance) {
        return false;
    }

    /**
     * Enrolments end when the seat is released.
     *
     * @param stdClass $instance the enrolment instance
     * @return bool
     */
    public function allow_unenrol(stdClass $instance) {
        return false;
    }

    /**
     * Dates and status follow the pool.
     *
     * @param stdClass $instance the enrolment instance
     * @return bool
     */
    public function allow_manage(stdClass $instance) {
        return false;
    }

    /**
     * Instances are made by adding a course to a pool.
     *
     * @param int $courseid the course
     * @return bool
     */
    public function can_add_instance($courseid) {
        return false;
    }

    /**
     * Instances are removed by taking the course out of the pool.
     *
     * @param stdClass $instance the enrolment instance
     * @return bool
     */
    public function can_delete_instance($instance) {
        return false;
    }

    /**
     * A hidden instance would lock out people who hold a seat.
     *
     * @param stdClass $instance the enrolment instance
     * @return bool
     */
    public function can_hide_show_instance($instance) {
        return false;
    }

    /**
     * Name of the instance in lists. It shows the pool, never the client.
     *
     * @param stdClass $instance the enrolment instance
     * @return string
     */
    public function get_instance_name($instance) {
        $name = get_string('pluginname', 'enrol_seatvoucher');
        if (empty($instance->name)) {
            return $name;
        }
        return $name . ' (' . format_string($instance->name, true, [
            'context' => context_course::instance($instance->courseid),
        ]) . ')';
    }

    /**
     * Icon in the list of courses.
     *
     * @param array $instances the enabled instances of the course
     * @return pix_icon[]
     */
    public function get_info_icons(array $instances) {
        return [new pix_icon('icon', get_string('redeemcode', 'enrol_seatvoucher'), 'enrol_seatvoucher')];
    }

    /**
     * The course offers the "Enrol me" link when a code can be redeemed.
     *
     * @param stdClass $instance the enrolment instance
     * @return bool
     */
    public function show_enrolme_link(stdClass $instance) {
        return $instance->status == ENROL_INSTANCE_ENABLED;
    }

    /**
     * Link from the enrolment methods of a course to the pool.
     *
     * @param stdClass $instance the enrolment instance
     * @return string[]
     */
    public function get_action_icons(stdClass $instance) {
        global $OUTPUT;

        $icons = parent::get_action_icons($instance);
        $pool = pools::find((int)$instance->customint1);
        if ($pool && access::admin($pool)) {
            $icons[] = $OUTPUT->action_icon(
                new moodle_url('/enrol/seatvoucher/pool.php', ['id' => $pool->id]),
                new pix_icon('t/edit', get_string('openpool', 'enrol_seatvoucher'))
            );
        }
        return $icons;
    }

    /**
     * Field for the voucher code on the enrolment page of a course.
     *
     * @param stdClass $instance the enrolment instance
     * @return string|null
     */
    public function enrol_page_hook(stdClass $instance) {
        global $DB, $OUTPUT;

        // A course can be part of many pools, but one field is enough for all of them.
        $first = $DB->get_field_sql(
            'SELECT MIN(id) FROM {enrol} WHERE courseid = ? AND enrol = ? AND status = ?',
            [$instance->courseid, $this->get_name(), ENROL_INSTANCE_ENABLED]
        );
        if ((int)$first !== (int)$instance->id || isguestuser() || !isloggedin()) {
            return null;
        }
        if (!has_capability('enrol/seatvoucher:claim', context_course::instance($instance->courseid))) {
            return null;
        }
        return $OUTPUT->render_from_template('enrol_seatvoucher/enrol_box', [
            'action' => (new moodle_url('/enrol/seatvoucher/claim.php'))->out(false),
            'sesskey' => sesskey(),
        ]);
    }

    /**
     * Removes the instance and its row in the pool, for example when the course is deleted.
     *
     * @param stdClass $instance the enrolment instance
     */
    public function delete_instance($instance) {
        global $DB;

        parent::delete_instance($instance);
        $DB->delete_records('enrol_seatvoucher_pool_courses', ['enrolid' => $instance->id]);
    }
}

/**
 * Group memberships that came with a seat stay until the seat is released.
 *
 * @param int $itemid the enrolment instance
 * @param int $groupid the group
 * @param int $userid the person
 * @return bool
 */
function enrol_seatvoucher_allow_group_member_remove($itemid, $groupid, $userid) {
    return false;
}

/**
 * Entry in the menu of a course category, for people who manage pools only there.
 *
 * @param navigation_node $navigation the settings of the category
 * @param context_coursecat $context the category
 */
function enrol_seatvoucher_extend_navigation_category_settings($navigation, $context) {
    if (has_capability('enrol/seatvoucher:managepools', $context)) {
        $navigation->add(
            get_string('seatpools', 'enrol_seatvoucher'),
            new moodle_url('/enrol/seatvoucher/index.php'),
            navigation_node::TYPE_SETTING,
            null,
            'enrol_seatvoucher',
            new pix_icon('icon', '', 'enrol_seatvoucher')
        );
    }
}

/**
 * Links on the own profile page.
 *
 * @param tree $tree the profile page
 * @param stdClass $user the person shown
 * @param bool $iscurrentuser whether it is the own page
 * @param stdClass|null $course the course, if the page is opened in one
 */
function enrol_seatvoucher_myprofile_navigation(tree $tree, $user, $iscurrentuser, $course) {
    if (!$iscurrentuser || isguestuser($user) || $course || !enrol_is_enabled('seatvoucher')) {
        return;
    }
    $tree->add_category(new category('enrol_seatvoucher', get_string('pluginname', 'enrol_seatvoucher'), 'coursedetails'));
    $links = ['claim' => 'redeemcode'];
    if (access::is_client_manager()) {
        $links['portal'] = 'clientportal';
    }
    if (access::can_open_admin()) {
        $links['index'] = 'seatpools';
    }
    foreach ($links as $page => $string) {
        $tree->add_node(new node(
            'enrol_seatvoucher',
            'enrol_seatvoucher_' . $page,
            get_string($string, 'enrol_seatvoucher'),
            null,
            new moodle_url("/enrol/seatvoucher/$page.php")
        ));
    }
}
