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
 * Voucher codes.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

use enrol_seatvoucher\event\code_revoked;
use enrol_seatvoucher\event\codes_created;
use enrol_seatvoucher\task\generate_codes_task;

/**
 * Creates, finds and revokes voucher codes.
 */
class codes {
    /** @var int can be redeemed */
    public const ACTIVE = 1;
    /** @var int revoked by a person */
    public const REVOKED = 2;
    /** @var int up to this number the page waits for the codes, above it a task creates them */
    public const DIRECT = 500;
    /** @var int highest number of codes in one batch */
    public const MAX_BATCH = 20000;
    /** @var int wrong codes in a quarter of an hour before the person has to wait */
    public const MAX_ATTEMPTS = 10;
    /** @var string without 0, O, 1, I and L, which look alike on paper */
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    /**
     * Checks the values of a batch.
     *
     * @param array $data name, prefix, quantity, max_uses and expires_at
     * @return string[] field name => message
     */
    public static function validate(array $data): array {
        $errors = [];
        $quantity = (int)($data['quantity'] ?? 0);
        if ($quantity < 1 || $quantity > self::MAX_BATCH) {
            $errors['quantity'] = get_string('error_quantity', 'enrol_seatvoucher', self::MAX_BATCH);
        }
        $uses = (int)($data['max_uses'] ?? 1);
        if ($uses < 0 || $uses > pools::MAX_SEATS) {
            $errors['max_uses'] = get_string('error_uses', 'enrol_seatvoucher');
        }
        if (!preg_match('/^([A-Z0-9]+(-[A-Z0-9]+)*)?$/', self::normalise($data['prefix'] ?? ''))) {
            $errors['prefix'] = get_string('error_prefix', 'enrol_seatvoucher');
        }
        if (!empty($data['expires_at']) && $data['expires_at'] <= time()) {
            $errors['expires_at'] = get_string('error_past', 'enrol_seatvoucher');
        }
        return $errors;
    }

    /**
     * Orders a batch of codes.
     *
     * @param int $poolid the pool
     * @param \stdClass $data name, prefix, quantity, max_uses (0 for no limit) and expires_at
     * @return \stdClass the batch
     */
    public static function create_batch(int $poolid, \stdClass $data): \stdClass {
        global $DB, $USER;

        pools::get($poolid);
        if ($errors = self::validate((array)$data)) {
            throw new \moodle_exception('error_invalid', 'enrol_seatvoucher', '', reset($errors));
        }
        $name = \core_text::substr(trim($data->name ?? ''), 0, 255);
        $batch = (object)[
            'poolid' => $poolid,
            'name' => $name !== '' ? $name : userdate(time(), get_string('strftimedatetimeshort', 'langconfig')),
            'prefix' => \core_text::substr(self::normalise($data->prefix ?? ''), 0, 20),
            'quantity' => (int)$data->quantity,
            'codelength' => max(8, (int)get_config('enrol_seatvoucher', 'codelength')),
            'max_uses' => (int)($data->max_uses ?? 1),
            'expires_at' => (int)($data->expires_at ?? 0),
            'status' => self::ACTIVE,
            'createdby' => (int)$USER->id,
            'timecreated' => time(),
        ];
        $batch->id = (int)$DB->insert_record('enrol_seatvoucher_batches', $batch);
        if ($batch->quantity <= self::DIRECT) {
            self::fill($batch->id);
        } else {
            generate_codes_task::queue($batch->id);
        }
        codes_created::from_ids($batch->id, 0, ['poolid' => $poolid, 'quantity' => $batch->quantity])->trigger();
        return $batch;
    }

    /**
     * Seats that the codes of a pool can still take. Codes without a limit are left out, only staff can make them.
     *
     * @param int $poolid the pool
     * @return int
     */
    public static function open(int $poolid): int {
        global $DB;
        // Counted by batch, because a large one may still be in the making.
        return (int)$DB->get_field_sql(
            'SELECT COALESCE(SUM(b.quantity * b.max_uses - COALESCE(gone.uses, 0)), 0)
               FROM {enrol_seatvoucher_batches} b
          LEFT JOIN (SELECT batchid, SUM(CASE WHEN status = ? THEN times_used ELSE max_uses END) AS uses
                       FROM {enrol_seatvoucher_codes}
                   GROUP BY batchid) gone ON gone.batchid = b.id
              WHERE b.poolid = ? AND b.status = ? AND b.max_uses > 0 AND (b.expires_at = 0 OR b.expires_at > ?)',
            [self::ACTIVE, $poolid, self::ACTIVE, time()]
        );
    }

