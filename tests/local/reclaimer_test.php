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
 * Tests for taking back unused seats.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\reclaimer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\task\reclaim_inactive_seats_task::class)]
/**
 * Tests for taking back unused seats.
 *
 * @covers \enrol_seatvoucher\local\reclaimer
 * @covers \enrol_seatvoucher\task\reclaim_inactive_seats_task
 */
final class reclaimer_test extends \advanced_testcase {
    /**
     * Test data of the plugin.
     *
     * @return \enrol_seatvoucher_generator
     */
    private function gen(): \enrol_seatvoucher_generator {
        return $this->getDataGenerator()->get_plugin_generator('enrol_seatvoucher');
    }

    /**
     * Creates a seat that was claimed some days ago.
     *
     * @param \stdClass $pool the pool
     * @param int $days days since the claim
     * @return \stdClass the learner
     */
    private function old_seat(\stdClass $pool, int $days): \stdClass {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        $seat = $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $user->id]);
        $DB->set_field('enrol_seatvoucher_seats', 'timeclaimed', time() - $days * DAYSECS, ['id' => $seat->id]);
        return $user;
    }

    /**
     * Only people who never opened a course after the claim lose the seat.
     */
    public function test_run(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $course = $this->getDataGenerator()->create_course(['startdate' => time() - 100 * DAYSECS]);
        $pool = $this->gen()->create_pool(['courses' => [$course], 'reclaim_inactive_days' => 14]);
        $unused = $this->old_seat($pool, 20);
        $fresh = $this->old_seat($pool, 10);
        $active = $this->old_seat($pool, 20);
        $earlier = $this->old_seat($pool, 20);
        $this->getDataGenerator()->create_user_course_lastaccess($active, $course, time() - 15 * DAYSECS);
        // This person knew the course from before and never came back after the claim.
        $this->getDataGenerator()->create_user_course_lastaccess($earlier, $course, time() - 50 * DAYSECS);
        $sink = $this->redirectMessages();

        ob_start();
        (new \enrol_seatvoucher\task\reclaim_inactive_seats_task())->execute();
        ob_end_clean();

        $holds = fn($user) => (bool)seats::active_pools((int)$user->id);
        $this->assertSame([false, true, true, false], array_map($holds, [$unused, $fresh, $active, $earlier]));
        $this->assertEquals(2, pools::get((int)$pool->id)->used_seats);
        $this->assertEqualsCanonicalizing([$unused->id, $earlier->id], array_column($sink->get_messages(), 'useridto'));
        $this->assertGreaterThan(0, $DB->get_field('enrol_seatvoucher_seats', 'timestarted', ['userid' => $active->id]));
    }

    /**
     * Whoever has started keeps the seat, even if Moodle forgets the access.
     */
    public function test_started_once(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['startdate' => time() - 100 * DAYSECS]);
        $pool = $this->gen()->create_pool(['courses' => [$course], 'reclaim_inactive_days' => 14]);
        $user = $this->old_seat($pool, 20);
        $this->getDataGenerator()->create_user_course_lastaccess($user, $course, time() - 15 * DAYSECS);
        $this->assertSame(0, reclaimer::run());
        $DB->delete_records('user_lastaccess', ['userid' => $user->id]);
        $this->assertSame(0, reclaimer::run());
        $this->assertNotEmpty(seats::active_pools((int)$user->id));
    }

    /**
     * Nobody loses a seat while no course can be opened, or where the rule is off.
     */
    public function test_nothing_to_open(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['startdate' => time() + 5 * DAYSECS]);
        $pool = $this->gen()->create_pool(['courses' => [$course], 'reclaim_inactive_days' => 14]);
        $this->old_seat($pool, 20);
        $this->assertSame(0, reclaimer::run());
        $DB->set_field('course', 'startdate', time() - 100 * DAYSECS, ['id' => $course->id]);
        $DB->set_field('course', 'visible', 0, ['id' => $course->id]);
        $this->assertSame(0, reclaimer::run());
        $DB->set_field('course', 'visible', 1, ['id' => $course->id]);
        pools::save((object)['id' => $pool->id, 'reclaim_inactive_days' => 0]);
        $this->assertSame(0, reclaimer::run());
        pools::save((object)['id' => $pool->id, 'reclaim_inactive_days' => 14]);
        $this->assertSame(1, reclaimer::run());
    }

    /**
     * One night is enough for everybody, also after the cohort of the pool was deleted.
     */
    public function test_run_after_cohort_was_deleted(): void {
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $cohort = $this->getDataGenerator()->create_cohort();
        $course = $this->getDataGenerator()->create_course(['startdate' => time() - 100 * DAYSECS]);
        $pool = $this->gen()->create_pool([
            'courses' => [$course], 'reclaim_inactive_days' => 14, 'cohortid' => $cohort->id,
        ]);
        $this->old_seat($pool, 20);
        $this->old_seat($pool, 20);
        cohort_delete_cohort($cohort);
        $this->assertSame(2, reclaimer::run());
        $this->assertEquals(0, pools::get((int)$pool->id)->used_seats);
    }
}
