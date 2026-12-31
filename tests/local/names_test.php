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
 * Tests for names.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2027 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\names::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\orgs::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\pools::class)]
/**
 * Tests for names that people have typed.
 *
 * @covers \enrol_seatvoucher\local\names
 * @covers \enrol_seatvoucher\local\orgs
 * @covers \enrol_seatvoucher\local\pools
 */
final class names_test extends \advanced_testcase {
    /**
     * Names as they are typed and as they are shown.
     *
     * @return array[]
     */
    public static function name_provider(): array {
        return [
            'and' => ['Smith & Sons', 'Smith & Sons'],
            'smaller' => ['Under <30 & over 60', 'Under <30 & over 60'],
            'letter after the sign' => ['Bio<Med AG', 'Bio<Med AG'],
            'arrow' => ['A <- B -> C', 'A <- B -> C'],
            'tags' => ['<b>Ann</b> <script>alert(1)</script>', 'Ann alert(1)'],
            'tag and sign' => ['<i>Under</i> <30', 'Under <30'],
        ];
    }

    /**
     * Tags are taken out, everything else stays.
     *
     * @dataProvider name_provider
     * @param string $typed the name as it is stored
     * @param string $shown the name in plain text
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('name_provider')]
    public function test_plain(string $typed, string $shown): void {
        $this->assertSame($shown, names::plain($typed));
    }

    /**
     * Names in two languages are shown in one.
     */
    public function test_languages(): void {
        $this->resetAfterTest();
        filter_set_global_state('multilang', TEXTFILTER_ON);
        filter_set_applies_to_strings('multilang', true);
        $name = '<span lang="en" class="multilang">Hospital <1</span><span lang="de" class="multilang">Spital <1</span>';
        $this->assertSame('Hospital <1', names::plain($name));
    }

    /**
     * A name that consists of tags only would leave an empty link in every list.
     */
    public function test_empty_names(): void {
        $this->resetAfterTest();
        $this->assertArrayHasKey('name', pools::validate(['name' => '<br>', 'total_seats' => 1]));
        $this->assertArrayHasKey('name', orgs::validate(['name' => '<br>', 'code' => 'X']));
        $this->assertSame([], pools::validate(['name' => '<3', 'total_seats' => 1]));
    }

    /**
     * Lists of enrolment methods print the name as HTML.
     */
    public function test_name_of_the_instance(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->get_plugin_generator('enrol_seatvoucher')
            ->create_pool(['courses' => [$course], 'name' => 'Under <30']);
        $instances = array_filter(enrol_get_instances($course->id, false), fn($row) => $row->enrol === 'seatvoucher');
        $this->assertStringContainsString('(Under &lt;30)', enrol_get_plugin('seatvoucher')->get_instance_name(reset($instances)));
    }
}
