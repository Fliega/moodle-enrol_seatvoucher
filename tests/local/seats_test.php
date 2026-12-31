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
 * Tests for claiming and releasing seats.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

use enrol_seatvoucher\event\pool_exhausted;
use enrol_seatvoucher\event\seat_claimed;
use enrol_seatvoucher\event\seat_reclaimed;

#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\seats::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\ledger::class)]
/**
 * Tests for claiming and releasing seats.
 *
 * @covers \enrol_seatvoucher\local\seats
 * @covers \enrol_seatvoucher\local\ledger
 */
final class seats_test extends \advanced_testcase {
    /**
     * Test data of the plugin.
     *
     * @return \enrol_seatvoucher_generator
     */
    private function gen(): \enrol_seatvoucher_generator {
        return $this->getDataGenerator()->get_plugin_generator('enrol_seatvoucher');
    }

    /**
     * Expects that a claim is refused for one reason and changes nothing.
     *
     * @param string $reason the reason
     * @param callable $claim the claim
     */
    private function assert_refused(string $reason, callable $claim): void {
        global $DB;
        $before = [$DB->count_records('user_enrolments'), $DB->count_records('enrol_seatvoucher_ledger')];
        try {
            $claim();
            $this->fail("The claim should have been refused: $reason");
        } catch (refusal $e) {
            $this->assertSame($reason, $e->reason);
            $this->assertStringNotContainsString('[[', $e->getMessage());
        }
        $this->assertSame($before, [$DB->count_records('user_enrolments'), $DB->count_records('enrol_seatvoucher_ledger')]);
    }

    /**
     * A seat opens every course, with role, group, cohort and end date.
     */
    public function test_claim_enrols_everywhere(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $courses = [$this->getDataGenerator()->create_course(), $this->getDataGenerator()->create_course()];
        $cohort = $this->getDataGenerator()->create_cohort();
        $until = time() + 90 * DAYSECS;
        $pool = $this->gen()->create_pool([
            'courses' => $courses, 'groupname' => 'St. Mary', 'cohortid' => $cohort->id, 'valid_until' => $until,
        ]);
        $user = $this->getDataGenerator()->create_user();
        $messages = $this->redirectMessages();
        $events = $this->redirectEvents();

        $seat = seats::claim((int)$pool->id, (int)$user->id, 'manual');

        foreach ($courses as $course) {
            $context = \context_course::instance($course->id);
            $this->assertTrue(is_enrolled($context, $user, '', true));
            $this->assertSame(['student'], array_values(array_column(get_user_roles($context, $user->id), 'shortname')));
            $group = groups_get_group_by_name($course->id, 'St. Mary');
            $this->assertTrue(groups_is_member($group, $user->id));
            $this->assertEquals($until, $DB->get_field_sql(
                'SELECT ue.timeend FROM {user_enrolments} ue JOIN {enrol} e ON e.id = ue.enrolid WHERE e.courseid = ?',
                [$course->id]
            ));
        }
        $this->assertCount(2, enrol_get_users_courses($user->id, true), 'The courses have to be listed at once');
        $this->assertTrue(cohort_is_member($cohort->id, $user->id));
        $this->assertEquals(1, pools::get((int)$pool->id)->used_seats);
        $this->assertSame([(int)$pool->id], array_values(seats::active_pools((int)$user->id)));

        $claimed = array_values(array_filter($events->get_events(), fn($event) => $event instanceof seat_claimed));
        $this->assertCount(1, $claimed);
        $this->assertEquals($seat->id, $claimed[0]->objectid);
        $this->assertEquals($user->id, $claimed[0]->relateduserid);
        $sent = $messages->get_messages_by_component('enrol_seatvoucher');
        $this->assertCount(1, $sent);
        $this->assertStringContainsString('Safety training', reset($sent)->fullmessage);
    }

