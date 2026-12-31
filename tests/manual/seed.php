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
 * Fills a test site with clients, pools, learners and codes.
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
use enrol_seatvoucher\local\invites;
use enrol_seatvoucher\local\managers;
use enrol_seatvoucher\local\orgs;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\local\seats;

[$options, $unknown] = cli_get_params(['help' => false, 'password' => '', 'learners' => 300], ['h' => 'help']);
if ($options['help'] || $options['password'] === '' || $unknown) {
    cli_writeln("Only for test sites. Creates 6 clients, 12 pools, 6 courses, learners with seats, 5000 codes and invitations.

  --password=TEXT  password of all new accounts
  --learners=300   learners of the first client

php enrol/seatvoucher/tests/manual/seed.php --password=...");
    exit(1);
}
if ($DB->record_exists('enrol_seatvoucher_orgs', [])) {
    cli_error('This site already has clients. Use a fresh test site.');
}

$start = microtime(true);
$CFG->noemailever = true;
\core\session\manager::set_user(get_admin());
$gen = new testing_data_generator();
$class = core_plugin_manager::resolve_plugininfo_class('enrol');
$class::enable_plugin('seatvoucher', 1);
$role = (int)$DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);

$courses = [];
foreach (
    [
        'Infection control', 'Lifting & carrying', 'Fire safety', 'First aid', 'Data protection for hospital staff',
        'Sicherheit am Arbeitsplatz für Führungskräfte und Mitarbeitende im Schichtdienst',
    ] as $number => $name
) {
    $courses[] = $gen->create_course([
        'fullname' => $name, 'shortname' => 'SEAT' . $number,
        'summary' => 'Two hours of online training with a short test at the end.',
        'startdate' => time() - 200 * DAYSECS, 'enablecompletion' => 1,
    ]);
}

$clients = [
    'MARY' => ['St. Mary Hospital', 'mary.example'],
    'SMITH' => ['Smith & Sons', 'smith.example'],
    'NORD' => ['Klinikum Nord für Rehabilitation und Altersmedizin gGmbH', ''],
    'CARE' => ['Riverside Care', ''],
    'TAXI' => ['City Taxi', ''],
    'OLD' => ['Former client', ''],
];
$pools = [];
foreach ($clients as $code => [$name, $domains]) {
    $orgid = orgs::save((object)[
        'name' => $name, 'code' => $code, 'allowed_domains' => $domains, 'notes' => 'Contract ' . $code . '-7',
        'contract_end' => $code === 'OLD' ? time() - 10 * DAYSECS : time() + 365 * DAYSECS,
    ]);
    foreach (['Safety basics 2027' => [0, 1, 2], 'Management' => [4, 5]] as $title => $list) {
        $poolid = pools::save((object)[
            'orgid' => $orgid, 'name' => $title, 'total_seats' => $code === 'MARY' && $list[0] === 0 ? 400 : 25,
            'valid_until' => time() + ($code === 'CARE' ? 20 : 365) * DAYSECS, 'reclaim_inactive_days' => 30,
        ]);
        foreach ($list as $index) {
            pools::add_course($poolid, (int)$courses[$index]->id, $role, $name);
        }
        $pools[$code][] = $poolid;
    }
    $manager = $gen->create_user([
        'username' => 'manager.' . strtolower($code), 'password' => $options['password'],
        'firstname' => 'Rosa', 'lastname' => ucfirst(strtolower($code)), 'email' => strtolower($code) . '@managers.example',
    ]);
    managers::save($orgid, (int)$manager->id, true, true);
}

$firstnames = ['Ann', 'Ben', 'Chloé', 'Dmytro', 'Elif', 'Farah', 'Jörg', 'Maximiliane-Sophie', 'Ngọc', 'Zoë'];
$lastnames = ['Weber', "O'Neil", 'Müller-Lüdenscheidt', 'Kowalczyk', 'Nguyễn', 'Smith', 'Yılmaz', 'de la Cruz', 'Ито', 'Khan'];
$pool = $pools['MARY'][0];
$shared = codes::create_batch($pool, (object)[
    'name' => 'Poster in the staff room', 'prefix' => 'MARY', 'quantity' => 1, 'max_uses' => 0,
]);
$code = $DB->get_field('enrol_seatvoucher_codes', 'code', ['batchid' => $shared->id], MUST_EXIST);
for ($i = 1; $i <= $options['learners']; $i++) {
    $user = $gen->create_user([
        'username' => 'learner' . $i, 'password' => $options['password'], 'email' => "learner$i@people.example",
        'firstname' => $firstnames[$i % 10], 'lastname' => $lastnames[intdiv($i, 10) % 10],
    ]);
    $seat = codes::redeem($code, (int)$user->id);
    $claimed = time() - (90 - $i % 60) * DAYSECS;
    $DB->set_field('enrol_seatvoucher_seats', 'timeclaimed', $claimed, ['id' => $seat->id]);
    // Two thirds have started, one third has finished the first course, some have finished all.
    foreach ([0, 1, 2] as $index) {
        if ($i % 3 && $index <= $i % 4) {
            $gen->create_user_course_lastaccess($user, $courses[$index], time() - ($i % 25) * DAYSECS);
        }
        if ($i % 3 === 1 && ($index === 0 || $i % 2)) {
            $DB->insert_record('course_completions', (object)[
                'userid' => $user->id, 'course' => $courses[$index]->id, 'timecompleted' => time() - ($i % 20) * DAYSECS,
            ]);
        }
    }
}
foreach (['Night shift & care', 'Order 1001', 'Welcome day'] as $name) {
    codes::create_batch($pool, (object)['name' => $name, 'prefix' => 'MARY-2027', 'quantity' => 40, 'max_uses' => 1]);
}
$batch = codes::create_batch($pools['SMITH'][0], (object)['name' => 'Large order', 'quantity' => 5000, 'max_uses' => 1]);
codes::fill($batch->id);
invites::create_emails($pool, array_map(fn($number) => "invited$number@mary.example", range(1, 60)));
$last = $DB->get_records('user', ['username' => 'learner1']);
seats::release($pool, (int)reset($last)->id, seats::REVOKED);
cli_writeln(sprintf('Done in %.0f s, peak memory %d MB', microtime(true) - $start, memory_get_peak_usage() / 1048576));
