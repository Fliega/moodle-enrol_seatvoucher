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
 * Tests for voucher codes.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\codes::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\task\generate_codes_task::class)]
/**
 * Tests for voucher codes.
 *
 * @covers \enrol_seatvoucher\local\codes
 * @covers \enrol_seatvoucher\task\generate_codes_task
 */
final class codes_test extends \advanced_testcase {
    /**
     * Test data of the plugin.
     *
     * @return \enrol_seatvoucher_generator
     */
    private function gen(): \enrol_seatvoucher_generator {
        return $this->getDataGenerator()->get_plugin_generator('enrol_seatvoucher');
    }

    /**
     * Reason of a refusal.
     *
     * @param callable $claim the claim
     * @return string
     */
    private function reason(callable $claim): string {
        try {
            $claim();
        } catch (refusal $e) {
            return $e->reason;
        }
        return '';
    }

    /**
     * Codes are unique, have the prefix and leave out characters that look alike.
     */
    public function test_batch(): void {
        global $DB;
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool();
        $batch = codes::create_batch((int)$pool->id, (object)[
            'name' => 'Ward 3', 'prefix' => ' acme-2026- ', 'quantity' => 120, 'max_uses' => 1,
        ]);
        $codes = $DB->get_fieldset_select('enrol_seatvoucher_codes', 'code', 'batchid = ?', [$batch->id]);
        $this->assertCount(120, array_unique($codes));
        foreach ($codes as $code) {
            $this->assertMatchesRegularExpression('/^ACME-2026-[2-9A-HJ-NP-Z]{4}-[2-9A-HJ-NP-Z]{4}$/', $code);
        }
    }

    /**
     * A large batch is made by the task, also after it was interrupted, and stops when it is revoked.
     */
    public function test_large_batch(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $pool = $this->gen()->create_pool();
        $batch = codes::create_batch((int)$pool->id, (object)['quantity' => 1200, 'max_uses' => 1]);
        $this->assertEquals(0, $DB->count_records('enrol_seatvoucher_codes'));
        $this->runAdhocTasks(\enrol_seatvoucher\task\generate_codes_task::class);
        $this->assertEquals(1200, $DB->count_records('enrol_seatvoucher_codes', ['batchid' => $batch->id]));

        $DB->delete_records_select('enrol_seatvoucher_codes', 'id > (SELECT m FROM (SELECT MIN(id) + 600 AS m
            FROM {enrol_seatvoucher_codes}) x)');
        codes::fill($batch->id);
        $this->assertEquals(1200, $DB->count_records('enrol_seatvoucher_codes'));

