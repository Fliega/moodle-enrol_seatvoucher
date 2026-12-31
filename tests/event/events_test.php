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
 * Tests for the events.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\event;

use enrol_seatvoucher\local\codes;
use enrol_seatvoucher\local\invites;
use enrol_seatvoucher\local\managers;
use enrol_seatvoucher\local\orgs;
use enrol_seatvoucher\local\pools;

#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\event\base::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\event\code_revoked::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\event\codes_created::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\event\invitation_created::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\event\manager_added::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\event\manager_removed::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\event\organisation_created::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\event\organisation_deleted::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\event\organisation_updated::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\event\pool_created::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\event\pool_deleted::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\event\pool_exhausted::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\event\pool_updated::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\event\seat_claimed::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\event\seat_reclaimed::class)]
/**
 * Tests for the events.
 *
 * @covers \enrol_seatvoucher\event\base
 * @covers \enrol_seatvoucher\event\code_revoked
 * @covers \enrol_seatvoucher\event\codes_created
 * @covers \enrol_seatvoucher\event\invitation_created
 * @covers \enrol_seatvoucher\event\manager_added
 * @covers \enrol_seatvoucher\event\manager_removed
 * @covers \enrol_seatvoucher\event\organisation_created
 * @covers \enrol_seatvoucher\event\organisation_deleted
 * @covers \enrol_seatvoucher\event\organisation_updated
 * @covers \enrol_seatvoucher\event\pool_created
 * @covers \enrol_seatvoucher\event\pool_deleted
 * @covers \enrol_seatvoucher\event\pool_exhausted
 * @covers \enrol_seatvoucher\event\pool_updated
 * @covers \enrol_seatvoucher\event\seat_claimed
 * @covers \enrol_seatvoucher\event\seat_reclaimed
 */
final class events_test extends \advanced_testcase {
    /**
     * Test data of the plugin.
     *
     * @return \enrol_seatvoucher_generator
     */
    private function gen(): \enrol_seatvoucher_generator {
        return $this->getDataGenerator()->get_plugin_generator('enrol_seatvoucher');
    }

    /**
     * Every action leaves its event, with a name, a description and the person who did it.
     */
    public function test_all_events(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->setAdminUser();
        $user = $this->getDataGenerator()->create_user();
        $sink = $this->redirectEvents();

        $org = $this->gen()->create_org();
        $spare = $this->gen()->create_org();
        orgs::delete((int)$spare->id);
        orgs::save((object)['id' => $org->id, 'name' => 'Other name']);
        $manager = $this->gen()->create_manager(['orgid' => $org->id, 'userid' => $user->id]);
        managers::remove($manager);
        $pool = $this->gen()->create_pool(['orgid' => $org->id, 'total_seats' => 1]);
        $unused = $this->gen()->create_pool(['orgid' => $org->id, 'name' => 'Unused']);
        pools::delete((int)$unused->id);
        $code = $this->gen()->create_code(['poolid' => $pool->id]);
        codes::revoke($code);
        codes::revoke_batch($DB->get_record('enrol_seatvoucher_batches', ['id' => $code->batchid]));
        invites::create_link((int)$pool->id, 1);
        $this->gen()->create_seat(['poolid' => $pool->id, 'userid' => $user->id]);
        \enrol_seatvoucher\local\seats::release((int)$pool->id, (int)$user->id, 'revoked');

        $seen = [];
        foreach ($sink->get_events() as $event) {
            if ($event->component !== 'enrol_seatvoucher') {
                continue;
            }
            $seen[$event->action . $event->target] = get_class($event);
            $this->assertStringNotContainsString('[[', $event::get_name());
            $this->assertStringContainsString("'", $event->get_description());
            $this->assertEquals(get_admin()->id, $event->userid);
            $event->get_url();
        }
        $classes = array_diff(
            array_map(fn($file) => basename($file, '.php'), glob($CFG->dirroot . '/enrol/seatvoucher/classes/event/*.php')),
            ['base']
        );
        $this->assertEqualsCanonicalizing(
            array_map(fn($class) => 'enrol_seatvoucher\\event\\' . $class, $classes),
            array_values(array_unique($seen))
        );
    }
}
