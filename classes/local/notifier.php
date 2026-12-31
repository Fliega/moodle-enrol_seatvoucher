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
 * Messages to learners, training managers and staff.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\local;

/**
 * Builds and sends all messages of the plugin.
 */
class notifier {
    /**
     * Tells a learner that a seat was given to them, and who can see their progress.
     *
     * @param \stdClass $pool the pool
     * @param int $userid the learner
     */
    public static function seat_claimed(\stdClass $pool, int $userid): void {
        $url = new \moodle_url('/my/courses.php');
        self::send('seatclaimed', $userid, 'message_claimed', self::values($pool), $url, 'mycourses', 'moodle');
    }

    /**
     * Tells a learner that the seat was taken back.
     *
     * @param \stdClass $pool the pool
     * @param int $userid the learner
     * @param string $reason one of the constants of the class seats
     */
    public static function seat_released(\stdClass $pool, int $userid, string $reason): void {
        $string = $reason === seats::INACTIVE ? 'message_inactive' : 'message_released';
        self::send('seatreleased', $userid, $string, self::values($pool), new \moodle_url('/my/'), 'myhome', 'moodle');
    }

    /**
     * Tells managers that the last seat was taken.
     *
     * @param \stdClass $pool the pool
     */
    public static function pool_exhausted(\stdClass $pool): void {
        self::to_managers($pool, 'message_exhausted', self::values($pool));
    }

    /**
     * Tells managers that a pool is about to end.
     *
     * @param \stdClass $pool the pool
     */
    public static function pool_expiring(\stdClass $pool): void {
        self::to_managers($pool, 'message_expiring', self::values($pool));
    }

    /**
     * Values for the texts. They are plain text and escaped where HTML is made.
     *
     * @param \stdClass $pool the pool
     * @return array
     */
    private static function values(\stdClass $pool): array {
        return [
            'pool' => pools::name($pool),
            'organisation' => orgs::name(orgs::get((int)$pool->orgid)),
            'total' => (int)$pool->total_seats,
            'validuntil' => (int)$pool->valid_until,
            'days' => (int)$pool->reclaim_inactive_days,
        ];
    }

    /**
     * Sends a message to the training managers of the client and to the staff of the site.
     *
     * @param \stdClass $pool the pool
     * @param string $string name of the text
     * @param array $values values for the text
     */
    private static function to_managers(\stdClass $pool, string $string, array $values): void {
        global $DB;

        $system = \context_system::instance();
        $clients = [];
        foreach ($DB->get_records('enrol_seatvoucher_managers', ['orgid' => $pool->orgid]) as $row) {
            if (has_capability('enrol/seatvoucher:clientportal', $system, $row->userid)) {
                $clients[(int)$row->userid] = true;
            }
        }
        $staff = get_admins() + get_users_by_capability($system, 'enrol/seatvoucher:managepools', 'u.id');
        foreach ($staff as $user) {
            $url = new \moodle_url('/enrol/seatvoucher/pool.php', ['id' => $pool->id]);
            self::send('poolnotice', (int)$user->id, $string, $values, $url, 'openpool', 'enrol_seatvoucher');
            unset($clients[(int)$user->id]);
        }
        foreach (array_keys($clients) as $userid) {
            $url = new \moodle_url('/enrol/seatvoucher/portal.php', ['pool' => $pool->id]);
            self::send('poolnotice', $userid, $string, $values, $url, 'openpool', 'enrol_seatvoucher');
        }
    }

