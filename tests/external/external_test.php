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
 * Tests for the web services.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\external;

use core_external\external_api;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\local\refusal;

#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\external\assign_seat::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\external\claim_code::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\external\create_codes::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\external\create_organisation::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\external\create_pool::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\external\get_ledger::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\external\get_organisations::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\external\get_pools::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\external\get_seats::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\external\release_seat::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\external\revoke_code::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\external\update_pool_seats::class)]
/**
 * Tests for the web services.
 *
 * @covers \enrol_seatvoucher\external\assign_seat
 * @covers \enrol_seatvoucher\external\claim_code
 * @covers \enrol_seatvoucher\external\create_codes
 * @covers \enrol_seatvoucher\external\create_organisation
 * @covers \enrol_seatvoucher\external\create_pool
 * @covers \enrol_seatvoucher\external\get_ledger
 * @covers \enrol_seatvoucher\external\get_organisations
 * @covers \enrol_seatvoucher\external\get_pools
 * @covers \enrol_seatvoucher\external\get_seats
 * @covers \enrol_seatvoucher\external\release_seat
 * @covers \enrol_seatvoucher\external\revoke_code
 * @covers \enrol_seatvoucher\external\update_pool_seats
 */
final class external_test extends \advanced_testcase {
    /**
     * Test data of the plugin.
     *
     * @return \enrol_seatvoucher_generator
     */
    private function gen(): \enrol_seatvoucher_generator {
        return $this->getDataGenerator()->get_plugin_generator('enrol_seatvoucher');
    }

    /**
     * Calls a service and cleans the answer as the server does.
     *
     * @param string $name short name of the service
     * @param mixed ...$args the parameters
     * @return array
     */
    private function call(string $name, ...$args): array {
        $class = '\\enrol_seatvoucher\\external\\' . $name;
        return external_api::clean_returnvalue($class::execute_returns(), $class::execute(...$args));
    }

