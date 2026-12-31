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
 * Test data.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use enrol_seatvoucher\local\codes;
use enrol_seatvoucher\local\managers;
use enrol_seatvoucher\local\orgs;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\local\seats;

/**
 * Creates organisations, pools, codes and seats through the functions of the plugin.
 */
class enrol_seatvoucher_generator extends component_generator_base {
    /** @var int number of organisations made so far */
    private int $orgs = 0;

    /**
     * Switches the plugin on, as an administrator would do it.
     */
    public function enable(): void {
        $class = core_plugin_manager::resolve_plugininfo_class('enrol');
        $class::enable_plugin('seatvoucher', 1);
    }

    /**
     * Creates an organisation.
     *
     * @param array $data values of the table
     * @return stdClass
     */
    public function create_org(array $data = []): stdClass {
        $this->orgs++;
        $id = orgs::save((object)($data + ['name' => "Client $this->orgs", 'code' => "CLIENT$this->orgs"]));
        return orgs::get($id);
    }

    /**
     * Creates a pool, with an organisation and a course if none are given.
     *
     * @param array $data values of the table, and "courses" (list of courses), "groupname" and "role"
     * @return stdClass
     */
    public function create_pool(array $data = []): stdClass {
        global $DB;

        $this->enable();
        $courses = $data['courses'] ?? [$this->datagenerator->create_course()];
        $groupname = $data['groupname'] ?? '';
        $roleid = $DB->get_field('role', 'id', ['shortname' => $data['role'] ?? 'student'], MUST_EXIST);
        unset($data['courses'], $data['groupname'], $data['role']);
        $data += ['name' => 'Safety training', 'total_seats' => 5];
        $data['orgid'] ??= $this->create_org()->id;
        $id = pools::save((object)$data);
        foreach ($courses as $course) {
            pools::add_course($id, (int)$course->id, (int)$roleid, $groupname);
        }
        return pools::get($id);
    }

    /**
     * Creates codes and returns the first one.
     *
     * @param array $data poolid and values of a batch; "code" sets the text of a single code
     * @return stdClass row of the table codes
     */
    public function create_code(array $data): stdClass {
        global $DB;

        $code = $data['code'] ?? null;
        $batch = codes::create_batch((int)$data['poolid'], (object)($data + ['quantity' => 1, 'max_uses' => 1]));
        $rows = $DB->get_records('enrol_seatvoucher_codes', ['batchid' => $batch->id], 'id', '*', 0, 1);
        $row = reset($rows);
        if ($code !== null) {
            $row->code = codes::normalise($code);
            $DB->set_field('enrol_seatvoucher_codes', 'code', $row->code, ['id' => $row->id]);
        }
        return $row;
    }

    /**
     * Makes a person training manager.
     *
     * @param array $data orgid, userid, issue and revoke
     * @return int id of the row
     */
    public function create_manager(array $data): int {
        return managers::save(
            (int)$data['orgid'],
            (int)$data['userid'],
            (bool)($data['issue'] ?? true),
            (bool)($data['revoke'] ?? false)
        );
    }

    /**
     * Gives a seat to a person.
     *
     * @param array $data poolid and userid
     * @return stdClass
     */
    public function create_seat(array $data): stdClass {
        return seats::claim((int)$data['poolid'], (int)$data['userid'], 'manual');
    }
}
