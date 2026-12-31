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
 * Tests for the privacy provider.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use enrol_seatvoucher\local\codes;
use enrol_seatvoucher\local\invites;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\local\seats;

#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\privacy\provider::class)]
/**
 * Tests for the privacy provider.
 *
 * @covers \enrol_seatvoucher\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * Test data of the plugin.
     *
     * @return \enrol_seatvoucher_generator
     */
    private function gen(): \enrol_seatvoucher_generator {
        return $this->getDataGenerator()->get_plugin_generator('enrol_seatvoucher');
    }

    /**
     * Every described field exists in the table and has a text.
     */
    public function test_metadata(): void {
        global $DB;
        $collection = provider::get_metadata(new collection('enrol_seatvoucher'));
        foreach ($collection->get_collection() as $item) {
            $this->assertTrue(get_string_manager()->string_exists($item->get_summary(), 'enrol_seatvoucher'));
            foreach ($item->get_privacy_fields() ?? [] as $field => $string) {
                $this->assertTrue(get_string_manager()->string_exists($string, 'enrol_seatvoucher'), $string);
                if ($item instanceof \core_privacy\local\metadata\types\database_table) {
                    $this->assertArrayHasKey($field, $DB->get_columns($item->get_name()));
                }
            }
        }
    }

    /**
     * A learner with a seat, a manager who made codes, and somebody who was invited.
     *
     * @return array pool, learner, manager, invited person and course
     */
    private function people(): array {
        $course = $this->getDataGenerator()->create_course();
        $pool = $this->gen()->create_pool(['courses' => [$course], 'groupname' => 'Client']);
        $manager = $this->getDataGenerator()->create_user();
        $this->gen()->create_manager(['orgid' => $pool->orgid, 'userid' => $manager->id]);
        $this->setUser($manager);
        $code = $this->gen()->create_code(['poolid' => $pool->id]);
        invites::create_emails((int)$pool->id, ['ann@mary.example', 'stranger@mary.example']);
        $learner = $this->getDataGenerator()->create_user();
        $this->setUser($learner);
        codes::redeem($code->code, (int)$learner->id);
        $this->setUser(null);
        $invited = $this->getDataGenerator()->create_user(['email' => 'Ann@mary.example']);
        return [$pool, $learner, $manager, $invited, $course];
    }

    /**
     * Contexts with data of the plugin. Moodle itself adds the context of the person, for the chat with oneself.
     *
     * @param \stdClass $user the person
     * @return int[]
     */
    private function contexts(\stdClass $user): array {
        $ids = provider::get_contexts_for_userid((int)$user->id)->get_contextids();
        return array_values(array_diff($ids, [\context_user::instance($user->id)->id]));
    }

    /**
     * Contexts and people.
     */
    public function test_contexts_and_users(): void {
        $this->resetAfterTest();
        [, $learner, $manager, $invited, $course] = $this->people();
        $system = \context_system::instance();
        $context = \context_course::instance($course->id);
        $ids = fn($user) => $this->contexts($user);
        $this->assertEqualsCanonicalizing([$system->id, $context->id], $ids($learner));
        $this->assertEquals([$system->id], $ids($manager));
        $this->assertEquals([$system->id], $ids($invited));
        $this->assertEquals([], $ids($this->getDataGenerator()->create_user()));

        $list = new userlist($system, 'enrol_seatvoucher');
        provider::get_users_in_context($list);
        $this->assertEqualsCanonicalizing([$learner->id, $manager->id, $invited->id], array_diff($list->get_userids(), [
            get_admin()->id,
        ]));
        $list = new userlist($context, 'enrol_seatvoucher');
        provider::get_users_in_context($list);
        $this->assertEquals([$learner->id], $list->get_userids());
    }

    /**
     * Everybody gets their own data and nothing about others.
     */
    public function test_export(): void {
        $this->resetAfterTest();
        [, $learner, $manager, $invited] = $this->people();
        $system = \context_system::instance();
        $root = get_string('pluginname', 'enrol_seatvoucher');
        $expected = [
            'seats' => [$learner],
            'ledger' => [$learner],
            'managers' => [$manager],
            'batches' => [$manager],
            'invites' => [$invited],
        ];
        foreach ([$learner, $manager, $invited] as $user) {
            writer::reset();
            $all = [];
            $contexts = provider::get_contexts_for_userid((int)$user->id)->get_contextids();
            provider::export_user_data(new approved_contextlist($user, 'enrol_seatvoucher', $contexts));
            foreach ($expected as $name => $owners) {
                $data = writer::with_context($system)->get_data([$root, get_string("privacy:path:$name", 'enrol_seatvoucher')]);
                $all[] = $data;
                $this->assertSame(in_array($user, $owners, true), !empty($data->rows), $name);
            }
            $this->assertStringNotContainsString('stranger', json_encode($all));
        }
    }

    /**
     * Deleting a learner frees the seat; the ledger keeps the movement without the person.
     */
    public function test_delete_user(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        [$pool, $learner, $manager, $invited, $course] = $this->people();
        $contexts = provider::get_contexts_for_userid((int)$learner->id)->get_contextids();
        provider::delete_data_for_user(new approved_contextlist($learner, 'enrol_seatvoucher', $contexts));
        $this->assertEquals([], $this->contexts($learner));
        $this->assertFalse(is_enrolled(\context_course::instance($course->id), $learner));
        $this->assertEquals(0, pools::get((int)$pool->id)->used_seats);
        $this->assertEquals(3, $DB->count_records('enrol_seatvoucher_ledger', ['poolid' => $pool->id]));

        $list = new approved_userlist(\context_system::instance(), 'enrol_seatvoucher', [$manager->id, $invited->id]);
        provider::delete_data_for_users($list);
        $this->assertEquals([], $this->contexts($manager));
        $this->assertFalse($DB->record_exists('enrol_seatvoucher_invites', ['email' => 'ann@mary.example']));
        $this->assertTrue($DB->record_exists('enrol_seatvoucher_invites', ['email' => 'stranger@mary.example']));
        $this->assertEquals(1, $DB->count_records('enrol_seatvoucher_codes'));
    }

    /**
     * Deleting everybody.
     */
    public function test_delete_all(): void {
        global $DB;
        $this->resetAfterTest();
        [$pool] = $this->people();
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        foreach (['seats', 'managers', 'invites'] as $table) {
            $this->assertEquals(0, $DB->count_records("enrol_seatvoucher_$table"), $table);
        }
        $this->assertEquals(0, $DB->count_records_select('enrol_seatvoucher_ledger', 'userid > 0 OR actorid > 0'));
        $this->assertEquals([], seats::active_pools((int)$pool->id));
    }
}
