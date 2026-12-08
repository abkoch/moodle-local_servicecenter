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

namespace local_servicecenter;

/**
 * Saves, loads, imports and exports plugin configurations.
 *
 * Format (JSON):
 * {
 *   "format": "local_servicecenter_preset", "version": 2, "name": "...",
 *   "settings": { "<name>": <value>, ... },
 *   "files": {
 *     "iconfile": [{"filename": "...", "content": "<base64>"} | {"filename": "...", "url": "..."}],
 *     "rssfiles": [...]
 *   }
 * }
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class preset_manager {
    /** @var string DB table. */
    public const TABLE = 'local_servicecenter_presets';

    /** @var string Format identifier. */
    public const FORMAT = 'local_servicecenter_preset';

    /** @var string Format identifier of the former plugin local_info (still accepted). */
    public const FORMAT_OLD = 'local_info_preset';

    /** @var string Name of the fixed standard configuration. */
    public const STANDARD = 'Standard';

    /**
     * Lists all configurations incl. the fixed standard configuration (id 0).
     *
     * @return \stdClass[]
     */
    public static function list_presets(): array {
        global $DB;
        $standard = (object)['id' => 0, 'name' => self::STANDARD, 'standard' => true, 'timemodified' => 0];
        $records = $DB->get_records(self::TABLE, null, 'name ASC', 'id, name, timemodified');
        return array_merge([$standard], array_values($records));
    }

    /**
     * Finds a configuration id by name (case insensitive, "Standard" = 0).
     *
     * @param string $name
     * @return int|null
     */
    public static function find_by_name(string $name): ?int {
        foreach (self::list_presets() as $preset) {
            if (\core_text::strtolower($preset->name) === \core_text::strtolower(trim($name))) {
                return (int)$preset->id;
            }
        }
        return null;
    }

    /**
     * Returns a configuration.
     *
     * @param int $id 0 = standard.
     * @return array
     */
    public static function get_preset(int $id): array {
        global $DB;
        if ($id === 0) {
            return self::standard();
        }
        $record = $DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST);
        $data = self::decode($record->data);
        $data['name'] = $record->name;
        return $data;
    }

    /**
     * Name of a configuration.
     *
     * @param int $id
     * @return string
     */
    public static function get_name(int $id): string {
        global $DB;
        return $id === 0 ? self::STANDARD : (string)$DB->get_field(self::TABLE, 'name', ['id' => $id], MUST_EXIST);
    }

    /**
     * The standard configuration (plugin defaults, no files).
     *
     * @return array
     */
    public static function standard(): array {
        return [
            'format' => self::FORMAT,
            'version' => 2,
            'name' => self::STANDARD,
            'settings' => config::defaults(),
            'files' => [],
        ];
    }

    /**
     * Exports the current configuration incl. files.
     *
     * @param string $name
     * @return array
     */
    public static function export_current(string $name = ''): array {
        $settings = [];
        foreach (array_keys(config::defaults()) as $key) {
            $settings[$key] = config::get($key);
        }
        $files = [];
        foreach (config::file_settings() as $setting => $info) {
            foreach (config::get_stored_files($info['area']) as $file) {
                $files[$setting][] = [
                    'filename' => $file->get_filename(),
                    'mimetype' => $file->get_mimetype(),
                    'content' => base64_encode($file->get_content()),
                ];
            }
        }
        return [
            'format' => self::FORMAT,
            'version' => 2,
            'name' => $name,
            'exported' => date('c'),
            'settings' => $settings,
            'files' => $files,
        ];
    }

    /**
     * Saves the current configuration (overwrites a configuration with the same name).
     *
     * @param string $name
     * @return int Id.
     */
    public static function save_current(string $name): int {
        return self::store(self::export_current($name), $name);
    }

    /**
     * Stores configuration data.
     *
     * @param array $data
     * @param string $name
     * @return int
     */
    public static function store(array $data, string $name): int {
        global $DB, $USER;
        $name = trim(clean_param($name, PARAM_TEXT));
        if ($name === '' || \core_text::strtolower($name) === \core_text::strtolower(self::STANDARD)) {
            throw new \moodle_exception('preset_name_invalid', 'local_servicecenter');
        }
        $data['name'] = $name;
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $now = time();
        if ($existing = $DB->get_record(self::TABLE, ['name' => $name])) {
            $existing->data = $json;
            $existing->timemodified = $now;
            $existing->usermodified = $USER->id ?? 0;
            $DB->update_record(self::TABLE, $existing);
            return (int)$existing->id;
        }
        return (int)$DB->insert_record(self::TABLE, (object)[
            'name' => $name,
            'data' => $json,
            'usermodified' => $USER->id ?? 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
    }

    /**
     * Deletes a configuration.
     *
     * @param int $id
     */
    public static function delete(int $id): void {
        global $DB;
        if ($id > 0) {
            $DB->delete_records(self::TABLE, ['id' => $id]);
        }
    }

    /**
     * Validates and decodes a configuration (JSON). Older formats are converted.
     *
     * @param string $json
     * @return array
     */
    public static function decode(string $json): array {
        $json = preg_replace('/^\xEF\xBB\xBF/', '', $json);
        $data = json_decode($json, true);
        if (
            !is_array($data) || !in_array($data['format'] ?? '', [self::FORMAT, self::FORMAT_OLD], true)
            || !isset($data['settings']) || !is_array($data['settings'])
        ) {
            throw new \moodle_exception('preset_invalid', 'local_servicecenter');
        }
        $files = isset($data['files']) && is_array($data['files']) ? $data['files'] : [];
        // Version 1: single RSS URL / file.
        if (!empty($data['settings']['rss_url']) && !isset($data['settings']['feeds'])) {
            $data['settings']['feeds'] = [['title' => '', 'url' => $data['settings']['rss_url']]];
        }
        if (isset($files['rssfile']) && !isset($files['rssfiles'])) {
            $files['rssfiles'] = $files['rssfile'];
        }
        unset($data['settings']['rss_url'], $data['settings']['rss_source'], $files['rssfile']);
        foreach ($files as $key => $list) {
            // Single file objects are converted into lists.
            if (is_array($list) && isset($list['filename'])) {
                $files[$key] = [$list];
            }
        }
        $data['files'] = $files;
        $data['format'] = self::FORMAT;
        return $data;
    }

    /**
     * Applies a configuration. Settings forced in config.php are skipped.
     *
     * @param array $data
     * @return array ['applied' => int, 'skipped' => string[], 'warnings' => string[]]
     */
    public static function apply(array $data): array {
        $applied = 0;
        $skipped = [];
        $warnings = [];
        foreach (config::defaults() as $key => $default) {
            if (config::is_forced($key)) {
                $skipped[] = $key;
                continue;
            }
            $value = array_key_exists($key, $data['settings']) ? $data['settings'][$key] : $default;
            if (is_array($value)) {
                $value = config::encode_links(config::decode_links($value));
            } else if (is_bool($value)) {
                $value = (int)$value;
            }
            set_config($key, (string)$value, config::COMPONENT);
            $applied++;
        }

        $context = \context_system::instance();
        $fs = get_file_storage();
        foreach (config::file_settings() as $setting => $info) {
            if (config::is_forced($setting)) {
                $skipped[] = $setting;
                continue;
            }
            $fs->delete_area_files($context->id, config::COMPONENT, $info['area']);
            set_config($setting, '', config::COMPONENT);
            $list = $data['files'][$setting] ?? [];
            $first = '';
            foreach (array_slice(is_array($list) ? $list : [], 0, $info['maxfiles']) as $filedata) {
                $content = self::file_content($filedata, $setting, $warnings);
                if ($content === null) {
                    continue;
                }
                $filename = clean_param((string)$filedata['filename'], PARAM_FILE);
                if ($filename === '' || $fs->file_exists($context->id, config::COMPONENT, $info['area'], 0, '/', $filename)) {
                    $filename = uniqid($setting . '_') . '_' . $filename;
                }
                $fs->create_file_from_string([
                    'contextid' => $context->id,
                    'component' => config::COMPONENT,
                    'filearea' => $info['area'],
                    'itemid' => 0,
                    'filepath' => '/',
                    'filename' => $filename,
                ], $content);
                $first = $first !== '' ? $first : '/' . $filename;
            }
            set_config($setting, $first, config::COMPONENT);
        }
        self::purge_caches();
        return ['applied' => $applied, 'skipped' => $skipped, 'warnings' => $warnings];
    }

    /**
     * Content of a file in a configuration (embedded or downloaded).
     *
     * @param mixed $filedata
     * @param string $setting
     * @param array $warnings
     * @return string|null
     */
    protected static function file_content($filedata, string $setting, array &$warnings): ?string {
        if (!is_array($filedata) || empty($filedata['filename'])) {
            return null;
        }
        if (!empty($filedata['content'])) {
            $content = base64_decode($filedata['content'], true);
            return $content === false || $content === '' ? null : $content;
        }
        if (empty($filedata['url'])) {
            return null;
        }
        $url = clean_param($filedata['url'], PARAM_URL);
        $result = $url !== '' ? feed::download($url, 30) : ['content' => null];
        if ($result['content'] === null || $result['content'] === '') {
            $warnings[] = get_string('preset_file_download_failed', 'local_servicecenter', s($filedata['url']));
            if ($setting === 'iconfile' && !config::is_forced('iconurl') && $url !== '') {
                // Fallback: use the remote URL directly.
                set_config('iconurl', $url, config::COMPONENT);
            }
            return null;
        }
        return $result['content'];
    }

    /**
     * Purges caches after a configuration change.
     */
    public static function purge_caches(): void {
        feed::purge();
        \cache::make(config::COMPONENT, 'compiledcss')->purge();
    }
}
