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
 * News page: searchable and sortable list of all feeds with detail view and paging.
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The page is public when guests are allowed, otherwise require_login() is called below.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require_once(__DIR__ . '/../../config.php');

use local_servicecenter\config;

$itemid = optional_param('item', '', PARAM_ALPHANUM);
$returnurl = optional_param('returnurl', '', PARAM_LOCALURL);

$url = new moodle_url('/local/servicecenter/news.php', $returnurl !== '' ? ['returnurl' => $returnurl] : []);
$PAGE->set_context(context_system::instance());
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');

if (empty(config::get('showguests'))) {
    require_login(null, false);
    if (isguestuser()) {
        throw new require_login_exception('Guests are not allowed');
    }
}
if (empty(config::get('enabled'))) {
    throw new moodle_exception('news_disabled', 'local_servicecenter');
}

$title = \local_servicecenter\output\newspage::title();
$PAGE->set_title($title);
$PAGE->set_heading($title);
$PAGE->navbar->add($title, $url);

$returnto = $returnurl !== '' ? (new moodle_url($returnurl))->out(false) : '';
$context = \local_servicecenter\output\newspage::export($itemid, $returnto);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_servicecenter/news', $context);
$PAGE->requires->js_call_amd('local_servicecenter/news', 'init', [$context['active'], $returnto]);
echo $OUTPUT->footer();
