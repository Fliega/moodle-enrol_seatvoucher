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
 * Tests for pools and organisations.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

use enrol_seatvoucher\task\sync_pool_task;

#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\pools::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\orgs::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\course_access::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\managers::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\refusal::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\task\sync_pool_task::class)]
/**
 * Tests for pools and organisations.
 *
 * @covers \enrol_seatvoucher\local\pools
 * @covers \enrol_seatvoucher\local\orgs
 * @covers \enrol_seatvoucher\local\course_access
 * @covers \enrol_seatvoucher\local\managers
 * @covers \enrol_seatvoucher\local\refusal
 * @covers \enrol_seatvoucher\task\sync_pool_task
 */
final class pools_test extends \advanced_testcase {
    /**
     * Test data of the plugin.
     *
     * @return \enrol_seatvoucher_generator
     */
    private function gen(): \enrol_seatvoucher_generator {
        return $this->getDataGenerator()->get_plugin_generator('enrol_seatvoucher');
    }

    /**
     * Every change of the number of seats is in the ledger, and the pool cannot get smaller than its use.
     */
    public function test_change_seats(): void {
        global $DB;
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool(['total_seats' => 2]);
        foreach ([1, 2] as $unused) {
            $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $this->getDataGenerator()->create_user()->id]);
        }
        pools::save((object)['id' => $pool->id, 'total_seats' => 10]);
        $rows = $DB->get_records('enrol_seatvoucher_ledger', ['poolid' => $pool->id], 'id', 'id, action, delta, balance');
        $this->assertEquals(['opened', 'claimed', 'claimed', 'adjusted'], array_values(array_column($rows, 'action')));
        $this->assertEquals([2, 1, 0, 8], array_values(array_column($rows, 'balance')));
        $this->expectException(\moodle_exception::class);
        pools::save((object)['id' => $pool->id, 'total_seats' => 1]);
    }

    /**
     * A new course, a new end date and another cohort reach the learners through the task.
     */
    public function test_sync(): void {
        global $DB;
        $this->resetAfterTest();
        $old = $this->getDataGenerator()->create_cohort();
        $new = $this->getDataGenerator()->create_cohort();
        $pool = $this->gen()->create_pool(['cohortid' => $old->id]);
        $user = $this->getDataGenerator()->create_user();
        $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $user->id]);
        $course = $this->getDataGenerator()->create_course();
        $role = $DB->get_field('role', 'id', ['shortname' => 'student']);
        pools::add_course((int)$pool->id, (int)$course->id, (int)$role);
        $until = time() + 10 * DAYSECS;
        pools::save((object)['id' => $pool->id, 'valid_until' => $until, 'cohortid' => $new->id]);
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(sync_pool_task::class));
        $this->runAdhocTasks(sync_pool_task::class);

        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $user, '', true));
        $this->assertEquals(2, $DB->count_records('user_enrolments', ['userid' => $user->id, 'timeend' => $until]));
        $this->assertFalse(cohort_is_member($old->id, $user->id));
        $this->assertTrue(cohort_is_member($new->id, $user->id));

        // The first course leaves the pool again. The seat and the second course stay.
        $rows = array_values($DB->get_records('enrol_seatvoucher_pool_courses', ['poolid' => $pool->id], 'id'));
        pools::remove_course((int)$rows[0]->id);
        $this->assertCount(1, pools::courses((int)$pool->id));
        $this->runAdhocTasks(sync_pool_task::class);
        $this->assertFalse(is_enrolled(\context_course::instance($rows[0]->courseid), $user));
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $user, '', true));
        $this->assertFalse($DB->record_exists('enrol', ['id' => $rows[0]->enrolid]));
        $this->assertEquals(1, pools::get((int)$pool->id)->used_seats);
    }

    /**
     * Existing groups with the same name are used.
     */
    public function test_group_is_reused(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $group = $this->getDataGenerator()->create_group(['courseid' => $course->id, 'name' => 'A & B']);
        $pool = $this->gen()->create_pool(['courses' => [$course], 'groupname' => ' A & B ']);
        $courses = pools::courses((int)$pool->id);
        $this->assertEquals($group->id, reset($courses)->groupid);
        $this->assertCount(1, groups_get_all_groups($course->id));
    }

    /**
     * Used pools stay for the records, unused ones leave nothing behind.
     */
    public function test_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $unused = $this->gen()->create_pool();
        $this->gen()->create_code(['poolid' => $unused->id]);
        invites::create_link((int)$unused->id, 1);
        pools::delete((int)$unused->id);
        foreach (['pools', 'pool_courses', 'codes', 'batches', 'invites', 'ledger'] as $table) {
            $this->assertEquals(0, $DB->count_records('enrol_seatvoucher_' . $table), $table);
        }
        $this->assertFalse($DB->record_exists('enrol', ['enrol' => 'seatvoucher']));

        $used = $this->gen()->create_pool();
        $user = $this->getDataGenerator()->create_user();
        $this->gen()->create_seat(['poolid' => $used->id, 'userid' => $user->id]);
        seats::release((int)$used->id, (int)$user->id, seats::REVOKED);
        $this->assertFalse(pools::can_delete((int)$used->id));
        $this->expectExceptionMessage(get_string('error_poolused', 'enrol_seatvoucher'));
        pools::delete((int)$used->id);
    }

    /**
     * A course is in a pool only once, and the front page never.
     */
    public function test_wrong_courses(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $pool = $this->gen()->create_pool(['courses' => [$course]]);
        $role = (int)$DB->get_field('role', 'id', ['shortname' => 'student']);
        foreach ([(int)$course->id, (int)SITEID] as $id) {
            try {
                pools::add_course((int)$pool->id, $id, $role);
                $this->fail('The course should be refused');
            } catch (\moodle_exception $e) {
                $this->assertCount(1, pools::courses((int)$pool->id));
            }
        }
    }

    /**
     * Only roles that the person may give in the course, and only own courses.
     */
    public function test_course_problems(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $student = (int)$DB->get_field('role', 'id', ['shortname' => 'student']);
        $manager = (int)$DB->get_field('role', 'id', ['shortname' => 'manager']);
        $this->setAdminUser();
        $this->assertNull(course_access::problem((int)$course->id, $student, 'Group'));
        $this->assertNotNull(course_access::problem((int)$course->id, 999999, ''));
        $this->assertNotNull(course_access::problem(999999, $student, ''));
        // A teacher has no right to sell seats, and nobody can hand out a role above the own one.
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        $this->assertNotNull(course_access::problem((int)$course->id, $student, ''));
        assign_capability('enrol/seatvoucher:managepools', CAP_ALLOW, $DB->get_field('role', 'id', [
            'shortname' => 'editingteacher',
        ]), \context_course::instance($course->id));
        $this->assertNull(course_access::problem((int)$course->id, $student, ''));
        $this->assertNotNull(course_access::problem((int)$course->id, $manager, ''));
    }

    /**
     * Rules for organisations.
     */
    public function test_organisations(): void {
        global $DB;
        $this->resetAfterTest();
        $org = $this->gen()->create_org(['name' => ' St. Mary ', 'code' => 'mary', 'allowed_domains' => 'Mary.example']);
        $this->assertSame(['St. Mary', 'MARY', 'mary.example'], [$org->name, $org->code, $org->allowed_domains]);
        $this->assertSame(['name', 'code'], array_keys(orgs::validate(['name' => ' ', 'code' => 'Mary'])));
        $this->assertSame([], orgs::validate((array)$org, (int)$org->id));
        orgs::save((object)['id' => $org->id, 'status' => orgs::SUSPENDED]);
        $this->assertSame('mary.example', orgs::get((int)$org->id)->allowed_domains);

        $manager = $this->getDataGenerator()->create_user();
        $this->gen()->create_manager(['orgid' => $org->id, 'userid' => $manager->id]);
        $this->assertTrue(managers::is_any((int)$manager->id));
        orgs::delete((int)$org->id);
        $this->assertFalse(managers::is_any((int)$manager->id));
        $this->assertEquals(0, $DB->count_records('enrol_seatvoucher_managers'));

        $pool = $this->gen()->create_pool();
        $this->expectException(\moodle_exception::class);
        orgs::delete((int)$pool->orgid);
    }

    /**
     * Staff read why a pool gives no seats, and are not told to ask their training manager.
     */
    public function test_closed_for_staff(): void {
        $this->resetAfterTest();
        $pool = $this->getDataGenerator()->get_plugin_generator('enrol_seatvoucher')->create_pool();
        $org = orgs::get((int)$pool->orgid);
        $this->assertNull(pools::closed($pool, $org));

        $pool->valid_until = time() - 1;
        $closed = pools::closed($pool, $org);
        $this->assertSame('ended', $closed->reason);
        $this->assertStringContainsString('training manager', $closed->getMessage());
        $this->assertStringNotContainsString('training manager', $closed->staff_text());

        $pool->valid_until = 0;
        $pool->valid_from = time() + DAYSECS;
        $this->assertStringStartsWith('No new seats before', pools::closed($pool, $org)->staff_text());
        // A reason without a text of its own keeps the normal one.
        $this->assertSame((new refusal('full'))->getMessage(), (new refusal('full'))->staff_text());
    }

    /**
     * A course is removed by mistake and added again before the task has run. Nobody loses the enrolment.
     */
    public function test_removed_course_comes_back(): void {
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $courses = [$this->getDataGenerator()->create_course(), $this->getDataGenerator()->create_course()];
        $pool = $this->gen()->create_pool(['courses' => $courses]);
        $early = $this->getDataGenerator()->create_user();
        $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $early->id]);
        $row = array_column(pools::courses((int)$pool->id), null, 'courseid')[$courses[0]->id];
        pools::remove_course((int)$row->id);
        $this->assertCount(1, pools::courses((int)$pool->id));
        // This person takes a seat in between and gets the course from the task.
        $late = $this->getDataGenerator()->create_user();
        $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $late->id]);
        $this->assertEquals($row->id, pools::add_course((int)$pool->id, (int)$courses[0]->id, (int)$row->roleid));
        $this->runAdhocTasks(\enrol_seatvoucher\task\sync_pool_task::class);
        $this->assertCount(2, pools::courses((int)$pool->id));
        foreach ([$early, $late] as $user) {
            $this->assertTrue(is_enrolled(\context_course::instance($courses[0]->id), $user));
        }
    }
}
