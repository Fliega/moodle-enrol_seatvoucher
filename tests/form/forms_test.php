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
 * Tests for the forms.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2027 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\form;

use enrol_seatvoucher\local\invites;
use enrol_seatvoucher\local\orgs;

#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\form\codes_form::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\form\invite_form::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\form\manager_form::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\form\org_form::class)]
/**
 * Tests for what the forms accept, refuse and hand on.
 *
 * @covers \enrol_seatvoucher\form\codes_form
 * @covers \enrol_seatvoucher\form\invite_form
 * @covers \enrol_seatvoucher\form\manager_form
 * @covers \enrol_seatvoucher\form\org_form
 */
final class forms_test extends \advanced_testcase {
    /**
     * Test data of the plugin.
     *
     * @return \enrol_seatvoucher_generator
     */
    private function gen(): \enrol_seatvoucher_generator {
        return $this->getDataGenerator()->get_plugin_generator('enrol_seatvoucher');
    }

    /**
     * Sends a form.
     *
     * @param string $class the form
     * @param array $values what the person typed
     * @param array $custom data of the page
     * @return array the data, null if the form was refused, and the form
     */
    private function send(string $class, array $values, array $custom = []): array {
        $class::mock_submit($values);
        $form = new $class(null, $custom);
        return [$form->get_data(), $form];
    }

    /**
     * An organisation keeps every sign of its name and of the internal notes.
     */
    public function test_organisation(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $values = ['id' => 0, 'name' => ' Bio<Med AG & Co ', 'code' => 'bio-1', 'status' => orgs::ACTIVE, 'allowed_domains' => '',
            'notes' => "Discount <10 %\nCalls <b>before</b> 9"];
        [$data] = $this->send(org_form::class, $values);
        $org = orgs::get(orgs::save($data));
        $this->assertSame(['Bio<Med AG & Co', 'BIO-1'], [$org->name, $org->code]);
        $this->assertSame("Discount <10 %\nCalls <b>before</b> 9", str_replace("\r", '', $org->notes));
        // Two mistakes, each told beside its field.
        [$data, $form] = $this->send(org_form::class, ['code' => 'BIO<1', 'allowed_domains' => 'gmail.com'] + $values);
        $this->assertNull($data);
        $errors = $form->validation(['code' => 'BIO<1', 'allowed_domains' => 'gmail.com', 'contract_end' => 0] + $values, []);
        $this->assertSame(['code', 'allowed_domains'], array_keys($errors));
    }

    /**
     * A client orders codes up to the free seats and never one without a limit. Staff may do both.
     */
    public function test_codes(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $order = ['pool' => 1, 'portal' => 1, 'name' => 'Ward <3', 'quantity' => 2, 'max_uses' => 2, 'prefix' => 'ward'];
        [$data] = $this->send(codes_form::class, $order, ['free' => 4, 'portal' => 1]);
        $this->assertSame('Ward <3', $data->name);
        foreach ([['quantity' => 3], ['max_uses' => 0], ['quantity' => 0], ['prefix' => 'A<B']] as $change) {
            $this->assertNull($this->send(codes_form::class, $change + $order, ['free' => 4, 'portal' => 1])[0]);
        }
        $unlimited = ['quantity' => 3, 'max_uses' => 0, 'portal' => 0] + $order;
        $this->assertNotNull($this->send(codes_form::class, $unlimited, ['free' => 0, 'portal' => 0])[0]);
    }

    /**
     * The list with one more name fits into the last free seat, because the others hold their promise already.
     */
    public function test_invite_list_again(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $pool = $this->gen()->create_pool(['total_seats' => 3]);
        $form = fn($emails) => $this->send(
            invite_form::class,
            ['pool' => $pool->id, 'portal' => 1, 'type' => 'email', 'emails' => $emails],
            ['pool' => $pool]
        )[0];
        invites::create_emails((int)$pool->id, ['ann@mary.example', 'ben@mary.example']);
        $this->assertNotNull($form("ann@mary.example\n<ben@mary.example>"));
        $this->assertNotNull($form("ann@mary.example, ben@mary.example, cleo@mary.example"));
        $this->assertNull($form("ann@mary.example, cleo@mary.example, dan@mary.example"));
        $this->assertNull($form('ann@mary.example, not-an-address'));
        $this->assertNull($form(''));
        $many = implode(' ', array_map(fn($i) => "p$i@mary.example", range(1, invites::MAX_ADDRESSES + 1)));
        $this->assertNull($form($many));
    }

    /**
     * A shared link needs at least one use and not more than the free seats.
     */
    public function test_invite_link(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $pool = $this->gen()->create_pool(['total_seats' => 1500]);
        $form = fn($uses) => $this->send(
            invite_form::class,
            ['pool' => $pool->id, 'portal' => 1, 'type' => 'link', 'uses' => $uses],
            ['pool' => $pool]
        )[0];
        $this->assertNotNull($form(1500));
        $this->assertNull($form(1501));
        $this->assertNull($form(0));
    }

    /**
     * A training manager is an existing, active account that the entry names without doubt.
     */
    public function test_manager(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        $CFG->allowaccountssameemail = 1;
        $rosa = $this->getDataGenerator()->create_user(['username' => 'rosa', 'email' => 'Rosa@acme.example']);
        $this->getDataGenerator()->create_user(['email' => 'office@acme.example']);
        $this->getDataGenerator()->create_user(['email' => 'office@acme.example']);
        $this->getDataGenerator()->create_user(['username' => 'left', 'suspended' => 1]);
        $found = function (string $account): int {
            [$data, $form] = $this->send(
                manager_form::class,
                ['org' => 1, 'account' => $account, 'issue' => 1, 'revoke' => 0],
                ['userid' => 0]
            );
            return $data ? $form->get_userid() : 0;
        };
        $this->assertSame([(int)$rosa->id, (int)$rosa->id], [$found('ROSA '), $found('rosa@ACME.example')]);
        foreach (['office@acme.example', 'left', 'guest', 'nobody', '%'] as $account) {
            $this->assertSame(0, $found($account), $account);
        }
    }
}
