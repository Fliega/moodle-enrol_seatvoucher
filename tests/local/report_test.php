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
 * Tests for lists and downloads.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\report::class)]
/**
 * Tests for lists and downloads.
 *
 * @covers \enrol_seatvoucher\local\report
 */
final class report_test extends \advanced_testcase {
    /**
     * Test data of the plugin.
     *
     * @return \enrol_seatvoucher_generator
     */
    private function gen(): \enrol_seatvoucher_generator {
        return $this->getDataGenerator()->get_plugin_generator('enrol_seatvoucher');
    }

    /**
     * Status, search and pages of the list of learners.
     */
    public function test_seats(): void {
        global $DB;
        $this->resetAfterTest();
        $courses = [$this->getDataGenerator()->create_course(), $this->getDataGenerator()->create_course()];
        $pool = $this->gen()->create_pool(['courses' => $courses]);
        $names = [['Ann', 'Alder'], ['Ben', 'Birch'], ['Cleo', '100% Cedar']];
        $users = [];
        foreach ($names as [$first, $last]) {
            $user = $this->getDataGenerator()->create_user(['firstname' => $first, 'lastname' => $last]);
            $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $user->id]);
            $users[$first] = $user;
        }
        $this->getDataGenerator()->create_user_course_lastaccess($users['Ann'], $courses[0], time() + 5);
        foreach ($courses as $course) {
            $DB->insert_record('course_completions', (object)[
                'userid' => $users['Ben']->id, 'course' => $course->id, 'timecompleted' => time(),
            ]);
        }
        [$total, $rows] = report::seats((int)$pool->id);
        $this->assertSame(3, $total);
        $rows = array_column($rows, null, 'firstname');
        $this->assertTrue($rows['Ann']->started);
        $this->assertFalse($rows['Ben']->started);
        $this->assertSame([0, 2], [$rows['Ann']->completed, $rows['Ben']->completed]);
        $this->assertSame([(int)$pool->id => 1], report::started([(int)$pool->id]));

        // A percent sign is a character like any other.
        $this->assertSame(1, report::seats((int)$pool->id, '100%')[0]);
        $this->assertSame(1, report::seats((int)$pool->id, 'ben birch')[0]);
        $this->assertSame(0, report::seats((int)$pool->id, 'nobody')[0]);
        [$total, $rows] = report::seats((int)$pool->id, '', 1, 2);
        $this->assertSame([3, 1], [$total, count($rows)]);
    }

    /**
     * One row for each learner and course, only for seats in use.
     */
    public function test_learner_rows(): void {
        global $DB;
        $this->resetAfterTest();
        $courses = [
            $this->getDataGenerator()->create_course(['fullname' => 'A & B']),
            $this->getDataGenerator()->create_course(['fullname' => 'C']),
        ];
        $pool = $this->gen()->create_pool(['courses' => $courses]);
        [$one, $two] = [$this->getDataGenerator()->create_user(), $this->getDataGenerator()->create_user()];
        $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $one->id]);
        $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $two->id]);
        seats::release((int)$pool->id, (int)$two->id, seats::REVOKED);
        $DB->insert_record('course_completions', (object)[
            'userid' => $one->id, 'course' => $courses[0]->id, 'timecompleted' => time(),
        ]);
        $rows = iterator_to_array(report::learner_rows([$pool]), false);
        $this->assertCount(2, $rows);
        $this->assertSame(['A & B', 'C'], array_column($rows, 3));
        $this->assertSame(['Completed', 'Not started'], array_column($rows, 6));
        $this->assertSame($one->email, $rows[0][2]);
        $this->assertNotSame('', $rows[0][8]);
    }

    /**
     * Batches count their codes and uses, the ledger names what happened.
     */
    public function test_batches_and_ledger(): void {
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool();
        $code = $this->gen()->create_code(['poolid' => $pool->id, 'quantity' => 3]);
        $user = $this->getDataGenerator()->create_user();
        codes::redeem($code->code, (int)$user->id);
        [$total, $rows] = report::batches((int)$pool->id, 0, 50);
        $row = reset($rows);
        $this->assertSame([1, 3, 1], [$total, $row->created, $row->used]);
        [$total, $rows] = report::ledger((int)$pool->id, 0, 50);
        $this->assertSame(2, $total);
        $this->assertSame('Seat claimed: Voucher code', report::action(reset($rows)));
        delete_user($user);
        $this->assertSame('Deleted account', report::names([(int)$user->id])[$user->id]);
        $this->assertSame([], report::names([0]));
    }

    /**
     * Names in the CSV file are what people typed, and none of them is calculated by a spreadsheet program.
     */
    public function test_csv_file(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/csvlib.class.php');
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Lifting & carrying']);
        $pool = $this->gen()->create_pool(['courses' => [$course], 'name' => 'Under <30 & over 60']);
        $user = $this->getDataGenerator()->create_user(['lastname' => 'Müller']);
        $DB->set_field('user', 'firstname', '=SUM(1,2)<b>', ['id' => $user->id]);
        $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $user->id]);
        $csv = new \csv_export_writer();
        foreach (report::learner_rows([$pool]) as $row) {
            $csv->add_data($row);
        }
        $cells = str_getcsv(trim($csv->print_csv_data(true)), ',', '"', '\\');
        $this->assertSame('Under <30 & over 60', $cells[0]);
        $this->assertSame("'=SUM(1,2)<b> Müller", $cells[1]);
        $this->assertSame('Lifting & carrying', $cells[3]);
    }
}
