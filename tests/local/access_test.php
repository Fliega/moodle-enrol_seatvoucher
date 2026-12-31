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
 * Tests for the rights in pools.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\access::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_seatvoucher\local\report::class)]
/**
 * Tests for the rights in pools.
 *
 * @covers \enrol_seatvoucher\local\access
 * @covers \enrol_seatvoucher\local\report
 */
final class access_test extends \advanced_testcase {
    /**
     * Test data of the plugin.
     *
     * @return \enrol_seatvoucher_generator
     */
    private function gen(): \enrol_seatvoucher_generator {
        return $this->getDataGenerator()->get_plugin_generator('enrol_seatvoucher');
    }

    /**
     * A training manager sees the pools of the own client, with the rights that were given.
     */
    public function test_client_manager(): void {
        $this->resetAfterTest();
        $own = $this->gen()->create_pool();
        $foreign = $this->gen()->create_pool();
        $manager = $this->getDataGenerator()->create_user();
        $this->gen()->create_manager(['orgid' => $own->orgid, 'userid' => $manager->id, 'issue' => 1, 'revoke' => 0]);
        $this->setUser($manager);
        $access = access::require($own, true);
        $this->assertSame([false, true, false], [$access->staff, $access->issue, $access->release]);
        $this->assertTrue(access::is_client_manager());
        $this->assertFalse(access::can_open_admin());
        foreach ([[$foreign, true], [$foreign, false], [$own, false]] as [$pool, $portal]) {
            try {
                access::require($pool, $portal);
                $this->fail('There should be no access');
            } catch (\required_capability_exception $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
        pools::set_archived((int)$own->id, true);
        $this->expectException(\required_capability_exception::class);
        access::require(pools::get((int)$own->id), true);
    }

    /**
     * Without the capability the row in the table of managers is not enough.
     */
    public function test_client_manager_without_capability(): void {
        global $CFG;
        $this->resetAfterTest();
        $pool = $this->gen()->create_pool();
        $manager = $this->getDataGenerator()->create_user();
        $this->gen()->create_manager(['orgid' => $pool->orgid, 'userid' => $manager->id]);
        assign_capability(
            'enrol/seatvoucher:clientportal',
            CAP_PROHIBIT,
            $CFG->defaultuserroleid,
            \context_system::instance()->id,
            true
        );
        $this->setUser($manager);
        $this->assertNull(access::client((int)$pool->orgid));
        $this->assertFalse(access::is_client_manager());
    }

    /**
     * A manager of a category works with the pools whose courses all lie there.
     */
    public function test_category_manager(): void {
        global $DB;
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();
        $inside = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $outside = $this->getDataGenerator()->create_course();
        $own = $this->gen()->create_pool(['courses' => [$inside], 'name' => 'Own']);
        $mixed = $this->gen()->create_pool(['courses' => [$inside, $outside], 'name' => 'Mixed']);
        $empty = $this->gen()->create_pool(['courses' => [], 'name' => 'Empty']);
        $manager = $this->getDataGenerator()->create_user();
        $role = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        role_assign($role, $manager->id, \context_coursecat::instance($category->id));
        $this->setUser($manager);

        $this->assertNotNull(access::admin($own));
        $this->assertNull(access::admin($mixed));
        $this->assertNull(access::admin($empty));
        $this->assertTrue(access::can_open_admin());
        $this->assertFalse(access::can_manage_orgs());
        $this->assertTrue(access::can_use_course((int)$inside->id));
        $this->assertFalse(access::can_use_course((int)$outside->id));
        $this->assertSame(['Own'], array_values(array_column(report::visible_pools(false), 'name')));

        $this->setAdminUser();
        $this->assertCount(3, report::visible_pools(false));
        $this->assertCount(0, report::visible_pools(true));
    }

    /**
     * Teachers and learners have no access to the administration.
     */
    public function test_others(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $pool = $this->gen()->create_pool(['courses' => [$course]]);
        foreach (['editingteacher', 'student'] as $role) {
            $this->setUser($this->getDataGenerator()->create_and_enrol($course, $role));
            $this->assertNull(access::admin($pool));
            $this->assertNull(access::client((int)$pool->orgid));
            $this->assertFalse(access::can_open_admin());
        }
        $this->setGuestUser();
        $this->assertNull(access::client((int)$pool->orgid));
    }

    /**
     * In the portal a pool of another client looks like one that does not exist, so nobody can count the pools of the site.
     */
    public function test_foreign_pool_looks_unknown(): void {
        $this->resetAfterTest();
        $own = $this->gen()->create_pool();
        $foreign = $this->gen()->create_pool();
        $manager = $this->getDataGenerator()->create_user();
        $this->gen()->create_manager(['orgid' => $own->orgid, 'userid' => $manager->id]);
        $this->setUser($manager);
        [$pool, $access] = access::open((int)$own->id, true);
        $this->assertEquals($own->id, $pool->id);
        $this->assertFalse($access->staff);
        $answers = [];
        foreach ([(int)$foreign->id, (int)$foreign->id + 100] as $id) {
            try {
                access::open($id, true);
            } catch (\moodle_exception $e) {
                $answers[] = [get_class($e), $e->getMessage()];
            }
        }
        $this->assertCount(2, $answers);
        $this->assertSame($answers[0], $answers[1]);
    }

    /**
     * Rights are read for each organisation: a manager of two clients has in each only what was given there.
     */
    public function test_manager_of_two_clients(): void {
        $this->resetAfterTest();
        $one = $this->gen()->create_pool();
        $two = $this->gen()->create_pool();
        $manager = $this->getDataGenerator()->create_user();
        $id = $this->gen()->create_manager(['orgid' => $one->orgid, 'userid' => $manager->id, 'issue' => 1, 'revoke' => 0]);
        $this->gen()->create_manager(['orgid' => $two->orgid, 'userid' => $manager->id, 'issue' => 0, 'revoke' => 1]);
        $this->setUser($manager);
        $rights = fn($pool) => [access::client((int)$pool->orgid)->issue, access::client((int)$pool->orgid)->release];
        $this->assertSame([[true, false], [false, true]], [$rights($one), $rights($two)]);
        managers::remove($id);
        $this->assertNull(access::client((int)$one->orgid));
        $this->assertTrue(access::is_client_manager());
        $this->assertSame([(int)$two->orgid], array_map('intval', array_keys(managers::organisations((int)$manager->id))));
    }
}
