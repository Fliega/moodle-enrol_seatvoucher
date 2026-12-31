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
 * Lets many processes claim seats of one pool at the same moment.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/testing/generator/lib.php');

use enrol_seatvoucher\local\codes;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\local\refusal;

[$options, $unknown] = cli_get_params([
    'help' => false, 'processes' => 12, 'people' => 240, 'seats' => 200, 'uses' => 0, 'code' => '', 'worker' => -1, 'at' => 0,
    'first' => 0,
], ['h' => 'help']);
if ($options['help'] || $unknown) {
    cli_writeln("Only for test sites that were filled with seed.php.

  --processes=12  processes that claim at the same time
  --people=240    people who want a seat
  --seats=200     seats of the pool
  --uses=0        uses of the shared code, 0 for no limit

php enrol/seatvoucher/tests/manual/race.php");
    exit(1);
}
$CFG->noemailever = true;
foreach (['processes', 'people', 'seats', 'uses', 'worker', 'first'] as $name) {
    $options[$name] = (int)$options[$name];
}

if ($options['worker'] >= 0) {
    while (microtime(true) < $options['at']) {
        usleep(500);
    }
    $answers = $times = [];
    for ($i = $options['worker']; $i < $options['people']; $i += $options['processes']) {
        $start = microtime(true);
        // Two processes try each person, like an impatient double click.
        try {
            codes::redeem($options['code'], $options['first'] + $i);
            $answer = 'seat';
        } catch (refusal $e) {
            $answer = $e->reason;
        }
        $answers[$answer] = ($answers[$answer] ?? 0) + 1;
        $times[] = microtime(true) - $start;
    }
    echo json_encode(['answers' => $answers, 'times' => $times]);
    exit(0);
}

$gen = new testing_data_generator();
\core\session\manager::set_user(get_admin());
$course = $gen->create_course(['shortname' => 'RACE' . time()]);
$poolid = pools::save((object)[
    'orgid' => $DB->get_field('enrol_seatvoucher_orgs', 'MIN(id)', []), 'name' => 'Race ' . time(),
    'total_seats' => $options['seats'],
]);
pools::add_course($poolid, (int)$course->id, (int)$DB->get_field('role', 'id', ['shortname' => 'student']), 'Race');
$batch = codes::create_batch($poolid, (object)['quantity' => 1, 'max_uses' => $options['uses']]);
$code = $DB->get_field('enrol_seatvoucher_codes', 'code', ['batchid' => $batch->id]);
$ids = [];
for ($i = 0; $i < $options['people']; $i++) {
    $ids[] = (int)$gen->create_user(['username' => 'race' . $poolid . 'n' . $i])->id;
}
$running = [];
$at = microtime(true) + 3;
for ($i = 0; $i < $options['processes'] * 2; $i++) {
    $command = [PHP_BINARY, __FILE__, "--worker=" . $i % $options['processes'], "--at=$at", "--first=$ids[0]", "--code=$code",
        "--people=$options[people]", "--processes=$options[processes]"];
    $pipes = [];
    $process = proc_open($command, [1 => ['pipe', 'w']], $pipes);
    $running[] = [$process, $pipes[1]];
}
$answers = $times = [];
foreach ($running as [$process, $pipe]) {
    $output = stream_get_contents($pipe);
    // Notices of Moodle may stand in front of the answer.
    $result = json_decode(substr($output, (int)strrpos($output, '{"answers"')), true);
    if (proc_close($process) !== 0 || !$result) {
        cli_error('A process failed: ' . $output);
    }
    foreach ($result['answers'] as $answer => $number) {
        $answers[$answer] = ($answers[$answer] ?? 0) + $number;
    }
    $times = array_merge($times, $result['times']);
}
sort($times);
$pool = pools::get($poolid);
$expected = min($options['seats'], $options['people'], $options['uses'] ?: PHP_INT_MAX);
$found = [
    'seats counted in the pool' => (int)$pool->used_seats,
    'seats in use' => $DB->count_records('enrol_seatvoucher_seats', ['poolid' => $poolid, 'status' => 1]),
    'enrolments' => $DB->count_records_sql(
        'SELECT COUNT(ue.id) FROM {user_enrolments} ue JOIN {enrol} e ON e.id = ue.enrolid WHERE e.customint1 = ? AND e.enrol = ?',
        [$poolid, 'seatvoucher']
    ),
    'uses of the code' => (int)$DB->get_field('enrol_seatvoucher_codes', 'times_used', ['batchid' => $batch->id]),
    'used seats in the ledger' => $options['seats'] - (int)$DB->get_field_sql(
        'SELECT SUM(delta) FROM {enrol_seatvoucher_ledger} WHERE poolid = ?',
        [$poolid]
    ),
];
$wrong = 0;
foreach ($found as $name => $number) {
    $wrong += (int)($number !== $expected);
    cli_writeln(($number === $expected ? 'ok    ' : 'WRONG ') . "$name: $number, expected $expected");
}
cli_writeln('Answers: ' . json_encode($answers));
cli_writeln(sprintf(
    'Time per claim: median %.0f ms, 95 percent %.0f ms, longest %.0f ms',
    $times[intdiv(count($times), 2)] * 1000,
    $times[(int)(count($times) * 0.95)] * 1000,
    end($times) * 1000
));
exit($wrong ? 1 : 0);
