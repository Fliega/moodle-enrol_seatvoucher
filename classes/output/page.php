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
 * Frame of the pages.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatvoucher\output;

use enrol_seatvoucher\local\access;

/**
 * Sets up the pages of the administration and the portal, and builds the parts they share.
 */
class page {
    /** @var string address of the repository */
    private const REPOSITORY = 'https://github.com/Fliega/moodle-enrol_seatvoucher';

    /**
     * Login, address, title and breadcrumb.
     *
     * @param string $file name of the page
     * @param array $params its parameters
     * @param string $title plain text
     * @param array $crumbs addresses by plain text
     * @param bool $portal whether the page belongs to the client portal
     */
    public static function start(string $file, array $params, string $title, array $crumbs = [], bool $portal = false): void {
        global $PAGE, $SESSION;

        $PAGE->set_context(\context_system::instance());
        $PAGE->set_url(new \moodle_url('/enrol/seatvoucher/' . $file, $params));
        require_login(null, false);
        if (isguestuser()) {
            // The link of an invitation has to survive the login.
            $SESSION->wantsurl = $PAGE->url->out(false);
            redirect(get_login_url());
        }
        // Pages with tables take the whole width, forms and texts stay narrow.
        $wide = in_array($file, ['index.php', 'orgs.php', 'org.php', 'pool.php', 'portal.php']);
        $PAGE->set_pagelayout($wide ? 'report' : 'standard');
        $PAGE->set_secondary_navigation(false);
        // Both expect HTML, and names of organisations and pools are plain text.
        $PAGE->set_title(s($title));
        $PAGE->set_heading(s($title), false);
        $PAGE->add_body_class('enrol_seatvoucher');
        $root = $portal ? ['clientportal', 'portal.php'] : ['seatpools', 'index.php'];
        if ($file !== 'claim.php' && $file !== 'join.php') {
            $PAGE->navbar->ignore_active();
            $PAGE->navbar->add(get_string($root[0], 'enrol_seatvoucher'), new \moodle_url('/enrol/seatvoucher/' . $root[1]));
            foreach ($crumbs as $text => $url) {
                $PAGE->navbar->add(s($text), $url);
            }
            // The list of pools and one pool of the portal have the same file.
            if ($file !== $root[1] || !empty($params['pool'])) {
                $PAGE->navbar->add(s($title));
            }
        }
    }

    /**
     * Tabs of the administration.
     *
     * @param string $current name of the open tab
     * @return string
     */
    public static function admin_tabs(string $current): string {
        global $OUTPUT;

        $tabs = ['pools' => 'index.php'];
        if (access::can_manage_orgs()) {
            $tabs['organisations'] = 'orgs.php';
        }
        $tabs['support'] = 'support.php';
        $rows = [];
        foreach ($tabs as $name => $file) {
            $url = new \moodle_url('/enrol/seatvoucher/' . $file);
            $rows[] = new \tabobject($name, $url, get_string('tab_' . $name, 'enrol_seatvoucher'));
        }
        return $OUTPUT->tabtree($rows, $current);
    }

    /**
     * Links to GitHub. The form there is filled in with the versions of this site and nothing else.
     *
     * @return array
     */
    public static function links(): array {
        global $CFG;

        $plugin = \core_plugin_manager::instance()->get_plugin_info('enrol_seatvoucher');
        $form = fn($template) => (new \moodle_url(self::REPOSITORY . '/issues/new', [
            'template' => $template . '.yml',
            'plugin' => $plugin->release ?? '',
            'moodle' => $CFG->branch,
        ]))->out(false);
        return [
            'featureurl' => $form('feature_request'),
            'integrationurl' => $form('custom_integration'),
            'issuesurl' => self::REPOSITORY . '/issues',
            'sponsorurl' => 'https://github.com/sponsors/Fliega',
            'docsurl' => self::REPOSITORY . '#readme',
        ];
    }

    /**
     * Notice below configuration and export pages.
     *
     * @param bool $portal whether the page belongs to the client portal
     * @return string
     */
    public static function notice(bool $portal = false): string {
        global $OUTPUT;

        if (!get_config('enrol_seatvoucher', 'shownotices')) {
            return '';
        }
        $links = self::links();
        return $OUTPUT->render_from_template('enrol_seatvoucher/notice', [
            'text' => get_string($portal ? 'notice_portal' : 'notice_admin', 'enrol_seatvoucher'),
            'url' => $links['integrationurl'],
        ]);
    }

    /**
     * Figures of a pool for the tiles and the bar.
     *
     * @param int $total all seats
     * @param int $used seats in use
     * @param int $started people who have opened a course
     * @return array
     */
    public static function figures(int $total, int $used, int $started): array {
        $percent = $total > 0 ? min(100, (int)round($used * 100 / $total)) : 0;
        return [
            'total' => $total,
            'used' => $used,
            'free' => max(0, $total - $used),
            'started' => $started,
            'percent' => $percent,
            'level' => $used >= $total ? 'full' : ($percent >= 90 ? 'high' : 'normal'),
        ];
    }
}
