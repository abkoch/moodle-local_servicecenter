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

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/adminlib.php');

/**
 * Code editor textarea (CSS / JavaScript) with monospace font.
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_code extends \admin_setting_configtextarea {
    /** @var int Default number of rows of the editor. */
    public const ROWS = 14;

    /** @var string Language label shown in the editor header. */
    protected $language;

    /** @var int Number of rows of the editor (own property: the one of the parent class is private in Moodle 5.3). */
    protected $coderows;

    /**
     * Constructor.
     *
     * @param string $name
     * @param string $visiblename
     * @param string $description
     * @param string $language css|scss|js
     * @param int $rows Number of rows of the editor.
     */
    public function __construct($name, $visiblename, $description, string $language, int $rows = self::ROWS) {
        $this->language = $language;
        $this->coderows = $rows;
        parent::__construct($name, $visiblename, $description, '', PARAM_RAW, '80', (string)$rows);
    }

    /**
     * Renders the editor.
     *
     * @param mixed $data
     * @param string $query
     * @return string
     */
    public function output_html($data, $query = '') {
        $default = $this->get_defaultsetting();
        $attrs = [
            'id' => $this->get_id(),
            'name' => $this->get_full_name(),
            'rows' => $this->coderows,
            'spellcheck' => 'false',
            'class' => 'form-control local-servicecenter-code',
            'data-language' => $this->language,
        ];
        if (\local_servicecenter\config::is_forced($this->name)) {
            $attrs['readonly'] = 'readonly';
            $attrs['disabled'] = 'disabled';
        }
        $element = \html_writer::div(
            \html_writer::div(
                \html_writer::span(strtoupper($this->language), 'local-servicecenter-code-lang'),
                'local-servicecenter-code-head'
            ) .
            \html_writer::tag('textarea', s($data), $attrs),
            'local-servicecenter-code-wrap'
        );
        return format_admin_setting($this, $this->visiblename, $element, $this->description, true, '', $default, $query);
    }
}