    /**
     * The last seat goes to one person, and the managers hear about it once.
     */
    public function test_full_pool(): void {
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $pool = $this->gen()->create_pool(['total_seats' => 1]);
        $manager = $this->getDataGenerator()->create_user();
        $this->gen()->create_manager(['orgid' => $pool->orgid, 'userid' => $manager->id]);
        [$first, $second] = [$this->getDataGenerator()->create_user(), $this->getDataGenerator()->create_user()];
        $events = $this->redirectEvents();
        $messages = $this->redirectMessages();

        seats::claim((int)$pool->id, (int)$first->id, 'manual');
        $this->assertCount(1, array_filter($events->get_events(), fn($event) => $event instanceof pool_exhausted));
        $to = array_column($messages->get_messages_by_component('enrol_seatvoucher'), 'useridto');
        $this->assertEqualsCanonicalizing([$first->id, get_admin()->id, $manager->id], $to);
        $this->assert_refused('full', fn() => seats::claim((int)$pool->id, (int)$second->id, 'manual'));

        // A released seat can be used by the next person.
        $this->assertTrue(seats::release((int)$pool->id, (int)$first->id, seats::REVOKED));
        seats::claim((int)$pool->id, (int)$second->id, 'manual');
        $this->assertEquals(1, pools::get((int)$pool->id)->used_seats);
    }

    /**
     * Reasons why nobody gets a seat.
     */
    public function test_refusals(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $pool = $this->gen()->create_pool();
        $claim = fn() => seats::claim((int)$pool->id, (int)$user->id, 'manual');
        $set = fn($table, $id, $field, $value) => $DB->set_field("enrol_seatvoucher_$table", $field, $value, ['id' => $id]);

        $this->assert_refused('guest', fn() => seats::claim((int)$pool->id, (int)guest_user()->id, 'manual'));
        $set('pools', $pool->id, 'valid_from', time() + DAYSECS);
        $this->assert_refused('notyet', $claim);
        $set('pools', $pool->id, 'valid_from', 0);
        $set('pools', $pool->id, 'valid_until', time() - 1);
        $this->assert_refused('ended', $claim);
        $set('pools', $pool->id, 'valid_until', 0);
        $set('orgs', $pool->orgid, 'status', orgs::SUSPENDED);
        $this->assert_refused('ended', $claim);
        $set('orgs', $pool->orgid, 'status', orgs::ACTIVE);
        $set('orgs', $pool->orgid, 'contract_start', time() + DAYSECS);
        $this->assert_refused('notyet', $claim);
        $set('orgs', $pool->orgid, 'contract_start', 0);
        $set('orgs', $pool->orgid, 'contract_end', time() - 1);
        $this->assert_refused('ended', $claim);
        $set('orgs', $pool->orgid, 'contract_end', 0);
        pools::set_archived((int)$pool->id, true);
        $this->assert_refused('ended', $claim);
        pools::set_archived((int)$pool->id, false);
        $class = \core_plugin_manager::resolve_plugininfo_class('enrol');
        $class::enable_plugin('seatvoucher', 0);
        $this->assert_refused('disabled', $claim);
        $this->gen()->enable();
        $claim();
        $this->assert_refused('already', $claim);

        $empty = $this->gen()->create_pool(['courses' => []]);
        $this->assert_refused('nocourses', fn() => seats::claim((int)$empty->id, (int)$user->id, 'manual'));
    }

    /**
     * Without the capability in one of the courses there is no seat by code.
     */
    public function test_capability_to_claim(): void {
        global $CFG;
        $this->resetAfterTest();
        $courses = [$this->getDataGenerator()->create_course(), $this->getDataGenerator()->create_course()];
        $pool = $this->gen()->create_pool(['courses' => $courses]);
        $code = $this->gen()->create_code(['poolid' => $pool->id]);
        $user = $this->getDataGenerator()->create_user();
        $context = \context_course::instance($courses[1]->id);
        assign_capability('enrol/seatvoucher:claim', CAP_PROHIBIT, $CFG->defaultuserroleid, $context->id);
        $this->assert_refused('notallowed', fn() => codes::redeem($code->code, (int)$user->id));
    }

