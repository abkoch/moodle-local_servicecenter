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
 * Loads, parses, caches and combines the configured RSS / Atom feeds.
 *
 * @package    local_servicecenter
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class feed {
    /** @var string Media RSS namespace. */
    public const NS_MEDIA = 'http://search.yahoo.com/mrss/';
    /** @var string Content namespace. */
    public const NS_CONTENT = 'http://purl.org/rss/1.0/modules/content/';
    /** @var string Dublin core namespace. */
    public const NS_DC = 'http://purl.org/dc/elements/1.1/';
    /** @var string Atom namespace. */
    public const NS_ATOM = 'http://www.w3.org/2005/Atom';

    /**
     * Configured sources (URLs first, then uploaded files) in the configured order.
     *
     * @return array List of ['key', 'type', 'title', 'url', 'file']
     */
    public static function get_sources(): array {
        $sources = [];
        foreach (config::get_feed_urls() as $feed) {
            $host = (string)parse_url($feed['url'], PHP_URL_HOST);
            $sources[] = [
                'key' => 'u' . substr(sha1($feed['url']), 0, 10),
                'type' => 'url',
                'title' => $feed['title'],
                'fallbacktitle' => preg_replace('/^www\./', '', $host),
                'url' => $feed['url'],
                'file' => null,
            ];
        }
        foreach (config::get_stored_files('rssfiles') as $file) {
            $sources[] = [
                'key' => 'f' . substr($file->get_contenthash(), 0, 10),
                'type' => 'file',
                'title' => '',
                'fallbacktitle' => pathinfo($file->get_filename(), PATHINFO_FILENAME),
                'url' => '',
                'file' => $file,
            ];
        }
        return $sources;
    }

    /**
     * Returns all sources with their items and the combined item list in display order.
     *
     * @return array ['grouped' => bool, 'sources' => array, 'items' => array]
     */
    public static function get_data(): array {
        $grouped = config::get('news_display') === 'grouped';
        $oldest = config::get('news_sort') === 'oldest';
        $max = max(1, (int)config::get('rss_maxitems'));
        $sources = [];
        $all = [];
        foreach (self::get_sources() as $index => $source) {
            $data = self::load_source($source);
            $title = $source['title'] !== '' ? $source['title'] : $data['title'];
            $title = $title !== '' ? $title : $source['fallbacktitle'];
            $items = array_slice($data['items'], 0, $max);
            foreach ($items as &$item) {
                $item['source'] = $title;
                $item['sourcekey'] = $source['key'];
                $item['sourceindex'] = $index;
                $item['id'] = substr(sha1($source['key'] . '|' . $item['link'] . '|' . $item['title'] . '|' .
                    $item['timestamp']), 0, 12);
            }
            unset($item);
            $items = self::sort_items($items, $oldest);
            $sources[] = [
                'key' => $source['key'],
                'type' => $source['type'],
                'title' => $title,
                'url' => $source['url'],
                'error' => $data['error'],
                'items' => $items,
            ];
            $all = array_merge($all, $items);
        }
        if (!$grouped) {
            $all = self::sort_items($all, $oldest);
        }
        return ['grouped' => $grouped, 'sources' => $sources, 'items' => $all];
    }

    /**
     * Sorts items by date (stable for items without date).
     *
     * @param array $items
     * @param bool $oldestfirst
     * @return array
     */
    public static function sort_items(array $items, bool $oldestfirst = false): array {
        $order = array_keys($items);
        $times = array_column($items, 'timestamp');
        array_multisort($times, $oldestfirst ? SORT_ASC : SORT_DESC, $order, SORT_ASC, $items);
        return array_values($items);
    }

    /**
     * Purges the feed cache.
     */
    public static function purge(): void {
        \cache::make(config::COMPONENT, 'feed')->purge();
    }

    /**
     * Loads a source (cached).
     *
     * @param array $source
     * @return array ['title' => string, 'items' => array, 'error' => ?string]
     */
    protected static function load_source(array $source): array {
        $cache = \cache::make(config::COMPONENT, 'feed');
        $id = $source['type'] === 'file' ? $source['file']->get_contenthash() : $source['url'];
        $key = 's' . sha1($source['type'] . '|' . $id);
        $ttl = max(60, (int)config::get('rss_cachettl'));
        $cached = $cache->get($key);
        if ($cached && ($cached['time'] + $ttl) > time()) {
            return $cached['data'];
        }
        $error = null;
        $xml = null;
        if ($source['type'] === 'file') {
            $xml = $source['file']->get_content();
        } else {
            $result = self::download($source['url']);
            $xml = $result['content'];
            $error = $result['error'];
        }
        if ($xml === null || trim($xml) === '') {
            if ($cached) {
                // Keep stale data and retry in five minutes.
                $cached['time'] = time() - $ttl + 300;
                $cache->set($key, $cached);
                return $cached['data'];
            }
            $data = ['title' => '', 'items' => [], 'error' => $error ?? get_string('news_error_fetch', config::COMPONENT)];
            $cache->set($key, ['time' => time() - $ttl + 300, 'data' => $data]);
            return $data;
        }
        $data = self::parse($xml);
        $cache->set($key, ['time' => time(), 'data' => $data]);
        return $data;
    }

    /**
     * Downloads a feed.
     *
     * @param string $url
     * @param int $timeout
     * @return array ['content' => ?string, 'status' => int, 'error' => ?string, 'duration' => int]
     */
    public static function download(string $url, int $timeout = 15): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $start = microtime(true);
        $curl = new \curl(['ignoresecurity' => false]);
        $curl->setHeader(['Accept: application/rss+xml, application/atom+xml, application/xml, text/xml']);
        $content = $curl->get($url, [], ['CURLOPT_TIMEOUT' => $timeout, 'CURLOPT_CONNECTTIMEOUT' => 8]);
        $info = $curl->get_info();
        $status = (int)($info['http_code'] ?? 0);
        $duration = (int)round((microtime(true) - $start) * 1000);
        $error = null;
        if ($curl->get_errno()) {
            $error = $curl->error;
            $content = null;
        } else if ($status >= 400 || $status === 0) {
            $error = 'HTTP ' . $status;
            $content = null;
        }
        return ['content' => $content, 'status' => $status, 'error' => $error, 'duration' => $duration];
    }

    /**
     * Checks a feed URL without cache (used by the admin overview).
     *
     * @param string $url
     * @return array ['ok' => bool, 'status' => int, 'items' => int, 'duration' => int, 'title' => string, 'message' => string]
     */
    public static function check_url(string $url): array {
        $result = self::download($url, 10);
        if ($result['content'] === null) {
            return [
                'ok' => false,
                'status' => $result['status'],
                'items' => 0,
                'duration' => $result['duration'],
                'title' => '',
                'message' => (string)$result['error'],
            ];
        }
        $data = self::parse($result['content']);
        return [
            'ok' => $data['error'] === null,
            'status' => $result['status'],
            'items' => count($data['items']),
            'duration' => $result['duration'],
            'title' => $data['title'],
            'message' => (string)$data['error'],
        ];
    }

    /**
     * Parses RSS 2.0, RSS 1.0 (RDF) or Atom.
     *
     * @param string $xml
     * @return array ['title' => string, 'items' => array, 'error' => ?string]
     */
    public static function parse(string $xml): array {
        $previous = libxml_use_internal_errors(true);
        $xml = preg_replace('/^\xEF\xBB\xBF/', '', ltrim($xml));
        $doc = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if ($doc === false) {
            return ['title' => '', 'items' => [], 'error' => get_string('news_error_parse', config::COMPONENT)];
        }

        $items = [];
        $title = '';
        if ($doc->getName() === 'feed') {
            $atom = $doc->children(self::NS_ATOM);
            if (!count($atom)) {
                $atom = $doc->children();
            }
            $title = (string)$atom->title;
            foreach ($atom->entry as $entry) {
                $items[] = self::parse_atom_entry($entry);
            }
        } else {
            $channel = isset($doc->channel) ? $doc->channel : null;
            $title = $channel ? (string)$channel->title : '';
            $nodes = ($channel && isset($channel->item)) ? $channel->item : $doc->item;
            if ($nodes) {
                foreach ($nodes as $node) {
                    $items[] = self::parse_rss_item($node);
                }
            }
        }
        $items = array_values(array_filter($items, function ($item) {
            return $item['title'] !== '' || $item['content'] !== '';
        }));
        return ['title' => trim($title), 'items' => self::sort_items($items), 'error' => null];
    }

    /**
     * Parses an RSS item.
     *
     * @param \SimpleXMLElement $node
     * @return array
     */
    protected static function parse_rss_item(\SimpleXMLElement $node): array {
        $dc = $node->children(self::NS_DC);
        $content = $node->children(self::NS_CONTENT);
        $html = trim((string)($content->encoded ?? ''));
        $description = trim((string)$node->description);
        if ($html === '') {
            $html = $description;
        }
        $date = (string)$node->pubDate;
        if ($date === '' && isset($dc->date)) {
            $date = (string)$dc->date;
        }
        $author = trim((string)$node->author);
        if ($author === '' && isset($dc->creator)) {
            $author = trim((string)$dc->creator);
        }
        $categories = [];
        foreach ($node->category as $cat) {
            $categories[] = trim((string)$cat);
        }
        return self::build_item([
            'title' => (string)$node->title,
            'link' => (string)$node->link,
            'date' => $date,
            'author' => $author,
            'html' => $html,
            'summary' => $description,
            'image' => self::find_image($node, $html . ' ' . $description),
            'categories' => $categories,
        ]);
    }

    /**
     * Parses an Atom entry.
     *
     * @param \SimpleXMLElement $entry
     * @return array
     */
    protected static function parse_atom_entry(\SimpleXMLElement $entry): array {
        $link = '';
        foreach ($entry->link as $l) {
            $rel = (string)$l->attributes()->rel;
            if ($rel === '' || $rel === 'alternate') {
                $link = (string)$l->attributes()->href;
                break;
            }
        }
        $html = trim((string)$entry->content);
        $summary = trim((string)$entry->summary);
        if ($html === '') {
            $html = $summary;
        }
        $date = (string)$entry->published;
        if ($date === '') {
            $date = (string)$entry->updated;
        }
        $categories = [];
        foreach ($entry->category as $cat) {
            $label = trim((string)$cat->attributes()->label);
            $categories[] = $label !== '' ? $label : trim((string)$cat->attributes()->term);
        }
        return self::build_item([
            'title' => (string)$entry->title,
            'link' => $link,
            'date' => $date,
            'author' => isset($entry->author->name) ? trim((string)$entry->author->name) : '',
            'html' => $html,
            'summary' => $summary,
            'image' => self::find_image($entry, $html . ' ' . $summary),
            'categories' => $categories,
        ]);
    }

    /**
     * Finds the best image: the widest known candidate, otherwise media:content, enclosure, image in the content,
     * thumbnail.
     *
     * @param \SimpleXMLElement $node
     * @param string $html
     * @return string
     */
    protected static function find_image(\SimpleXMLElement $node, string $html): string {
        $candidates = [];
        $add = function (string $url, int $width, int $priority) use (&$candidates) {
            $url = trim($url);
            if ($url !== '') {
                $candidates[] = ['url' => $url, 'width' => $width, 'priority' => $priority];
            }
        };
        $media = $node->children(self::NS_MEDIA);
        if (count($media)) {
            $contents = [];
            foreach ($media->content as $mc) {
                $contents[] = $mc;
            }
            if (isset($media->group)) {
                foreach ($media->group->children(self::NS_MEDIA)->content as $mc) {
                    $contents[] = $mc;
                }
            }
            foreach ($contents as $mc) {
                $attr = $mc->attributes();
                $medium = (string)$attr->medium;
                $type = (string)$attr->type;
                if ($medium === 'image' || strpos($type, 'image/') === 0 || ($medium === '' && $type === '')) {
                    $add((string)$attr->url, (int)$attr->width, 1);
                }
            }
            foreach ($media->thumbnail as $thumb) {
                $add((string)$thumb->attributes()->url, (int)$thumb->attributes()->width, 4);
            }
        }
        foreach ($node->enclosure as $enc) {
            $type = (string)$enc->attributes()->type;
            if ($type === '' || strpos($type, 'image/') === 0) {
                $add((string)$enc->attributes()->url, 0, 2);
            }
        }
        foreach ($node->link as $l) {
            if ((string)$l->attributes()->rel === 'enclosure' && strpos((string)$l->attributes()->type, 'image/') === 0) {
                $add((string)$l->attributes()->href, 0, 2);
            }
        }
        if (preg_match_all('/<img\b[^>]*>/i', $html, $imgs)) {
            foreach ($imgs[0] as $img) {
                if (preg_match('/\ssrc\s*=\s*["\']([^"\']+)["\']/i', $img, $src)) {
                    $width = preg_match('/\swidth\s*=\s*["\']?(\d+)/i', $img, $w) ? (int)$w[1] : 0;
                    $add(html_entity_decode($src[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), $width, 3);
                }
            }
        }
        if (!$candidates) {
            return '';
        }
        usort($candidates, function ($a, $b) {
            return [$b['width'], $a['priority']] <=> [$a['width'], $b['priority']];
        });
        return $candidates[0]['url'];
    }

    /**
     * Converts HTML into a short plain text (without image alt texts such as "[Vorschaubild]").
     *
     * @param string $html
     * @return string
     */
    public static function plain_text(string $html): string {
        $html = preg_replace('/<(img|figure|picture|video|audio|iframe|script|style)\b[^>]*>(.*?<\/\1>)?/is', ' ', $html);
        $text = html_to_text($html, 0, false);
        $text = preg_replace('/\[[^\]]*\]\([^)]*\)/u', '', $text);
        $text = preg_replace('/^\s*\[[^\]]*\]\s*/u', '', $text);
        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Builds a sanitised item.
     *
     * @param array $raw title, link, date, author, html, summary, image, categories
     * @return array
     */
    protected static function build_item(array $raw): array {
        $timestamp = $raw['date'] !== '' ? (int)strtotime($raw['date']) : 0;
        $image = clean_param(trim($raw['image']), PARAM_URL);
        $content = $raw['html'] !== '' ? clean_text($raw['html'], FORMAT_HTML) : '';
        if ($content !== '') {
            // Remove the lead image (shown separately) and a following line break.
            if ($image !== '') {
                $quoted = preg_quote($image, '/');
                $content = preg_replace('/<img[^>]+src\s*=\s*["\']' . $quoted . '["\'][^>]*>\s*(<br\s*\/?>)?/i', '', $content, 1);
            }
            // Generic alt texts must not appear as tooltip or text.
            $content = preg_replace('/\s(title)\s*=\s*"[^"]*"/i', '', $content);
        }
        $plain = self::plain_text($raw['summary'] !== '' ? $raw['summary'] : $raw['html']);
        return [
            'title' => trim(html_entity_decode(strip_tags($raw['title']), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            'link' => clean_param(trim($raw['link']), PARAM_URL),
            'timestamp' => max(0, $timestamp),
            'author' => trim(strip_tags($raw['author'])),
            'image' => $image,
            'summary' => shorten_text($plain, 220),
            'content' => $content,
            'categories' => array_values(array_filter(array_unique($raw['categories']))),
        ];
    }
}
