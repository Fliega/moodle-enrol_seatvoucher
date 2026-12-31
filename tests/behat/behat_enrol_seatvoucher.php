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
 * Steps and pages for Behat.
 *
 * @package    enrol_seatvoucher
 * @category   test
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use enrol_seatvoucher\local\invites;

/**
 * Pages and steps of the plugin.
 */
class behat_enrol_seatvoucher extends behat_base {
    /** @var moodle_url|null the last invitation link */
    private ?moodle_url $link = null;

    /**
     * Pages without a name in front, for 'I am on the "enrol_seatvoucher > Redeem" page'.
     *
     * | pagename   | description                   |
     * | Pools      | all pools                     |
     * | Orgs       | client organisations          |
     * | Portal     | client portal                 |
     * | Redeem     | page to redeem a voucher code |
     * | Support    | support and roadmap           |
     *
     * @param string $page name of the page
     * @return moodle_url
     */
    protected function resolve_page_url(string $page): moodle_url {
        $files = [
            'pools' => 'index', 'orgs' => 'orgs', 'portal' => 'portal', 'redeem' => 'claim', 'support' => 'support',
        ];
        if (!isset($files[strtolower($page)])) {
            throw new Exception("Unknown page '$page'");
        }
        return new moodle_url('/enrol/seatvoucher/' . $files[strtolower($page)] . '.php');
    }

    /**
     * Pages of one pool or organisation.
     *
     * | type        | name         | description                    |
     * | Pool        | name of pool | the pool in the administration |
     * | Portal pool | name of pool | the pool in the client portal  |
     * | Org         | short code   | the organisation               |
     *
     * @param string $type kind of the page
     * @param string $identifier name of the pool or short code
     * @return moodle_url
     */
    protected function resolve_page_instance_url(string $type, string $identifier): moodle_url {
        global $DB;

        $pool = fn() => $DB->get_field('enrol_seatvoucher_pools', 'id', ['name' => $identifier], MUST_EXIST);
        return match (strtolower($type)) {
            'pool' => new moodle_url('/enrol/seatvoucher/pool.php', ['id' => $pool()]),
            'portal pool' => new moodle_url('/enrol/seatvoucher/portal.php', ['pool' => $pool()]),
            'org' => new moodle_url('/enrol/seatvoucher/org.php', [
                'id' => $DB->get_field('enrol_seatvoucher_orgs', 'id', ['code' => $identifier], MUST_EXIST),
            ]),
            default => throw new Exception("Unknown page type '$type'"),
        };
    }

    /**
     * Opens a new invitation link of a pool.
     *
     * @When I open a seat invitation link of the pool :pool
     * @param string $pool name of the pool
     */
    public function i_open_a_seat_invitation_link(string $pool): void {
        global $DB;
        $id = (int)$DB->get_field('enrol_seatvoucher_pools', 'id', ['name' => $pool], MUST_EXIST);
        $this->link = invites::create_link($id, 1);
        $this->execute('behat_general::i_visit', [$this->link]);
    }

    /**
     * Opens the last invitation link once more, as people do who look for their courses in an old email.
     *
     * @When I open the same seat invitation link again
     */
    public function i_open_the_same_link_again(): void {
        $this->execute('behat_general::i_visit', [$this->link]);
    }

    /**
     * Ends the session of a person while a page is open in the browser.
     *
     * @Given the session of :username has ended beside the voucher page
     * @param string $username the person
     */
    public function the_session_has_ended(string $username): void {
        \core\session\manager::destroy_user_sessions($this->get_user_id_by_identifier($username));
    }

    /**
     * Presses the button of the voucher page twice before the browser has left it.
     *
     * @When I redeem the voucher code with an impatient double click
     */
    public function i_redeem_with_a_double_click(): void {
        $this->execute_script("const button = document.querySelector('form[action*=\"claim.php\"] [type=\"submit\"]');
            button.click();
            button.click();");
    }
}
