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
 * One seat pool, for the staff of the site.
 *
 * @package    enrol_seatvoucher
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');

use enrol_seatvoucher\local\access;
use enrol_seatvoucher\local\pools;
use enrol_seatvoucher\output\page;
use enrol_seatvoucher\output\pool_view;

$id = required_param('id', PARAM_INT);
$tab = optional_param('tab', 'seats', PARAM_ALPHA);
$listpage = optional_param('page', 0, PARAM_INT);
$search = optional_param('search', '', PARAM_RAW_TRIMMED);
$batch = optional_param('batch', 0, PARAM_INT);

$PAGE->set_context(context_system::instance());
require_login(null, false);
$pool = pools::get($id);
$access = access::require($pool, false);
page::start('pool.php', ['id' => $id, 'tab' => $tab], pools::name($pool));

$view = new pool_view($pool, $access, $tab, $listpage, trim($search), $batch);
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('enrol_seatvoucher/pool', $view->export_for_template($OUTPUT));
echo page::notice();
echo $OUTPUT->footer();
