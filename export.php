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
 * Downloads as CSV.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');
require_once($CFG->libdir . '/csvlib.class.php');

use enrol_seatvoucher\local\access;
use enrol_seatvoucher\local\orgs;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\local\report;

$type = required_param('type', PARAM_ALPHA);
$poolid = optional_param('pool', 0, PARAM_INT);
$orgid = optional_param('org', 0, PARAM_INT);
$batchid = optional_param('batch', 0, PARAM_INT);
$portal = (bool)optional_param('portal', 0, PARAM_BOOL);

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/enrol/seatvoucher/export.php', ['type' => $type, 'pool' => $poolid, 'org' => $orgid]));
require_login(null, false);

if ($poolid) {
    $pool = pools::get($poolid);
    $access = access::require($pool, $portal);
    $pools = [$pool];
    $name = $pool->name;
} else {
    // All pools of an organisation. Only the portal offers this, and only for the learners.
    if (!$portal || $type !== 'learners' || !access::client($orgid)) {
        throw new required_capability_exception(context_system::instance(), 'enrol/seatvoucher:clientportal', 'nopermissions', '');
    }
    $pools = report::org_pools($orgid);
    $name = orgs::get($orgid)->name;
}

$columns = [
    'learners' => ['pool', 'learner', 'email', 'course', 'claimed', 'source', 'status', 'lastaccess', 'completed'],
    'codes' => ['code', 'uses', 'maxuses', 'expires', 'status', 'claimurl'],
    'ledger' => ['time', 'action', 'learner', 'delta', 'balance', 'actor'],
][$type] ?? null;
if (!$columns || ($type === 'codes' && !$access->issue)) {
    throw new moodle_exception('error_noaction', 'enrol_seatvoucher');
}
if ($type === 'codes') {
    $batch = $DB->get_record('enrol_seatvoucher_batches', ['id' => $batchid, 'poolid' => $poolid], '*', MUST_EXIST);
    $name = $batch->name;
}

core_php_time_limit::raise();
core\session\manager::write_close();
// Spreadsheet programs need the mark at the beginning for letters such as "ü". Other programs import the codes.
$csv = new csv_export_writer('comma', '"', 'application/download', $type !== 'codes');
$csv->set_filename(clean_filename($type . '-' . format_string($name, true, ['escape' => false])));
$csv->add_data(array_map(fn($column) => get_string('column_' . $column, 'enrol_seatvoucher'), $columns));
$last = 0;
$portion = 1000;
switch ($type) {
    case 'learners':
        foreach (report::learner_rows($pools) as $row) {
            $csv->add_data($row);
        }
        break;
    case 'codes':
        do {
            $rows = $DB->get_records_select('enrol_seatvoucher_codes', 'batchid = ? AND id > ?', [
                $batch->id, $last,
            ], 'id', '*', 0, $portion);
            foreach ($rows as $row) {
                $last = $row->id;
                $csv->add_data([
                    $row->code,
                    $row->times_used,
                    $row->max_uses ?: get_string('unlimited'),
                    $row->expires_at ? userdate($row->expires_at, get_string('strftimedatetimeshort', 'langconfig')) : '',
                    get_string((int)$row->status === 1 ? 'status_active' : 'status_revoked', 'enrol_seatvoucher'),
                    (new moodle_url('/enrol/seatvoucher/claim.php', ['code' => $row->code]))->out(false),
                ]);
            }
        } while ($rows);
        break;
    case 'ledger':
        do {
            $rows = $DB->get_records_select('enrol_seatvoucher_ledger', 'poolid = ? AND id > ?', [
                $poolid, $last,
            ], 'id', '*', 0, $portion);
            $names = report::names([...array_column($rows, 'userid'), ...array_column($rows, 'actorid')]);
            foreach ($rows as $row) {
                $last = $row->id;
                $actor = $names[$row->actorid] ?? get_string('automatic', 'enrol_seatvoucher');
                $csv->add_data([
                    userdate($row->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
                    report::action($row),
                    $names[$row->userid] ?? '',
                    $row->delta,
                    $row->balance,
                    $access->staff ? $actor : '',
                ]);
            }
        } while ($rows);
        break;
}
$csv->download_file();
