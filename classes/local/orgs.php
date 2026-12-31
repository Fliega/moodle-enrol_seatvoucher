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
 * Client organisations.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

use enrol_seatvoucher\event\organisation_created;
use enrol_seatvoucher\event\organisation_deleted;
use enrol_seatvoucher\event\organisation_updated;

/**
 * Reads and writes client organisations.
 */
class orgs {
    /** @var int new seats can be taken */
    public const ACTIVE = 1;
    /** @var int no new seats; people who hold one keep it */
    public const SUSPENDED = 0;

    /**
     * Returns an organisation.
     *
     * @param int $id the organisation
     * @return \stdClass
     */
    public static function get(int $id): \stdClass {
        global $DB;
        return $DB->get_record('enrol_seatvoucher_orgs', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Name for output, already escaped by format_string() unless asked otherwise.
     *
     * @param \stdClass $org the organisation
     * @param bool $escape false for templates that escape themselves and for plain text
     * @return string
     */
    public static function name(\stdClass $org, bool $escape = false): string {
        return format_string($org->name, true, ['context' => \context_system::instance(), 'escape' => $escape]);
    }

    /**
     * Checks the values of an organisation.
     *
     * @param array $data values as in the table
     * @param int $id the organisation that is changed, 0 for a new one
     * @return string[] field name => message
     */
    public static function validate(array $data, int $id = 0): array {
        global $DB;

        $errors = [];
        if (trim($data['name'] ?? '') === '') {
            $errors['name'] = get_string('required');
        }
        $code = self::normalise_code($data['code'] ?? '');
        if ($code === '') {
            $errors['code'] = get_string('error_orgcode', 'enrol_seatvoucher');
        } else if ($DB->record_exists_select('enrol_seatvoucher_orgs', 'code = ? AND id <> ?', [$code, $id])) {
            $errors['code'] = get_string('error_orgcodetaken', 'enrol_seatvoucher');
        }
        if (!empty($data['contract_start']) && !empty($data['contract_end']) && $data['contract_end'] <= $data['contract_start']) {
            $errors['contract_end'] = get_string('error_enddate', 'enrol_seatvoucher');
        }
        try {
            domains::parse($data['allowed_domains'] ?? '', $id);
        } catch (refusal $e) {
            $errors['allowed_domains'] = $e->getMessage();
        }
        return $errors;
    }

    /**
     * Creates or changes an organisation.
     *
     * @param \stdClass $data values as in the table; with an id the organisation is changed
     * @return int the organisation
     */
    public static function save(\stdClass $data): int {
        global $DB;

        $id = (int)($data->id ?? 0);
        // Missing values keep what is stored, so that a form without a field does not empty it.
        $old = $id ? (array)self::get($id) : ['status' => self::ACTIVE, 'contract_start' => 0, 'contract_end' => 0];
        $new = array_merge($old, array_intersect_key((array)$data, array_flip([
            'name', 'code', 'allowed_domains', 'contract_start', 'contract_end', 'status', 'notes',
        ])));
        if ($errors = self::validate($new, $id)) {
            throw new \moodle_exception('error_invalid', 'enrol_seatvoucher', '', reset($errors));
        }
        $new['name'] = \core_text::substr(trim($new['name']), 0, 255);
        $new['code'] = self::normalise_code($new['code']);
        $new['allowed_domains'] = implode("\n", domains::parse($new['allowed_domains'] ?? '', $id));
        $new['timemodified'] = time();
        if ($id) {
            $DB->update_record('enrol_seatvoucher_orgs', (object)$new);
            organisation_updated::from_ids($id)->trigger();
        } else {
            $new['timecreated'] = $new['timemodified'];
            $id = (int)$DB->insert_record('enrol_seatvoucher_orgs', (object)$new);
            organisation_created::from_ids($id)->trigger();
        }
        domains::reset_cache();
        return $id;
    }

    /**
     * Deletes an organisation without pools.
     *
     * @param int $id the organisation
     */
    public static function delete(int $id): void {
        global $DB;

        if ($DB->record_exists('enrol_seatvoucher_pools', ['orgid' => $id])) {
            throw new \moodle_exception('error_orghaspools', 'enrol_seatvoucher');
        }
        foreach ($DB->get_records('enrol_seatvoucher_managers', ['orgid' => $id]) as $row) {
            managers::remove((int)$row->id);
        }
        $DB->delete_records('enrol_seatvoucher_orgs', ['id' => $id]);
        domains::reset_cache();
        organisation_deleted::from_ids($id)->trigger();
    }

    /**
     * Short code in capitals: letters, digits and hyphens.
     *
     * @param string $code the text entered
     * @return string empty when nothing usable is left
     */
    public static function normalise_code(string $code): string {
        $code = \core_text::strtoupper(trim($code));
        return preg_match('/^[A-Z0-9][A-Z0-9-]{0,49}$/', $code) ? $code : '';
    }

    /**
     * Why new seats cannot be taken at the moment.
     *
     * @param \stdClass $org the organisation
     * @return refusal|null null when all is well
     */
    public static function closed(\stdClass $org): ?refusal {
        $now = time();
        if ((int)$org->status !== self::ACTIVE || ($org->contract_end && $org->contract_end <= $now)) {
            return new refusal('ended');
        }
        if ($org->contract_start > $now) {
            return new refusal('notyet', userdate($org->contract_start, get_string('strftimedate', 'langconfig')));
        }
        return null;
    }
}