        $revoked = codes::create_batch((int)$pool->id, (object)['quantity' => 600, 'max_uses' => 1]);
        codes::revoke_batch($DB->get_record('enrol_seatvoucher_batches', ['id' => $revoked->id]));
        $this->runAdhocTasks(\enrol_seatvoucher\task\generate_codes_task::class);
        $this->assertEquals(0, $DB->count_records('enrol_seatvoucher_codes', ['batchid' => $revoked->id]));
    }

    /**
     * Ways to type a code.
     *
     * @return array[]
     */
    public static function typed_provider(): array {
        return [
            'as printed' => ['ACME-2026-K7QH-9MXT'],
            'small letters and spaces' => ['  acme-2026-k7qh -9mxt '],
            'dash of a word processor' => ["ACME\u{2013}2026\u{2011}K7QH\u{2014}9MXT"],
            'hidden character from a web page' => ["ACME-2026-K7QH-9MXT\u{200B}"],
        ];
    }

    /**
     * All of them are the same code.
     *
     * @dataProvider typed_provider
     * @param string $typed what the person typed
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('typed_provider')]
    public function test_typed_codes(string $typed): void {
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool();
        $this->gen()->create_code(['poolid' => $pool->id, 'code' => 'ACME-2026-K7QH-9MXT']);
        $user = $this->getDataGenerator()->create_user();
        $seat = codes::redeem($typed, (int)$user->id);
        $this->assertEquals('code', $seat->source);
    }

    /**
     * Limits of a code.
     */
    public function test_limits(): void {
        global $DB;
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool(['total_seats' => 10]);
        $users = array_map(fn() => (int)$this->getDataGenerator()->create_user()->id, range(1, 4));

        $twice = $this->gen()->create_code(['poolid' => $pool->id, 'max_uses' => 2]);
        codes::redeem($twice->code, $users[0]);
        codes::redeem($twice->code, $users[1]);
        $this->assertSame('usedcode', $this->reason(fn() => codes::redeem($twice->code, $users[2])));

        $old = $this->gen()->create_code(['poolid' => $pool->id]);
        $DB->set_field('enrol_seatvoucher_codes', 'expires_at', time() - 1, ['id' => $old->id]);
        $this->assertSame('expiredcode', $this->reason(fn() => codes::redeem($old->code, $users[2])));

        $revoked = $this->gen()->create_code(['poolid' => $pool->id]);
        codes::revoke($revoked);
        $this->assertSame('invalidcode', $this->reason(fn() => codes::redeem($revoked->code, $users[2])));

        // No limit but the seats. A second redemption by the same person does not cost a use.
        $open = $this->gen()->create_code(['poolid' => $pool->id, 'max_uses' => 0]);
        codes::redeem($open->code, $users[2]);
        $this->assertSame('already', $this->reason(fn() => codes::redeem($open->code, $users[2])));
        codes::redeem($open->code, $users[3]);
        $this->assertEquals(2, $DB->get_field('enrol_seatvoucher_codes', 'times_used', ['id' => $open->id]));
        $this->assertEquals(4, pools::get((int)$pool->id)->used_seats);
    }

    /**
     * Open codes count as promised seats until they are used, revoked or out of date.
     */
    public function test_open(): void {
        global $DB;
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool(['total_seats' => 20]);
        $this->assertSame(0, codes::open((int)$pool->id));
        $batch = codes::create_batch((int)$pool->id, (object)['quantity' => 3, 'max_uses' => 2]);
        $this->assertSame(6, codes::open((int)$pool->id));
        $rows = array_values($DB->get_records('enrol_seatvoucher_codes', ['batchid' => $batch->id], 'id'));
        codes::redeem($rows[0]->code, (int)$this->getDataGenerator()->create_user()->id);
        $this->assertSame(5, codes::open((int)$pool->id));
        codes::revoke($rows[0]);
        $this->assertSame(4, codes::open((int)$pool->id));
        // Not made yet, but already promised.
        codes::create_batch((int)$pool->id, (object)['quantity' => 600, 'max_uses' => 1]);
        $this->assertSame(604, codes::open((int)$pool->id));
        codes::revoke_batch($DB->get_record('enrol_seatvoucher_batches', ['id' => $batch->id]));
        $this->assertSame(600, codes::open((int)$pool->id));
    }

    /**
     * After ten wrong codes even the right one has to wait, for this person only.
     */
    public function test_guessing_is_limited(): void {
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool();
        $code = $this->gen()->create_code(['poolid' => $pool->id, 'max_uses' => 0]);
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        for ($i = 0; $i < codes::MAX_ATTEMPTS; $i++) {
            $this->assertSame('invalidcode', $this->reason(fn() => codes::redeem("WRONG-$i", (int)$user->id)));
        }
        $this->assertSame('attempts', $this->reason(fn() => codes::redeem($code->code, (int)$user->id)));
        $this->assertSame('', $this->reason(fn() => codes::redeem($code->code, (int)$other->id)));
    }

    /**
     * Wrong values of a batch.
     *
     * @return array[]
     */
    public static function invalid_provider(): array {
        return [
            'no codes' => [['quantity' => 0], 'quantity'],
            'too many' => [['quantity' => codes::MAX_BATCH + 1], 'quantity'],
            'negative uses' => [['quantity' => 1, 'max_uses' => -1], 'max_uses'],
            'formula as prefix' => [['quantity' => 1, 'prefix' => '=1+1'], 'prefix'],
            'past date' => [['quantity' => 1, 'expires_at' => 1000], 'expires_at'],
        ];
    }

    /**
     * They are refused in the form and by the service.
     *
     * @dataProvider invalid_provider
     * @param array $data the values
     * @param string $field field with the message
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalid_provider')]
    public function test_invalid_batch(array $data, string $field): void {
        $this->resetAfterTest();
        $this->assertSame([$field], array_keys(codes::validate($data)));
        $pool = $this->gen()->create_pool();
        $this->expectException(\moodle_exception::class);
        codes::create_batch((int)$pool->id, (object)$data);
    }

    /**
     * A code without a limit promises no seats, and its uses do not make room for more codes than there are seats.
     */
    public function test_open_without_limit(): void {
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool(['total_seats' => 10]);
        $code = $this->gen()->create_code(['poolid' => $pool->id, 'max_uses' => 0]);
        $this->gen()->create_code(['poolid' => $pool->id, 'quantity' => 4]);
        foreach (range(1, 3) as $ignored) {
            codes::redeem($code->code, (int)$this->getDataGenerator()->create_user()->id);
        }
        $this->assertSame(4, codes::open((int)$pool->id));
    }

    /**
     * Signs that no prefix can have are refused, not left out.
     */
    public function test_prefix_with_a_sign(): void {
        $this->assertArrayHasKey('prefix', codes::validate(['quantity' => 1, 'prefix' => 'WARD<3']));
        $this->assertSame([], codes::validate(['quantity' => 1, 'prefix' => ' ward-3 ']));
    }

    /**
     * A right code from a pool that is closed or full costs no use and does not count as a guess.
     */
    public function test_refused_code_stays_valid(): void {
        global $DB;
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool(['total_seats' => 1]);
        $code = $this->gen()->create_code(['poolid' => $pool->id]);
        [$first, $second] = [$this->getDataGenerator()->create_user(), $this->getDataGenerator()->create_user()];
        $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $first->id]);
        for ($i = 0; $i <= codes::MAX_ATTEMPTS; $i++) {
            $this->assertSame('full', $this->reason(fn() => codes::redeem($code->code, (int)$second->id)));
        }
        $DB->set_field('enrol_seatvoucher_orgs', 'status', orgs::SUSPENDED, ['id' => $pool->orgid]);
        seats::release((int)$pool->id, (int)$first->id, seats::REVOKED);
        $this->assertSame('ended', $this->reason(fn() => codes::redeem($code->code, (int)$second->id)));
        $DB->set_field('enrol_seatvoucher_orgs', 'status', orgs::ACTIVE, ['id' => $pool->orgid]);
        $this->assertSame('', $this->reason(fn() => codes::redeem($code->code, (int)$second->id)));
        $this->assertEquals(1, $DB->get_field('enrol_seatvoucher_codes', 'times_used', ['id' => $code->id]));
    }
}