    /**
     * Release ends access, group and cohort, books the seat back and tells the learner.
     */
    public function test_release(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $course = $this->getDataGenerator()->create_course();
        $cohort = $this->getDataGenerator()->create_cohort();
        $pool = $this->gen()->create_pool(['courses' => [$course], 'groupname' => 'G', 'cohortid' => $cohort->id]);
        $user = $this->getDataGenerator()->create_user();
        $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $user->id]);
        $events = $this->redirectEvents();
        $messages = $this->redirectMessages();

        $this->assertTrue(seats::release((int)$pool->id, (int)$user->id, seats::REVOKED));
        $this->assertFalse(is_enrolled(\context_course::instance($course->id), $user));
        $this->assertFalse(groups_is_member(groups_get_group_by_name($course->id, 'G'), $user->id));
        $this->assertFalse(cohort_is_member($cohort->id, $user->id));
        $this->assertEquals(0, pools::get((int)$pool->id)->used_seats);
        $this->assertCount(1, array_filter($events->get_events(), fn($event) => $event instanceof seat_reclaimed));
        $this->assertCount(1, $messages->get_messages_by_component('enrol_seatvoucher'));
        // A second click changes nothing.
        $this->assertFalse(seats::release((int)$pool->id, (int)$user->id, seats::REVOKED));
        $this->assertEquals([5, -1, 1], array_values($DB->get_fieldset_sql(
            'SELECT delta FROM {enrol_seatvoucher_ledger} WHERE poolid = ? ORDER BY id',
            [$pool->id]
        )));
    }

    /**
     * Somebody who was in the cohort before the seat stays in it afterwards.
     */
    public function test_release_keeps_own_cohort_membership(): void {
        $this->resetAfterTest();
        $cohort = $this->getDataGenerator()->create_cohort();
        $user = $this->getDataGenerator()->create_user();
        cohort_add_member($cohort->id, $user->id);
        $pool = $this->gen()->create_pool(['cohortid' => $cohort->id]);
        $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $user->id]);
        seats::release((int)$pool->id, (int)$user->id, seats::REVOKED);
        $this->assertTrue(cohort_is_member($cohort->id, $user->id));
    }

    /**
     * Two pools with the same course: losing one seat leaves the access of the other.
     */
    public function test_two_pools_with_one_course(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $one = $this->gen()->create_pool(['courses' => [$course], 'groupname' => 'One']);
        $two = $this->gen()->create_pool(['courses' => [$course], 'groupname' => 'Two', 'name' => 'Other']);
        $user = $this->getDataGenerator()->create_user();
        $this->gen()->create_seat(['poolid' => $one->id, 'userid' => $user->id]);
        $this->gen()->create_seat(['poolid' => $two->id, 'userid' => $user->id]);
        seats::release((int)$one->id, (int)$user->id, seats::REVOKED);
        $context = \context_course::instance($course->id);
        $this->assertTrue(is_enrolled($context, $user, '', true));
        $this->assertCount(1, get_user_roles($context, $user->id));
        $this->assertFalse(groups_is_member(groups_get_group_by_name($course->id, 'One'), $user->id));
        $this->assertTrue(groups_is_member(groups_get_group_by_name($course->id, 'Two'), $user->id));
    }

    /**
     * An enrolment that fails costs no seat and no use of the code.
     */
    public function test_failed_enrolment_gives_everything_back(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $pool = $this->gen()->create_pool();
        $code = $this->gen()->create_code(['poolid' => $pool->id]);
        $user = $this->getDataGenerator()->create_user();
        $row = $DB->get_record('enrol_seatvoucher_pool_courses', ['poolid' => $pool->id]);
        $DB->delete_records('enrol', ['id' => $row->enrolid]);
        try {
            codes::redeem($code->code, (int)$user->id);
            $this->fail('The enrolment should have failed');
        } catch (\dml_missing_record_exception $e) {
            $this->assertEquals(0, pools::get((int)$pool->id)->used_seats);
        }
        $this->assertEquals(0, $DB->get_field('enrol_seatvoucher_codes', 'times_used', ['id' => $code->id]));
        $this->assertSame([], seats::active_pools((int)$user->id));
        $this->assertEquals('failed', $DB->get_field('enrol_seatvoucher_ledger', 'action', ['poolid' => $pool->id, 'delta' => 1]));
    }

    /**
     * A deleted account and a deleted course free what they held.
     */
    public function test_deleted_user_and_course(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $courses = [$this->getDataGenerator()->create_course(), $this->getDataGenerator()->create_course()];
        $pool = $this->gen()->create_pool(['courses' => $courses]);
        $user = $this->getDataGenerator()->create_user();
        $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $user->id]);
        $sink = $this->redirectMessages();
        delete_user($user);
        $this->assertEquals(0, pools::get((int)$pool->id)->used_seats);
        $this->assertEquals('userdeleted', $DB->get_field('enrol_seatvoucher_ledger', 'action', ['delta' => 1]));
        $this->assertCount(0, $sink->get_messages());

        delete_course($courses[0], false);
        $this->assertCount(1, pools::courses((int)$pool->id));
    }

    /**
     * A cohort that was deleted in the meantime does not stop the release of a seat.
     */
    public function test_release_after_cohort_was_deleted(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $cohort = $this->getDataGenerator()->create_cohort();
        $pool = $this->gen()->create_pool(['cohortid' => $cohort->id]);
        $user = $this->getDataGenerator()->create_user();
        $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $user->id]);
        cohort_delete_cohort($cohort);
        $this->assertNull(pools::get((int)$pool->id)->cohortid);
        $events = $this->redirectEvents();
        $this->assertTrue(seats::release((int)$pool->id, (int)$user->id, seats::REVOKED));
        $this->assertCount(1, array_filter($events->get_events(), fn($event) => $event instanceof seat_reclaimed));
        $this->assertNull($DB->get_field('enrol_seatvoucher_seats', 'cohortid', ['poolid' => $pool->id]));
    }

    /**
     * Suspended and deleted accounts and the guest get no seat, also not from the staff, and cost nothing.
     */
    public function test_accounts_without_a_seat(): void {
        global $DB;
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool();
        $suspended = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $deleted = $this->getDataGenerator()->create_user();
        delete_user($deleted);
        foreach ([$suspended, $deleted, guest_user()] as $user) {
            try {
                $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $user->id]);
                $this->fail('There should be no seat');
            } catch (\moodle_exception $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
        $this->assertEquals(0, pools::get((int)$pool->id)->used_seats);
        $this->assertFalse($DB->record_exists('enrol_seatvoucher_seats', ['poolid' => $pool->id]));
    }

    /**
     * Somebody is suspended after the claim: the seat stays in use until staff or the client take it back, without a message.
     */
    public function test_suspended_after_the_claim(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $pool = $this->gen()->create_pool(['total_seats' => 1]);
        $user = $this->getDataGenerator()->create_user();
        $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $user->id]);
        $DB->set_field('user', 'suspended', 1, ['id' => $user->id]);
        $next = (int)$this->getDataGenerator()->create_user()->id;
        $this->assert_refused('full', fn() => seats::claim((int)$pool->id, $next, 'manual'));
        $sink = $this->redirectMessages();
        $this->assertTrue(seats::release((int)$pool->id, (int)$user->id, seats::REVOKED));
        $this->assertCount(0, $sink->get_messages());
        seats::claim((int)$pool->id, $next, 'manual');
        $this->assertSame([(int)$pool->id], seats::active_pools($next));
    }

    /**
     * A deleted group is forgotten. New learners get their seat without it.
     */
    public function test_claim_after_group_was_deleted(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $pool = $this->gen()->create_pool(['courses' => [$course], 'groupname' => 'Ward 3']);
        groups_delete_group(groups_get_group_by_name($course->id, 'Ward 3'));
        $user = $this->getDataGenerator()->create_user();
        $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $user->id]);
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $user));
        $this->assertSame([], groups_get_all_groups($course->id, $user->id));
    }
}