    /**
     * A shop sells seats: organisation, pool, codes, seats, more seats, report.
     */
    public function test_whole_workflow(): void {
        global $DB;
        $this->resetAfterTest();
        $this->gen()->enable();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();

        $org = $this->call('create_organisation', 'Smith & Sons', 'SMITH', 'smith.example');
        $this->assertSame('Smith & Sons', $this->call('get_organisations')[0]['name']);
        $pool = $this->call('create_pool', $org['id'], 'Order 1001', 2, [(int)$course->id]);
        $this->assertCount(1, pools::courses($pool['id']));
        $codes = $this->call('create_codes', $pool['id'], 2, 1, 'SMITH');
        $this->assertCount(2, $codes['codes']);

        $this->call('assign_seat', $pool['id'], (int)$user->id);
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $user));
        $seats = $this->call('get_seats', $pool['id']);
        $this->assertStringContainsString($user->email, json_encode($seats));
        $this->call('update_pool_seats', $pool['id'], 10);
        $listed = $this->call('get_pools', $org['id']);
        $this->assertStringContainsString('10', json_encode($listed));
        $this->call('release_seat', $pool['id'], (int)$user->id);
        $this->assertFalse(is_enrolled(\context_course::instance($course->id), $user));

        $ledger = $this->call('get_ledger', $pool['id']);
        $this->assertSame(['opened', 'claimed', 'adjusted', 'revoked'], array_column($ledger, 'action'));
        $this->assertSame(10, end($ledger)['balance']);
        $this->assertCount(1, $this->call('get_ledger', $pool['id'], $ledger[2]['id']));

        $this->call('revoke_code', $codes['codes'][0]['code']);
        $this->assertEquals(2, $DB->get_field('enrol_seatvoucher_codes', 'status', ['id' => $codes['codes'][0]['id']]));
        $this->setUser($user);
        $this->call('claim_code', $codes['codes'][1]['code']);
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $user));
    }

    /**
     * Services that need rights in the administration.
     *
     * @return array[]
     */
    public static function protected_provider(): array {
        return [
            ['get_pools', fn($pool, $user, $course) => []],
            ['get_organisations', fn($pool, $user, $course) => []],
            ['create_organisation', fn($pool, $user, $course) => ['X', 'X']],
            ['create_pool', fn($pool, $user, $course) => [$pool->orgid, 'X', 1, [(int)$course->id]]],
            ['update_pool_seats', fn($pool, $user, $course) => [$pool->id, 100]],
            ['create_codes', fn($pool, $user, $course) => [$pool->id, 1]],
            ['get_seats', fn($pool, $user, $course) => [$pool->id]],
            ['get_ledger', fn($pool, $user, $course) => [$pool->id]],
            ['assign_seat', fn($pool, $user, $course) => [$pool->id, (int)$user->id]],
            ['release_seat', fn($pool, $user, $course) => [$pool->id, (int)$user->id]],
        ];
    }

    /**
     * A training manager and learners cannot use them, not even for the own client.
     *
     * @dataProvider protected_provider
     * @param string $name short name of the service
     * @param callable $args makes the parameters
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('protected_provider')]
    public function test_no_access(string $name, callable $args): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $pool = $this->gen()->create_pool(['courses' => [$course]]);
        $manager = $this->getDataGenerator()->create_user();
        $this->gen()->create_manager(['orgid' => $pool->orgid, 'userid' => $manager->id, 'revoke' => 1]);
        $this->setUser($manager);
        $this->expectException(\moodle_exception::class);
        $this->call($name, ...array_map(
            fn($value) => is_numeric($value) ? (int)$value : $value,
            $args($pool, $manager, $course)
        ));
    }

    /**
     * Codes of others look like unknown codes.
     */
    public function test_nothing_leaks(): void {
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool();
        $code = $this->gen()->create_code(['poolid' => $pool->id]);
        $this->setUser($this->getDataGenerator()->create_user());
        $messages = [];
        foreach ([$code->code, 'NOT-A-CODE'] as $text) {
            try {
                $this->call('revoke_code', $text);
            } catch (\moodle_exception $e) {
                $messages[] = $e->getMessage();
            }
        }
        $this->assertCount(2, $messages);
        $this->assertSame($messages[0], $messages[1]);
        $this->expectException(refusal::class);
        $this->call('claim_code', 'NOT-A-CODE');
    }

    /**
     * Names keep signs such as "<", and a wrong short code is refused, not cut.
     */
    public function test_names_with_signs(): void {
        $this->resetAfterTest();
        $this->gen()->enable();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $org = $this->call('create_organisation', 'Bio<Med AG & Co', 'BIOMED');
        $this->assertSame('Bio<Med AG & Co', $this->call('get_organisations')[0]['name']);
        $pool = $this->call('create_pool', $org['id'], 'Under <30', 2, [(int)$course->id]);
        $this->assertSame('Under <30', $this->call('get_pools')[0]['name']);
        $this->call('create_codes', $pool['id'], 1, 1, '', 0, 'Order <17>');
        $this->assertSame('Order <17>', current(\enrol_seatvoucher\local\report::batches($pool['id'], 0, 5)[1])->name);
        $this->expectException(\moodle_exception::class);
        $this->call('create_organisation', 'Other', 'BIO<MED');
    }

    /**
     * Somebody with rights in one category works with the pools there and with no other.
     */
    public function test_category_manager(): void {
        global $DB;
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();
        $inside = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $own = $this->gen()->create_pool(['courses' => [$inside], 'name' => 'Own']);
        $foreign = $this->gen()->create_pool(['name' => 'Foreign']);
        $learner = (int)$this->getDataGenerator()->create_user()->id;
        $manager = $this->getDataGenerator()->create_user();
        role_assign(
            $DB->get_field('role', 'id', ['shortname' => 'manager']),
            $manager->id,
            \context_coursecat::instance($category->id)
        );
        $this->setUser($manager);
        $this->assertSame(['Own'], array_column($this->call('get_pools'), 'name'));
        $this->call('assign_seat', (int)$own->id, $learner);
        $this->assertSame(1, $this->call('get_seats', (int)$own->id)['total']);
        $calls = [
            ['assign_seat', $learner], ['release_seat', $learner], ['get_seats', null], ['get_ledger', null], ['create_codes', 1],
            ['update_pool_seats', 9],
        ];
        foreach ($calls as [$name, $value]) {
            try {
                $this->call($name, (int)$foreign->id, ...($value === null ? [] : [$value]));
                $this->fail("$name should be refused");
            } catch (\required_capability_exception $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }
}