    /**
     * Sends one message in the language of the person.
     *
     * @param string $provider name of the message provider
     * @param int $userid the person
     * @param string $string name of the text; the subject has "_subject" behind it
     * @param array $values values for the text
     * @param \moodle_url $url address for the button
     * @param string $urlstring text of the button
     * @param string $urlcomponent component of that text
     */
    private static function send(
        string $provider,
        int $userid,
        string $string,
        array $values,
        \moodle_url $url,
        string $urlstring,
        string $urlcomponent
    ): void {
        $user = \core_user::get_user($userid);
        if (!$user || $user->deleted || $user->suspended) {
            return;
        }
        $old = force_current_language($user->lang ?: get_newuser_language());
        try {
            $values['validuntil'] = $values['validuntil']
                ? userdate($values['validuntil'], get_string('strftimedate', 'langconfig'), $user->timezone)
                : get_string('noend', 'enrol_seatvoucher');
            $message = new \core\message\message();
            $message->component = 'enrol_seatvoucher';
            $message->name = $provider;
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $user;
            $message->subject = get_string($string . '_subject', 'enrol_seatvoucher', $values);
            $message->fullmessage = get_string($string, 'enrol_seatvoucher', $values);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = text_to_html(get_string($string, 'enrol_seatvoucher', array_map('s', $values)), false);
            $message->smallmessage = $message->subject;
            $message->notification = 1;
            $message->contexturl = $url->out(false);
            $message->contexturlname = get_string($urlstring, $urlcomponent);
            message_send($message);
        } finally {
            force_current_language($old);
        }
    }

    /**
     * Sends an invitation by email. The person may have no account yet, so it cannot be a message of Moodle.
     *
     * @param \stdClass $pool the pool
     * @param \stdClass $org the organisation
     * @param \stdClass $invite the invitation
     * @param \moodle_url $url the secret link
     * @return bool whether the mail server took the email
     */
    public static function invitation(\stdClass $pool, \stdClass $org, \stdClass $invite, \moodle_url $url): bool {
        global $DB, $SITE;

        $known = $DB->get_records('user', ['email' => $invite->email, 'deleted' => 0, 'suspended' => 0], 'id', '*', 0, 1);
        $recipient = $known ? reset($known) : clone \core_user::get_noreply_user();
        if (!$known) {
            $recipient->email = $invite->email;
            $recipient->emailstop = 0;
            $recipient->mailformat = 1;
            $recipient->lang = get_newuser_language();
            $recipient->firstname = $invite->email;
            $recipient->lastname = '';
        }
        $old = force_current_language($recipient->lang ?: get_newuser_language());
        try {
            $courses = array_map(
                fn($course) => '- ' . format_string($course->fullname, true, [
                    'context' => \context_course::instance($course->courseid), 'escape' => false,
                ]),
                pools::courses((int)$pool->id)
            );
            $values = [
                'organisation' => orgs::name($org),
                'site' => format_string($SITE->fullname, true, ['context' => \context_system::instance(), 'escape' => false]),
                'courses' => implode("\n", $courses),
                'url' => $url->out(false),
                'expires' => userdate($invite->expires_at, get_string('strftimedate', 'langconfig')),
            ];
            $html = array_map('s', $values);
            $html['url'] = \html_writer::link($url, s($values['url']));
            return (bool)email_to_user(
                $recipient,
                \core_user::get_noreply_user(),
                get_string('email_invite_subject', 'enrol_seatvoucher', $values),
                get_string('email_invite', 'enrol_seatvoucher', $values),
                text_to_html(get_string('email_invite', 'enrol_seatvoucher', $html), false)
            );
        } finally {
            force_current_language($old);
        }
    }

    /**
     * Sends the notices for pools that are about to end, each threshold once.
     *
     * @return int number of pools
     */
    public static function send_expiry_notices(): int {
        global $DB;

        preg_match_all('/\d+/', (string)get_config('enrol_seatvoucher', 'noticedays'), $matches);
        $thresholds = array_filter(array_map('intval', $matches[0]));
        if (!$thresholds) {
            return 0;
        }
        sort($thresholds);
        $now = time();
        $pools = $DB->get_records_select(
            'enrol_seatvoucher_pools',
            'status = ? AND valid_until > ? AND valid_until <= ?',
            [pools::ACTIVE, $now, $now + max($thresholds) * DAYSECS],
            'id'
        );
        $sent = 0;
        foreach ($pools as $pool) {
            foreach ($thresholds as $days) {
                if ($pool->valid_until - $now <= $days * DAYSECS) {
                    // The smallest threshold that applies. After a pause of cron only one notice is sent, not all of them.
                    if (!$pool->noticesent || $pool->noticesent > $days) {
                        self::pool_expiring($pool);
                        $DB->set_field('enrol_seatvoucher_pools', 'noticesent', $days, ['id' => $pool->id]);
                        $sent++;
                    }
                    break;
                }
            }
        }
        return $sent;
    }
}
