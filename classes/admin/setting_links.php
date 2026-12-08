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

namespace local_servicecenter\admin;

use local_servicecenter\config;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/adminlib.php');

/**
 * Admin setting: editable list of links (title + URL), stored as JSON. Used for pages and RSS feeds.
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_links extends \admin_setting {
    /** @var bool Is the title required? */
    protected $titlerequired;

    /** @var string String identifier of the "add" button. */
    protected $addstring;

    /**
     * Constructor.
     *
     * @param string $name
     * @param string $visiblename
     * @param string $description
     * @param bool $titlerequired
     * @param string $addstring
     */
    public function __construct($name, $visiblename, $description, bool $titlerequired = true, string $addstring = 'page_add') {
        $this->titlerequired = $titlerequired;
        $this->addstring = $addstring;
        parent::__construct($name, $visiblename, $description, '[]');
    }

    /**
     * Current value.
     *
     * @return mixed
     */
    public function get_setting() {
        return $this->config_read($this->name);
    }

    /**
     * Writes the setting.
     *
     * @param mixed $data Array with keys title[] and url[] from the form, or JSON.
     * @return string Empty or error message.
     */
    public function write_setting($data) {
        if (config::is_forced($this->name)) {
            return '';
        }
        $links = [];
        $errors = [];
        if (is_array($data) && (isset($data['title']) || isset($data['url']))) {
            $titles = (array)($data['title'] ?? []);
            $urls = (array)($data['url'] ?? []);
            foreach ($titles as $i => $title) {
                $title = trim(clean_param($title, PARAM_TEXT));
                $rawurl = trim((string)($urls[$i] ?? ''));
                if ($title === '' && $rawurl === '') {
                    continue;
                }
                $url = clean_param($rawurl, PARAM_URL);
                if (($this->titlerequired && $title === '') || $url === '' || !preg_match('#^(https?://|/)#i', $url)) {
                    $errors[] = s($title !== '' ? $title : $rawurl);
                    continue;
                }
                $links[] = ['title' => $title, 'url' => $url];
            }
        } else {
            $links = config::decode_links($data);
        }
        $ok = $this->config_write($this->name, config::encode_links($links));
        if ($errors) {
            return get_string('links_invalid', 'local_servicecenter', implode(', ', $errors));
        }
        return $ok ? '' : get_string('errorsetting', 'admin');
    }

    /**
     * Renders the editor.
     *
     * @param mixed $data
     * @param string $query
     * @return string
     */
    public function output_html($data, $query = '') {
        global $OUTPUT, $PAGE;
        $readonly = config::is_forced($this->name);
        $context = [
            'id' => $this->get_id(),
            'name' => $this->get_full_name(),
            'links' => config::decode_links($data),
            'readonly' => $readonly,
            'titleplaceholder' => get_string($this->titlerequired ? 'link_title' : 'link_title_optional', 'local_servicecenter'),
            'addlabel' => get_string($this->addstring, 'local_servicecenter'),
        ];
        $element = $OUTPUT->render_from_template('local_servicecenter/setting_links', $context);
        if (!$readonly) {
            $PAGE->requires->js_call_amd('local_servicecenter/admin_links', 'init', [$this->get_id()]);
        }
        return format_admin_setting($this, $this->visiblename, $element, $this->description, false, '', null, $query);
    }
}
