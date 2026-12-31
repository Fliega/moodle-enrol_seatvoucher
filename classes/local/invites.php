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
 * Invitation links.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

use enrol_seatvoucher\event\invitation_created;
use enrol_seatvoucher\task\send_invites_task;

/**
 * Invitations: a secret link to a seat, sent by email or handed over by a person.
 *
 * The database holds only a hash of the secret. A link is therefore visible once, when it is made, and the secret of an
 * email invitation is made at the moment the email is sent.
 */
class invites {
    /** @var int waits for its email */
    public const WAITING = 0;
    /** @var int can be used */
    public const ACTIVE = 1;
    /** @var int revoked by a person */
    public const REVOKED = 2;
    /** @var int the email could not be sent */
    public const FAILED = 3;
    /** @var int addresses in one go */
    public const MAX_ADDRESSES = 200;
    /** @var int emails for one organisation in 24 hours, so that nobody uses the site to send bulk mail */
    public const MAX_DAILY = 1000;

    /**
     * Reads a list of addresses.
     *
     * @param string $text addresses separated by spaces, commas or lines
     * @return array valid addresses and invalid entries
     */
    public static function parse_addresses(string $text): array {
        $good = $bad = [];
        foreach (preg_split('/[\s,;]+/u', fix_utf8($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $entry) {
            $address = \core_text::strtolower(trim($entry, '<>"\''));
            if ($address !== '' && strlen($address) <= 100 && validate_email($address)) {
                $good[$address] = $address;
            } else {
                $bad[] = $entry;
            }
        }
        return [array_values($good), $bad];
    }

    /**
     * Open invitations of a pool, counted by the seats they can still take.
     *
     * @param int $poolid the pool
     * @return int
     */
    public static function open(int $poolid): int {
        global $DB;
        return (int)$DB->get_field_sql(
            'SELECT COALESCE(SUM(max_uses - times_used), 0)
               FROM {enrol_seatvoucher_invites}
              WHERE poolid = ? AND status IN (?, ?) AND expires_at > ? AND max_uses > times_used',
            [$poolid, self::WAITING, self::ACTIVE, time()]
        );
    }

    /**
     * Checks a number of new invitations against the free seats and the daily limit.
     *
     * @param \stdClass $pool the pool
     * @param int $number seats that the new invitations could take
     * @param bool $link one shared link instead of an email for each seat
     * @return string|null message, null when all is well
     */
    public static function check_number(\stdClass $pool, int $number, bool $link = false): ?string {
        global $DB;

        $free = (int)$pool->total_seats - (int)$pool->used_seats - self::open((int)$pool->id);
        if ($number > $free) {
            return get_string('error_invitefree', 'enrol_seatvoucher', max(0, $free));
        }
        $sent = $DB->count_records_sql(
            'SELECT COUNT(i.id)
               FROM {enrol_seatvoucher_invites} i
               JOIN {enrol_seatvoucher_pools} p ON p.id = i.poolid
              WHERE p.orgid = ? AND i.timecreated > ?',
            [$pool->orgid, time() - DAYSECS]
        );
        // The limit is about emails, and a link sends none.
        $new = $link ? 1 : $number;
        return $sent + $new > self::MAX_DAILY ? get_string('error_invitedaily', 'enrol_seatvoucher', self::MAX_DAILY) : null;
    }

    /**
     * Addresses that still need an invitation.
     *
     * @param int $poolid the pool
     * @param string[] $addresses the addresses, in small letters
     * @return string[] without those that have an open invitation or a seat
     */
    public static function missing(int $poolid, array $addresses): array {
        global $DB;

        if (!$addresses) {
            return [];
        }
        [$in, $params] = $DB->get_in_or_equal(array_values($addresses));
        $open = $DB->get_fieldset_select(
            'enrol_seatvoucher_invites',
            'email',
            "poolid = ? AND status IN (?, ?) AND expires_at > ? AND times_used = 0 AND email $in",
            [$poolid, self::WAITING, self::ACTIVE, time(), ...$params]
        );
        $seated = $DB->get_fieldset_sql(
            "SELECT LOWER(u.email)
               FROM {enrol_seatvoucher_seats} s
               JOIN {user} u ON u.id = s.userid
              WHERE s.poolid = ? AND s.status = ? AND LOWER(u.email) $in",
            [$poolid, seats::ACTIVE, ...$params]
        );
        return array_values(array_diff($addresses, $open, $seated));
    }

    /**
     * Creates invitations by email. A task sends them.
     *
     * @param int $poolid the pool
     * @param string[] $addresses the addresses
     * @return int number of new invitations; addresses with an open one or a seat are left out
     */
    public static function create_emails(int $poolid, array $addresses): int {
        $new = self::missing($poolid, $addresses);
        foreach ($new as $address) {
            self::insert($poolid, $address, 1, self::WAITING, null);
        }
        if ($new) {
            send_invites_task::queue($poolid);
        }
        return count($new);
    }

    /**
     * Creates a link that a person hands over.
     *
     * @param int $poolid the pool
     * @param int $uses how many people can use it
     * @return \moodle_url the link; it cannot be shown again later
     */
    public static function create_link(int $poolid, int $uses): \moodle_url {
        $token = self::token();
        self::insert($poolid, null, max(1, $uses), self::ACTIVE, $token);
        return self::url($token);
    }

    /**
     * Writes an invitation.
     *
     * @param int $poolid the pool
     * @param string|null $email the address
     * @param int $uses how many people can use it
     * @param int $status waiting or active
     * @param string|null $token the secret
     */
    private static function insert(int $poolid, ?string $email, int $uses, int $status, ?string $token): void {
        global $DB, $USER;

        $days = (int)get_config('enrol_seatvoucher', 'invitedays') ?: 30;
        $id = (int)$DB->insert_record('enrol_seatvoucher_invites', (object)[
            'poolid' => $poolid,
            'email' => $email,
            'tokenhash' => $token === null ? null : hash('sha256', $token),
            'max_uses' => $uses,
            'times_used' => 0,
            'expires_at' => time() + $days * DAYSECS,
            'status' => $status,
            'createdby' => (int)$USER->id,
            'timecreated' => time(),
            'timesent' => 0,
        ]);
        invitation_created::from_ids($id, 0, ['poolid' => $poolid])->trigger();
    }

    /**
     * New secret of 192 bits.
     *
     * @return string
     */
    private static function token(): string {
        return bin2hex(random_bytes(24));
    }

    /**
     * Address of an invitation.
     *
     * @param string $token the secret
     * @return \moodle_url
     */
    private static function url(string $token): \moodle_url {
        return new \moodle_url('/enrol/seatvoucher/join.php', ['token' => $token]);
    }

    /**
     * Sends the waiting emails of a pool. Only for background tasks.
     *
     * @param int $poolid the pool
     */
    public static function send_waiting(int $poolid): void {
        global $DB;

        $pool = pools::find($poolid);
        if (!$pool) {
            return;
        }
        $org = orgs::get((int)$pool->orgid);
        // The pool may have been closed since the invitations were ordered.
        if (pools::closed($pool, $org)) {
            return;
        }
        $waiting = ['poolid' => $poolid, 'status' => self::WAITING];
        foreach ($DB->get_records('enrol_seatvoucher_invites', $waiting, 'id') as $invite) {
            $token = self::token();
            // Written before the email leaves: a crash in between costs one email, not a link that never works.
            $DB->update_record('enrol_seatvoucher_invites', (object)[
                'id' => $invite->id,
                'tokenhash' => hash('sha256', $token),
                'status' => self::ACTIVE,
                'timesent' => time(),
            ]);
            if (!notifier::invitation($pool, $org, $invite, self::url($token))) {
                $DB->set_field('enrol_seatvoucher_invites', 'status', self::FAILED, ['id' => $invite->id]);
            }
        }
    }

    /**
     * Finds the invitation of a link.
     *
     * @param string $token the secret
     * @param \stdClass $user the person who opened it
     * @return \stdClass
     */
    public static function find(string $token, \stdClass $user): \stdClass {
        global $DB;

        codes::check_attempts((int)$user->id);
        $invite = $token === '' ? null : $DB->get_record('enrol_seatvoucher_invites', ['tokenhash' => hash('sha256', $token)]);
        if (!$invite) {
            codes::count_attempt((int)$user->id);
            throw new refusal('invalidinvite');
        }
        if ($refusal = seats::check_ticket($invite, 'invite')) {
            // Many people open the link of the email again to get to their courses.
            $own = ['inviteid' => $invite->id, 'userid' => $user->id, 'status' => seats::ACTIVE];
            throw $DB->record_exists('enrol_seatvoucher_seats', $own) ? new refusal('already') : $refusal;
        }
        if (
            $invite->email !== null
            && get_config('enrol_seatvoucher', 'inviteemailmatch')
            && \core_text::strtolower($user->email) !== $invite->email
        ) {
            throw new refusal('otheraddress');
        }
        return $invite;
    }

    /**
     * Revokes an invitation.
     *
     * @param \stdClass $invite row of the table invites
     */
    public static function revoke(\stdClass $invite): void {
        global $DB;
        $DB->set_field('enrol_seatvoucher_invites', 'status', self::REVOKED, ['id' => $invite->id]);
    }

    /**
     * Deletes the invitations of an address, unless another account still has it.
     *
     * @param string $email the address
     */
    public static function forget(string $email): void {
        global $DB;
        $email = \core_text::strtolower($email);
        if ($email !== '' && !$DB->record_exists_select('user', 'LOWER(email) = ? AND deleted = 0', [$email])) {
            $DB->delete_records('enrol_seatvoucher_invites', ['email' => $email]);
        }
    }

    /**
     * Deletes invitations that nobody used, and those of deleted accounts. They hold addresses of people who may have no
     * account here.
     */
    public static function delete_old(): void {
        global $DB;
        $DB->delete_records_select('enrol_seatvoucher_invites', 'times_used = 0 AND expires_at < ?', [time() - 30 * DAYSECS]);
        $addresses = $DB->get_fieldset_sql(
            'SELECT DISTINCT i.email
               FROM {enrol_seatvoucher_invites} i
               JOIN {enrol_seatvoucher_seats} s ON s.inviteid = i.id
               JOIN {user} u ON u.id = s.userid
              WHERE i.email IS NOT NULL AND u.deleted = 1'
        );
        array_map([self::class, 'forget'], $addresses);
    }
}
