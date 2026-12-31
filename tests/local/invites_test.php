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
 * Tests for invitations.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\invites::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\notifier::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\task\send_invites_task::class)]
/**
 * Tests for invitations.
 *
 * @covers \enrol_seatvoucher\local\invites
 * @covers \enrol_seatvoucher\local\notifier
 * @covers \enrol_seatvoucher\task\send_invites_task
 */
final class invites_test extends \advanced_testcase {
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
     * @param callable $call the call
     * @return string
     */
    private function reason(callable $call): string {
        try {
            $call();
        } catch (refusal $e) {
            return $e->reason;
        }
        return '';
    }

    /**
     * Address lists as people paste them.
     */
    public function test_parse_addresses(): void {
        [$good, $bad] = invites::parse_addresses("Ann@Mary.example, <ben@mary.example>;ben@mary.example\n\nnot-an-address");
        $this->assertSame(['ann@mary.example', 'ben@mary.example'], $good);
        $this->assertSame(['not-an-address'], $bad);
    }

    /**
     * From the order to the seat. The database never holds the secret.
     */
    public function test_email_invitation(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $org = $this->gen()->create_org(['name' => 'Smith & Sons', 'code' => 'SMITH']);
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Lifting & carrying']);
        $pool = $this->gen()->create_pool(['orgid' => $org->id, 'courses' => [$course]]);
        $this->assertSame(1, invites::create_emails((int)$pool->id, ['ann@mary.example']));
        // The same address again while the first is open.
        $this->assertSame(0, invites::create_emails((int)$pool->id, ['ann@mary.example']));

        $sink = $this->redirectEmails();
        $this->runAdhocTasks(\enrol_seatvoucher\task\send_invites_task::class);
        $emails = $sink->get_messages();
        $this->assertCount(1, $emails);
        $this->assertSame('ann@mary.example', $emails[0]->to);
        $this->assertStringContainsString('Smith & Sons', $emails[0]->subject);
        $body = quoted_printable_decode($emails[0]->body);
        $this->assertStringContainsString('- Lifting & carrying', $body);
        $this->assertStringContainsString('Lifting &amp; carrying', $body);
        $this->assertStringNotContainsString('&amp;amp;', $body);
        $this->assertSame(1, preg_match('/join\.php\?token=([0-9a-f]{48})/', $body, $matches));
        $token = $matches[1];
        $row = $DB->get_record('enrol_seatvoucher_invites', []);
        $this->assertStringNotContainsString($token, json_encode($row));

        $wrong = $this->getDataGenerator()->create_user(['email' => 'eve@other.example']);
        $this->assertSame('otheraddress', $this->reason(fn() => invites::find($token, $wrong)));
        $ann = $this->getDataGenerator()->create_user(['email' => 'Ann@mary.example']);
        $invite = invites::find($token, $ann);
        $seat = seats::claim((int)$pool->id, (int)$ann->id, 'invite', (int)$invite->id);
        $this->assertEquals($invite->id, $seat->inviteid);
        $this->assertSame('already', $this->reason(fn() => invites::find($token, $ann)));
    }

    /**
     * A link for several people, its end and a wrong one.
     */
    public function test_shared_link(): void {
        global $DB;
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool();
        $token = invites::create_link((int)$pool->id, 2)->get_param('token');
        $user = $this->getDataGenerator()->create_user();
        $invite = invites::find($token, $user);
        $this->assertEquals(2, $invite->max_uses);
        $this->assertSame('invalidinvite', $this->reason(fn() => invites::find(strrev($token) . 'x', $user)));
        $DB->set_field('enrol_seatvoucher_invites', 'expires_at', time() - 1, ['id' => $invite->id]);
        $this->assertSame('expiredinvite', $this->reason(fn() => invites::find($token, $user)));
        $DB->set_field('enrol_seatvoucher_invites', 'expires_at', time() + 100, ['id' => $invite->id]);
        invites::revoke($invite);
        $this->assertSame('invalidinvite', $this->reason(fn() => invites::find($token, $user)));
    }

    /**
     * Free seats, open invitations and the daily limit bound the number of emails.
     */
    public function test_check_number(): void {
        global $DB;
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool(['total_seats' => 3]);
        $this->assertNull(invites::check_number($pool, 3));
        $this->assertStringContainsString('3', (string)invites::check_number($pool, 4));
        invites::create_link((int)$pool->id, 2);
        $this->assertSame(2, invites::open((int)$pool->id));
        $this->assertNotNull(invites::check_number($pool, 2));
        $DB->set_field('enrol_seatvoucher_pools', 'total_seats', 5000);
        $this->assertNotNull(invites::check_number(pools::get((int)$pool->id), invites::MAX_DAILY));
    }

    /**
     * Addresses of people who never answered are not kept.
     */
    public function test_delete_old(): void {
        global $DB;
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool();
        invites::create_emails((int)$pool->id, ['old@mary.example', 'new@mary.example']);
        $DB->set_field('enrol_seatvoucher_invites', 'expires_at', time() - 31 * DAYSECS, ['email' => 'old@mary.example']);
        invites::delete_old();
        $this->assertSame(['new@mary.example'], $DB->get_fieldset_select('enrol_seatvoucher_invites', 'email', '1 = 1'));
    }

    /**
     * A closed pool sends nothing.
     */
    public function test_closed_pool_sends_nothing(): void {
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool();
        invites::create_emails((int)$pool->id, ['ann@mary.example']);
        pools::set_archived((int)$pool->id, true);
        $sink = $this->redirectEmails();
        $this->runAdhocTasks(\enrol_seatvoucher\task\send_invites_task::class);
        $this->assertCount(0, $sink->get_messages());
    }