    /**
     * Creates the codes of a batch that are still missing. After an interruption it goes on where it stopped.
     *
     * @param int $batchid the batch
     */
    public static function fill(int $batchid): void {
        global $DB;

        $lock = pools::get_lock('batch_' . $batchid);
        try {
            while (true) {
                $batch = $DB->get_record('enrol_seatvoucher_batches', ['id' => $batchid]);
                $missing = $batch ? $batch->quantity - $DB->count_records('enrol_seatvoucher_codes', ['batchid' => $batchid]) : 0;
                // Somebody may revoke the batch while it is being filled.
                if ($missing < 1 || (int)$batch->status !== self::ACTIVE) {
                    return;
                }
                $new = [];
                while (count($new) < min($missing, 500)) {
                    $new[self::random($batch->prefix ?? '', (int)$batch->codelength)] = true;
                }
                [$in, $params] = $DB->get_in_or_equal(array_map('strval', array_keys($new)));
                foreach ($DB->get_fieldset_select('enrol_seatvoucher_codes', 'code', "code $in", $params) as $taken) {
                    unset($new[$taken]);
                }
                $rows = [];
                foreach (array_keys($new) as $code) {
                    $rows[] = (object)[
                        'poolid' => $batch->poolid,
                        'batchid' => $batch->id,
                        'code' => (string)$code,
                        'max_uses' => $batch->max_uses,
                        'times_used' => 0,
                        'expires_at' => $batch->expires_at,
                        'status' => self::ACTIVE,
                        'createdby' => $batch->createdby,
                        'timecreated' => time(),
                    ];
                }
                $DB->insert_records('enrol_seatvoucher_codes', $rows);
            }
        } finally {
            $lock->release();
        }
    }

    /**
     * Makes a random code such as ACME-2026-K7QH-9MXT.
     *
     * @param string $prefix text in front
     * @param int $length number of random characters
     * @return string
     */
    private static function random(string $prefix, int $length): string {
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }
        return ($prefix === '' ? '' : $prefix . '-') . implode('-', str_split($code, 4));
    }

    /**
     * Brings a typed code into the stored form: capitals, no spaces, plain hyphens.
     *
     * @param string $code the text entered
     * @return string
     */
    public static function normalise(string $code): string {
        // Word processors turn hyphens into dashes, and people copy codes from there.
        $code = preg_replace(['/[\x{2010}-\x{2015}\x{2212}]/u', '/[\s\x{200b}\x{feff}]+/u'], ['-', ''], fix_utf8($code));
        return \core_text::strtoupper(trim((string)$code, '-'));
    }

    /**
     * Redeems a code for a person.
     *
     * @param string $code the text entered
     * @param int $userid the person
     * @return \stdClass the seat
     */
    public static function redeem(string $code, int $userid): \stdClass {
        global $DB;

        self::check_attempts($userid);
        $code = self::normalise($code);
        $row = $code !== '' && strlen($code) <= 64 ? $DB->get_record('enrol_seatvoucher_codes', ['code' => $code]) : null;
        if (!$row) {
            self::count_attempt($userid);
            throw new refusal('invalidcode');
        }
        return seats::claim((int)$row->poolid, $userid, 'code', (int)$row->id);
    }

    /**
     * Stops people who try out codes.
     *
     * @param int $userid the person
     */
    public static function check_attempts(int $userid): void {
        if ((int)\cache::make('enrol_seatvoucher', 'attempts')->get($userid) >= self::MAX_ATTEMPTS) {
            throw new refusal('attempts');
        }
    }

    /**
     * Counts a wrong code or invitation.
     *
     * @param int $userid the person
     */
    public static function count_attempt(int $userid): void {
        $cache = \cache::make('enrol_seatvoucher', 'attempts');
        $cache->set($userid, (int)$cache->get($userid) + 1);
    }

    /**
     * Revokes one code. Seats that were claimed with it stay.
     *
     * @param \stdClass $code row of the table codes
     */
    public static function revoke(\stdClass $code): void {
        global $DB;
        $DB->set_field('enrol_seatvoucher_codes', 'status', self::REVOKED, ['id' => $code->id]);
        code_revoked::from_ids((int)$code->id, 0, ['poolid' => (int)$code->poolid])->trigger();
    }

    /**
     * Revokes all codes of a batch, also those that are still to be created.
     *
     * @param \stdClass $batch row of the table batches
     */
    public static function revoke_batch(\stdClass $batch): void {
        global $DB;
        $DB->set_field('enrol_seatvoucher_batches', 'status', self::REVOKED, ['id' => $batch->id]);
        // Wait for a running task, else the codes of its last portion would stay valid.
        $lock = pools::get_lock('batch_' . $batch->id);
        try {
            $DB->set_field('enrol_seatvoucher_codes', 'status', self::REVOKED, ['batchid' => $batch->id]);
        } finally {
            $lock->release();
        }
        code_revoked::from_ids((int)$batch->id, 0, ['poolid' => (int)$batch->poolid, 'batch' => 1])->trigger();
    }
}
