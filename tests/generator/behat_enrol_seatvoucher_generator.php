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
 * Test data for Behat.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Entities for the step 'the following "enrol_seatvoucher > ..." exist'.
 */
class behat_enrol_seatvoucher_generator extends behat_generator_base {
    /**
     * Entities that can be created.
     *
     * @return array
     */
    protected function get_creatable_entities(): array {
        return [
            'orgs' => ['singular' => 'org', 'datagenerator' => 'org', 'required' => ['name', 'code']],
            'pools' => [
                'singular' => 'pool',
                'datagenerator' => 'pool',
                'required' => ['name', 'org', 'course'],
                'switchids' => ['org' => 'orgid'],
            ],
            'codes' => [
                'singular' => 'code',
                'datagenerator' => 'code',
                'required' => ['pool', 'code'],
                'switchids' => ['pool' => 'poolid'],
            ],
            'managers' => [
                'singular' => 'manager',
                'datagenerator' => 'manager',
                'required' => ['org', 'user'],
                'switchids' => ['org' => 'orgid', 'user' => 'userid'],
            ],
            'seats' => [
                'singular' => 'seat',
                'datagenerator' => 'seat',
                'required' => ['pool', 'user'],
                'switchids' => ['pool' => 'poolid', 'user' => 'userid'],
            ],
        ];
    }

    /**
     * Finds an organisation by its short code.
     *
     * @param string $code the short code
     * @return int
     */
    protected function get_org_id(string $code): int {
        global $DB;
        return (int)$DB->get_field('enrol_seatvoucher_orgs', 'id', ['code' => $code], MUST_EXIST);
    }

    /**
     * Finds a pool by its name.
     *
     * @param string $name the name
     * @return int
     */
    protected function get_pool_id(string $name): int {
        global $DB;
        return (int)$DB->get_field('enrol_seatvoucher_pools', 'id', ['name' => $name], MUST_EXIST);
    }

    /**
     * Turns the short names of courses into courses.
     *
     * @param array $data row of the table
     * @return array
     */
    protected function preprocess_pool(array $data): array {
        global $DB;

        $data['courses'] = [];
        foreach (preg_split('/\s*,\s*/', $data['course']) as $shortname) {
            $data['courses'][] = $DB->get_record('course', ['shortname' => $shortname], '*', MUST_EXIST);
        }
        unset($data['course']);
        return $data;
    }
}
