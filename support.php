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
 * Support, roadmap and custom integrations.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_seatvoucher\local\access;
use enrol_seatvoucher\output\page;

page::start('support.php', [], get_string('tab_support', 'enrol_seatvoucher'));
require_login(null, false);
if (!access::can_open_admin()) {
    require_capability('enrol/seatvoucher:managepools', context_system::instance());
}

echo $OUTPUT->header();
echo page::admin_tabs('support');
echo $OUTPUT->render_from_template('enrol_seatvoucher/support', page::links());
echo $OUTPUT->footer();
