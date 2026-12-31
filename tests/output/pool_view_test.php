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
 * Tests for the pages of a pool.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\output;

use enrol_seatvoucher\local\access;
use enrol_seatvoucher\local\codes;
use enrol_seatvoucher\local\invites;

#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\output\pool_view::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\output\page::class)]
/**
 * Tests for the pages of a pool.
 *
 * @covers \enrol_seatvoucher\output\pool_view
 * @covers \enrol_seatvoucher\output\page
 */
final class pool_view_test extends \advanced_testcase {
    /**
     * Test data of the plugin.
     *
     * @return \enrol_seatvoucher_generator
     */
    private function gen(): \enrol_seatvoucher_generator {
        return $this->getDataGenerator()->get_plugin_generator('enrol_seatvoucher');
    }

    /**
     * Every list renders for staff and client, names are escaped once, and controls follow the rights.
     */
    public function test_lists(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        $PAGE->set_url('/enrol/seatvoucher/pool.php');
        $output = $PAGE->get_renderer('core');
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Lifting & carrying']);
        $org = $this->gen()->create_org(['name' => 'Smith & Sons', 'code' => 'SMITH']);
        $pool = $this->gen()->create_pool(['orgid' => $org->id, 'courses' => [$course], 'name' => 'A & B', 'groupname' => 'G & H']);
        $code = $this->gen()->create_code(['poolid' => $pool->id, 'name' => 'Ward & Co']);
        $user = $this->getDataGenerator()->create_user(['lastname' => 'O\'Neil']);
        // Moodle cleans such names today, but old accounts and imports have them.
        $DB->set_field('user', 'firstname', '<b>Ann</b>', ['id' => $user->id]);
        codes::redeem($code->code, (int)$user->id);
        invites::create_link((int)$pool->id, 2);
        $manager = $this->getDataGenerator()->create_user();
        $this->gen()->create_manager(['orgid' => $org->id, 'userid' => $manager->id, 'issue' => 0, 'revoke' => 1]);
        $texts = ['seats' => 'Ann', 'codes' => 'Ward &amp; Co', 'invites' => 'Shared link', 'courses' => 'Lifting &amp; carrying',
            'ledger' => 'Seat claimed: Voucher code'];
        foreach ([true, false] as $portal) {
            $this->setUser($portal ? $manager : get_admin());
            $access = access::require($pool, $portal);
            foreach ($texts as $tab => $text) {
                $view = new pool_view($pool, $access, $tab, 0);
                $html = $output->render_from_template('enrol_seatvoucher/pool', $view->export_for_template($output));
                $this->assertStringContainsString($text, $html, $tab);
                $this->assertStringNotContainsString('&amp;amp;', $html);
                $this->assertStringNotContainsString('<b>Ann', $html);
                $this->assertStringNotContainsString('[[', $html);
                $this->assertSame(!$portal, str_contains($html, 'codes.php'));
                $this->assertSame(!$portal, str_contains($html, 'editpool.php'));
                if ($portal) {
                    $this->assertStringNotContainsString("action=revoke", $html, $tab);
                }
            }
            $view = new pool_view($pool, $access, 'codes', 0, '', (int)$code->batchid);
            $html = $output->render_from_template('enrol_seatvoucher/pool', $view->export_for_template($output));
            $this->assertStringContainsString($code->code, $html);
        }
    }

    /**
     * Notices can be switched off, and their links say nothing about the site.
     */
    public function test_notice_and_links(): void {
        global $CFG;
        $this->resetAfterTest();
        set_config('shownotices', 1, 'enrol_seatvoucher');
        $this->assertStringContainsString('SIS/CRM', page::notice());
        $this->assertStringContainsString('Stripe, WooCommerce, Shopify', page::notice(true));
        foreach (page::links() as $url) {
            $this->assertStringStartsWith('https://github.com/', $url);
            $this->assertStringNotContainsString(parse_url($CFG->wwwroot, PHP_URL_HOST), $url);
        }
        set_config('shownotices', 0, 'enrol_seatvoucher');
        $this->assertSame('', page::notice());
    }
}
