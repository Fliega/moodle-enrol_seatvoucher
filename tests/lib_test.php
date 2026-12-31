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
 * Tests for the enrolment plugin class and the callbacks.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher;

use enrol_seatvoucher\local\pools;

#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher_plugin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\hook_callbacks::class)]
/**
 * Tests for the enrolment plugin class and the callbacks.
 *
 * @covers \enrol_seatvoucher_plugin
 * @covers \enrol_seatvoucher\hook_callbacks
 */
final class lib_test extends \advanced_testcase {
    /**
     * Test data of the plugin.
     *
     * @return \enrol_seatvoucher_generator
     */
    private function gen(): \enrol_seatvoucher_generator {
        return $this->getDataGenerator()->get_plugin_generator('enrol_seatvoucher');
    }

    /**
     * Instance of a pool in a course.
     *
     * @param \stdClass $course the course
     * @return \stdClass
     */
    private function instance(\stdClass $course): \stdClass {
        foreach (enrol_get_instances($course->id, false) as $instance) {
            if ($instance->enrol === 'seatvoucher') {
                return $instance;
            }
        }
        $this->fail('The instance is missing');
    }

    /**
     * Instances and enrolments cannot be changed in the course, because the seats would no longer add up.
     */
    public function test_managed_only_from_the_pool(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $this->gen()->create_pool(['courses' => [$course], 'name' => 'A & B']);
        $instance = $this->instance($course);
        $plugin = enrol_get_plugin('seatvoucher');
        foreach (['allow_enrol', 'allow_unenrol', 'allow_manage', 'can_delete_instance', 'can_hide_show_instance'] as $method) {
            $this->assertFalse($plugin->$method($instance), $method);
        }
        $this->assertFalse($plugin->can_add_instance($course->id));
        $this->assertStringContainsString('(A &amp; B)', $plugin->get_instance_name($instance));
        $this->assertStringContainsString('/enrol/seatvoucher/pool.php', implode('', $plugin->get_action_icons($instance)));
    }

    /**
     * The enrolment page shows one field, however many pools a course has.
     */
    public function test_enrol_page(): void {
        global $PAGE;
        $this->resetAfterTest();
        $PAGE->set_url('/enrol/index.php');
        $course = $this->getDataGenerator()->create_course();
        $this->gen()->create_pool(['courses' => [$course]]);
        $this->gen()->create_pool(['courses' => [$course], 'name' => 'Other']);
        $this->setUser($this->getDataGenerator()->create_user());
        $plugin = enrol_get_plugin('seatvoucher');
        $boxes = array_filter(array_map([$plugin, 'enrol_page_hook'], enrol_get_instances($course->id, true)));
        $this->assertCount(1, $boxes);
        $this->assertStringContainsString('name="code"', reset($boxes));
        $this->setGuestUser();
        $this->assertNull($plugin->enrol_page_hook($this->instance($course)));
    }

    /**
     * Links on the profile page and in the menu fit the person.
     */
    public function test_navigation(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/enrol/seatvoucher/lib.php');
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool();
        $manager = $this->getDataGenerator()->create_user();
        $this->gen()->create_manager(['orgid' => $pool->orgid, 'userid' => $manager->id]);
        $names = function ($user, $own = true) {
            $tree = new \core_user\output\myprofile\tree();
            enrol_seatvoucher_myprofile_navigation($tree, $user, $own, null);
            return array_keys($tree->nodes);
        };
        $this->setUser($manager);
        $this->assertSame(['enrol_seatvoucher_claim', 'enrol_seatvoucher_portal'], $names($manager));
        $this->assertSame([], $names($manager, false));
        $menu = function () use ($PAGE) {
            $primary = new \core\navigation\views\primary($PAGE);
            $primary->initialise();
            return json_encode($primary->get_children_key_list());
        };
        $PAGE->set_url('/my/');
        $this->assertStringContainsString('seatvoucher', $menu());
        $learner = $this->getDataGenerator()->create_user();
        $this->setUser($learner);
        $this->assertSame(['enrol_seatvoucher_claim'], $names($learner));
        $this->assertStringNotContainsString('seatvoucher', $menu());
    }

    /**
     * Copying a course does not copy seats that a client has paid for.
     */
    public function test_course_backup(): void {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $pool = $this->gen()->create_pool(['courses' => [$course]]);
        $user = $this->getDataGenerator()->create_user();
        $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $user->id]);

        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $id = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();
        $new = \restore_dbops::create_new_course('Copy', 'COPY', $course->category);
        $rc = new \restore_controller(
            $id,
            $new,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();
        $this->assertCount(1, pools::courses((int)$pool->id));
        $this->assertEquals(1, pools::get((int)$pool->id)->used_seats);
        $this->assertEquals(0, $DB->count_records_sql(
            'SELECT COUNT(ue.id) FROM {user_enrolments} ue JOIN {enrol} e ON e.id = ue.enrolid
              WHERE e.courseid = ? AND e.enrol = ?',
            [$new, 'seatvoucher']
        ));
    }
}
