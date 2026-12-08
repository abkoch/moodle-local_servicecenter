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

namespace local_servicecenter\output;

use core_text;
use local_servicecenter\config;
use local_servicecenter\feed;

/**
 * Template data of the news view (used by the news page and the news overlay).
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class newspage {
    /**
     * Title of the news.
     *
     * @return string
     */
    public static function title(): string {
        $title = trim((string)config::get('news_title'));
        return $title !== '' ? format_string($title) : get_string('news', 'local_servicecenter');
    }

    /**
     * Template data of an item.
     *
     * @param array $entry
     * @return array
     */
    protected static function item(array $entry): array {
        $dateformat = get_string('strftimedaydatetime', 'langconfig');
        $shortformat = get_string('strftimedatefullshort', 'langconfig');
        $search = core_text::strtolower($entry['title'] . ' ' . $entry['summary'] . ' ' . $entry['source'] . ' ' .
            implode(' ', $entry['categories']));
        return [
            'id' => $entry['id'],
            'title' => s($entry['title']),
            'sorttitle' => core_text::strtolower($entry['title']),
            'search' => s($search),
            'time' => (int)$entry['timestamp'],
            'link' => $entry['link'],
            'image' => $entry['image'],
            'summary' => s($entry['summary']),
            'content' => $entry['content'],
            'hascontent' => trim(strip_tags($entry['content'], '<img><iframe><video>')) !== '',
            'author' => s($entry['author']),
            'source' => s($entry['source']),
            'sourcekey' => $entry['sourcekey'],
            'date' => $entry['timestamp'] ? userdate($entry['timestamp'], $dateformat) : '',
            'shortdate' => $entry['timestamp'] ? userdate($entry['timestamp'], $shortformat) : '',
            'iso' => $entry['timestamp'] ? date('c', $entry['timestamp']) : '',
            'categories' => array_map(function ($c) {
                return ['name' => s($c)];
            }, $entry['categories']),
            'hascategories' => !empty($entry['categories']),
        ];
    }

    /**
     * Context of the template local_servicecenter/news.
     *
     * @param string $itemid Initially shown item (empty = first).
     * @param string $returnurl Page to return to (news page only).
     * @param bool $overlay Rendered inside the overlay.
     * @return array
     */
    public static function export(string $itemid = '', string $returnurl = '', bool $overlay = false): array {
        $data = feed::get_data();
        $groups = [];
        $articles = [];
        if ($data['grouped']) {
            foreach ($data['sources'] as $source) {
                $items = array_map([self::class, 'item'], $source['items']);
                if ($items) {
                    $groups[] = [
                        'key' => $source['key'],
                        'title' => s($source['title']),
                        'showheader' => true,
                        'items' => $items,
                        'count' => count($items),
                    ];
                    $articles = array_merge($articles, $items);
                }
            }
        } else {
            $articles = array_map([self::class, 'item'], $data['items']);
            if ($articles) {
                $groups[] = [
                    'key' => 'all',
                    'title' => '',
                    'showheader' => false,
                    'items' => $articles,
                    'count' => count($articles),
                ];
            }
        }
        $sources = [];
        $errors = [];
        foreach ($data['sources'] as $source) {
            $sources[] = ['key' => $source['key'], 'title' => s($source['title']), 'count' => count($source['items'])];
            if ($source['error'] !== null) {
                $errors[] = ['message' => s($source['title']) . ': ' . s($source['error'])];
            }
        }
        $ids = array_column($articles, 'id');
        $active = in_array($itemid, $ids, true) ? $itemid : ($ids[0] ?? '');
        $oldest = config::get('news_sort') === 'oldest';
        return [
            'title' => self::title(),
            'overlay' => $overlay,
            'groups' => $groups,
            'articles' => $articles,
            'sources' => $sources,
            'multiplesources' => count($data['sources']) > 1,
            'grouped' => $data['grouped'],
            'hasitems' => !empty($articles),
            'total' => count($articles),
            'errors' => $errors,
            'nosource' => !config::has_news_source(),
            'returnurl' => $returnurl,
            'sortoldest' => $oldest,
            'active' => $active,
        ];
    }
}
