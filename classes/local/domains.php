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
 * Seats for people with the email domain of a client.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

/**
 * Email domains of organisations.
 *
 * A domain is either exact ("hospital.org") or covers everything below it ("*.hospital.org", without hospital.org itself).
 */
class domains {
    /** @var string[] addresses anybody can get; they prove nothing about an employer */
    private const PUBLIC_DOMAINS = [
        'gmail.com', 'googlemail.com', 'outlook.com', 'hotmail.com', 'live.com', 'msn.com', 'yahoo.com', 'icloud.com',
        'me.com', 'aol.com', 'gmx.com', 'gmx.net', 'gmx.de', 'web.de', 'proton.me', 'protonmail.com', 'mail.com',
        'mail.ru', 'yandex.ru', 'yandex.com', 'qq.com', '163.com', '126.com', 'zoho.com',
    ];

    /**
     * Reads a list of domains.
     *
     * @param string $text domains separated by spaces, commas or lines
     * @param int $orgid the organisation they are for, 0 for a new one
     * @return string[]
     */
    public static function parse(string $text, int $orgid = 0): array {
        $domains = [];
        foreach (preg_split('/[\s,;]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $entry) {
            $wildcard = str_starts_with($entry, '*.');
            $domain = self::ascii(ltrim($wildcard ? substr($entry, 2) : $entry, '@'));
            if (strlen($domain) > 253 || !preg_match('/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z0-9-]{2,}$/', $domain)) {
                throw new refusal('domaininvalid', s($entry));
            }
            if (in_array($domain, self::PUBLIC_DOMAINS, true)) {
                throw new refusal('domainpublic', s($domain));
            }
            $domains[] = ($wildcard ? '*.' : '') . $domain;
        }
        $domains = array_values(array_unique($domains));
        // The same domain in two organisations would make it a matter of luck who pays for the seat.
        $taken = self::map(true);
        foreach ($domains as $domain) {
            if (isset($taken[$domain]) && $taken[$domain] !== $orgid) {
                throw new refusal('domaintaken', s($domain));
            }
        }
        return $domains;
    }

    /**
     * Lower case form of a domain, with names such as "müller.de" in the form that mail servers use.
     *
     * @param string $domain the domain
     * @return string
     */
    private static function ascii(string $domain): string {
        $domain = \core_text::strtolower(trim($domain));
        if (preg_match('/[^\x20-\x7e]/', $domain) && function_exists('idn_to_ascii')) {
            return (string)idn_to_ascii($domain);
        }
        return $domain;
    }

    /**
     * All domains and their organisations.
     *
     * @param bool $fresh read the table instead of the cache
     * @return int[] domain => organisation
     */
    private static function map(bool $fresh = false): array {
        global $DB;

        $cache = \cache::make('enrol_seatvoucher', 'domains');
        $map = $fresh ? false : $cache->get('map');
        if ($map === false) {
            $map = [];
            foreach ($DB->get_records('enrol_seatvoucher_orgs', null, 'id', 'id, allowed_domains') as $org) {
                foreach (explode("\n", (string)$org->allowed_domains) as $domain) {
                    if ($domain !== '') {
                        $map[$domain] = (int)$org->id;
                    }
                }
            }
            $cache->set('map', $map);
        }
        return $map;
    }

    /**
     * Forgets the stored list.
     */
    public static function reset_cache(): void {
        \cache::make('enrol_seatvoucher', 'domains')->delete('map');
    }

    /**
     * Finds the organisation of an email address.
     *
     * @param string $email the address
     * @return int|null
     */
    public static function find_org(string $email): ?int {
        $at = strrpos($email, '@');
        $map = self::map();
        if (!$map || $at === false) {
            return null;
        }
        $domain = self::ascii(substr($email, $at + 1));
        if (isset($map[$domain])) {
            return $map[$domain];
        }
        while (($dot = strpos($domain, '.')) !== false) {
            $domain = substr($domain, $dot + 1);
            if (isset($map['*.' . $domain])) {
                return $map['*.' . $domain];
            }
        }
        return null;
    }

    /**
     * Whether the address of an account is known to belong to the person.
     *
     * Without "Require confirmation of email change" anybody could write an address of the client into the own profile and
     * take a seat. The domain then only counts if the field is locked by the authentication method.
     *
     * @param \stdClass $user the account
     * @return bool
     */
    public static function trusted(\stdClass $user): bool {
        global $CFG;
        return !empty($CFG->emailchangeconfirmation)
            || get_config('auth_' . $user->auth, 'field_lock_email') === 'locked';
    }

    /**
     * Claims a seat in every pool of the organisation that is open for its domain.
     *
     * @param \stdClass $user the account
     * @return int number of new seats
     */
    public static function claim_for_user(\stdClass $user): int {
        global $DB;

        $orgid = self::find_org((string)$user->email);
        if (!$orgid || isguestuser($user) || !self::trusted($user) || orgs::closed(orgs::get($orgid))) {
            return 0;
        }
        // A seat that a person has taken away stays away. One that was released for inactivity may be claimed again.
        $pools = $DB->get_records_sql(
            'SELECT p.*
               FROM {enrol_seatvoucher_pools} p
          LEFT JOIN {enrol_seatvoucher_seats} s ON s.poolid = p.id AND s.userid = :userid
              WHERE p.orgid = :orgid AND p.autoclaim = 1 AND p.status = :status AND p.used_seats < p.total_seats
                    AND (s.id IS NULL OR (s.status = :released AND s.reason <> :revoked))
           ORDER BY p.id',
            ['userid' => $user->id, 'orgid' => $orgid, 'status' => pools::ACTIVE, 'released' => seats::RELEASED,
                'revoked' => seats::REVOKED]
        );
        $claimed = 0;
        foreach ($pools as $pool) {
            try {
                seats::claim((int)$pool->id, (int)$user->id, 'domain');
                $claimed++;
            } catch (refusal $e) {
                // Full or not open yet: the next login tries again.
                continue;
            }
        }
        return $claimed;
    }
}
