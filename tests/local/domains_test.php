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
 * Tests for seats by email domain.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\domains::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\observer::class)]
/**
 * Tests for seats by email domain.
 *
 * @covers \enrol_seatvoucher\local\domains
 * @covers \enrol_seatvoucher\observer
 */
final class domains_test extends \advanced_testcase {
    /**
     * Test data of the plugin.
     *
     * @return \enrol_seatvoucher_generator
     */
    private function gen(): \enrol_seatvoucher_generator {
        return $this->getDataGenerator()->get_plugin_generator('enrol_seatvoucher');
    }

    /**
     * Lists are cleaned, and domains that nobody can own are refused.
     */
    public function test_parse(): void {
        $this->resetAfterTest();
        $this->assertSame(['mary.example', '*.clinic.example'], domains::parse("@Mary.Example\n*.clinic.example, mary.example"));
        $this->gen()->create_org(['allowed_domains' => 'taken.example']);
        $refused = ['gmail.com' => 'domainpublic', 'nodot' => 'domaininvalid', 'taken.example' => 'domaintaken'];
        foreach ($refused as $text => $reason) {
            try {
                domains::parse($text);
                $this->fail("$text should be refused");
            } catch (refusal $e) {
                $this->assertSame($reason, $e->reason);
            }
        }
    }

    /**
     * Only the exact domain counts, unless subdomains are included.
     */
    public function test_find_org(): void {
        $this->resetAfterTest();
        $mary = (int)$this->gen()->create_org(['allowed_domains' => 'mary.example'])->id;
        $clinic = (int)$this->gen()->create_org(['allowed_domains' => '*.clinic.example'])->id;
        $this->assertSame($mary, domains::find_org('Ann@MARY.example'));
        $this->assertNull(domains::find_org('ann@sub.mary.example'));
        $this->assertNull(domains::find_org('ann@notmary.example'));
        $this->assertNull(domains::find_org('ann@mary.example.evil.example'));
        $this->assertSame($clinic, domains::find_org('ann@a.b.clinic.example'));
        $this->assertNull(domains::find_org('ann@clinic.example'));
        $this->assertNull(domains::find_org('no address'));
    }

    /**
     * The login gives a seat once. A seat taken away by hand does not come back at the next login.
     */
    public function test_claim_at_login(): void {
        global $CFG;
        $this->resetAfterTest();
        // The observer waits for the end of a transaction.
        $this->preventResetByRollback();
        $CFG->emailchangeconfirmation = 1;
        $org = $this->gen()->create_org(['allowed_domains' => 'mary.example']);
        $pool = $this->gen()->create_pool(['orgid' => $org->id, 'autoclaim' => 1]);
        $manual = $this->gen()->create_pool(['orgid' => $org->id, 'name' => 'By code only']);
        $ann = $this->getDataGenerator()->create_user(['email' => 'ann@mary.example']);
        $eve = $this->getDataGenerator()->create_user(['email' => 'eve@other.example']);
        foreach ([$ann, $ann, $eve] as $user) {
            \core\event\user_loggedin::create([
                'userid' => $user->id, 'objectid' => $user->id, 'other' => ['username' => $user->username],
            ])->trigger();
        }
        $this->assertSame([(int)$pool->id], array_values(seats::active_pools((int)$ann->id)));
        $this->assertSame([], seats::active_pools((int)$eve->id));
        $this->assertEquals(0, pools::get((int)$manual->id)->used_seats);

        seats::release((int)$pool->id, (int)$ann->id, seats::REVOKED);
        $this->assertSame(0, domains::claim_for_user($ann));
        $ben = $this->getDataGenerator()->create_user(['email' => 'ben@mary.example']);
        domains::claim_for_user($ben);
        seats::release((int)$pool->id, (int)$ben->id, seats::INACTIVE);
        $this->assertSame(1, domains::claim_for_user($ben));
    }

    /**
     * An address that anybody could write into the profile is not enough.
     */
    public function test_untrusted_address(): void {
        global $CFG;
        $this->resetAfterTest();
        $CFG->emailchangeconfirmation = 0;
        $org = $this->gen()->create_org(['allowed_domains' => 'mary.example']);
        $this->gen()->create_pool(['orgid' => $org->id, 'autoclaim' => 1]);
        $ann = $this->getDataGenerator()->create_user(['email' => 'ann@mary.example']);
        $this->assertSame(0, domains::claim_for_user($ann));
        set_config('field_lock_email', 'locked', 'auth_manual');
        $this->assertSame(1, domains::claim_for_user($ann));
    }

    /**
     * A full pool or a suspended client does not disturb the login.
     */
    public function test_closed_pools(): void {
        global $CFG;
        $this->resetAfterTest();
        $CFG->emailchangeconfirmation = 1;
        $org = $this->gen()->create_org(['allowed_domains' => 'mary.example']);
        $this->gen()->create_pool(['orgid' => $org->id, 'autoclaim' => 1, 'total_seats' => 1]);
        [$one, $two] = [
            $this->getDataGenerator()->create_user(['email' => 'one@mary.example']),
            $this->getDataGenerator()->create_user(['email' => 'two@mary.example']),
        ];
        $this->assertSame(1, domains::claim_for_user($one));
        $this->assertSame(0, domains::claim_for_user($two));
        orgs::save((object)['id' => $org->id, 'status' => orgs::SUSPENDED]);
        $this->assertSame(0, domains::claim_for_user($two));
    }
}