    /**
     * Each threshold is used once, and a longer pool starts again.
     */
    public function test_expiry_notices(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $pool = $this->gen()->create_pool(['valid_until' => time() + 20 * DAYSECS]);
        $this->gen()->create_pool(['valid_until' => time() + 60 * DAYSECS, 'name' => 'Later']);
        $sink = $this->redirectMessages();
        $this->assertSame(1, notifier::send_expiry_notices());
        $this->assertSame(0, notifier::send_expiry_notices());
        $DB->set_field('enrol_seatvoucher_pools', 'valid_until', time() + 5 * DAYSECS, ['id' => $pool->id]);
        $this->assertSame(1, notifier::send_expiry_notices());
        $this->assertCount(2, $sink->get_messages());
        pools::save((object)['id' => $pool->id, 'valid_until' => time() + 25 * DAYSECS]);
        $this->assertSame(1, notifier::send_expiry_notices());
        set_config('noticedays', '', 'enrol_seatvoucher');
        $this->assertSame(0, notifier::send_expiry_notices());
    }

    /**
     * Somebody adds one name to a list and sends all of it again: only people without an invitation or a seat are invited.
     */
    public function test_same_list_again(): void {
        global $DB;
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool(['total_seats' => 5]);
        $seated = $this->getDataGenerator()->create_user(['email' => 'Ben@Mary.example']);
        $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $seated->id]);
        invites::create_emails((int)$pool->id, ['ann@mary.example']);
        $list = ['ann@mary.example', 'ben@mary.example', 'cleo@mary.example'];
        $this->assertSame(['cleo@mary.example'], invites::missing((int)$pool->id, $list));
        $this->assertSame(1, invites::create_emails((int)$pool->id, $list));
        $this->assertSame(2, $DB->count_records('enrol_seatvoucher_invites'));
        // The seat in one pool is no reason to leave the person out in another.
        $other = $this->gen()->create_pool();
        $this->assertSame(3, invites::create_emails((int)$other->id, $list));
        // Whoever lost the seat can be invited again.
        seats::release((int)$pool->id, (int)$seated->id, seats::REVOKED);
        $this->assertSame(['ben@mary.example'], invites::missing((int)$pool->id, $list));
    }

    /**
     * A link for 1,500 people is one invitation. The daily limit is there against bulk mail.
     */
    public function test_link_for_many(): void {
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool(['total_seats' => 3000]);
        $this->assertNull(invites::check_number($pool, 1500, true));
        $this->assertStringContainsString('24 hours', (string)invites::check_number($pool, 1500));
        $this->assertNotNull(invites::check_number($pool, 3001, true));
    }

    /**
     * Invitations that were waiting when a pool was archived leave after it was opened again.
     */
    public function test_reopened_pool(): void {
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $pool = $this->gen()->create_pool();
        invites::create_emails((int)$pool->id, ['ann@mary.example']);
        pools::set_archived((int)$pool->id, true);
        $sink = $this->redirectEmails();
        $this->runAdhocTasks(\enrol_seatvoucher\task\send_invites_task::class);
        $this->assertCount(0, $sink->get_messages());
        pools::set_archived((int)$pool->id, false);
        $this->runAdhocTasks(\enrol_seatvoucher\task\send_invites_task::class);
        $this->assertCount(1, $sink->get_messages());
    }

    /**
     * The link of an email is opened again: its owner hears that the seat is there, anybody else that the link is used.
     */
    public function test_link_opened_again(): void {
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool();
        $token = invites::create_link((int)$pool->id, 1)->get_param('token');
        [$ann, $ben] = [$this->getDataGenerator()->create_user(), $this->getDataGenerator()->create_user()];
        seats::claim((int)$pool->id, (int)$ann->id, 'invite', (int)invites::find($token, $ann)->id);
        $this->assertSame('already', $this->reason(fn() => invites::find($token, $ann)));
        $this->assertSame('usedinvite', $this->reason(fn() => invites::find($token, $ben)));
        seats::release((int)$pool->id, (int)$ann->id, seats::REVOKED);
        $this->assertSame('usedinvite', $this->reason(fn() => invites::find($token, $ann)));
    }

    /**
     * The address of a deleted account goes too, also where an earlier version has left it.
     */
    public function test_address_of_deleted_account(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $pool = $this->gen()->create_pool();
        $invited = function (string $email) use ($pool, $DB): \stdClass {
            $user = $this->getDataGenerator()->create_user(['email' => $email]);
            invites::create_emails((int)$pool->id, [\core_text::strtolower($email)]);
            $id = (int)$DB->get_field('enrol_seatvoucher_invites', 'MAX(id)', []);
            $DB->set_field('enrol_seatvoucher_invites', 'status', invites::ACTIVE, ['id' => $id]);
            seats::claim((int)$pool->id, (int)$user->id, 'invite', $id);
            return $user;
        };
        [$ann, $ben, $cleo] = array_map($invited, ['Ann@mary.example', 'ben@mary.example', 'cleo@mary.example']);
        delete_user($ann);
        $left = fn() => $DB->get_fieldset_select('enrol_seatvoucher_invites', 'email', '1 = 1 ORDER BY email');
        $this->assertSame(['ben@mary.example', 'cleo@mary.example'], $left());
        // As if the account had been deleted before the plugin looked after this.
        $DB->update_record('user', (object)['id' => $ben->id, 'deleted' => 1, 'email' => md5('ben')]);
        invites::delete_old();
        $this->assertSame(['cleo@mary.example'], $left());
        // Two accounts with one address: the second one still needs it.
        $this->getDataGenerator()->create_user(['email' => 'cleo@mary.example']);
        delete_user($cleo);
        $this->assertSame(['cleo@mary.example'], $left());
    }
}
