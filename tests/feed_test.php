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
 * Tests of the feed parser.
 *
 * @package    local_servicecenter
 * @category   test
 * @author     Andreas Koch (abkoch@posteo.de)
 * @copyright  2026 Andreas Koch (abkoch@posteo.de)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_servicecenter\feed
 */
final class feed_test extends \advanced_testcase {
    /**
     * Reads a fixture.
     *
     * @param string $name
     * @return string
     */
    protected function fixture(string $name): string {
        return file_get_contents(__DIR__ . '/fixtures/' . $name);
    }

    /**
     * RSS 2.0: order, image, author, categories, summary without image alt texts.
     */
    public function test_parse_rss2(): void {
        $data = feed::parse($this->fixture('rss2.xml'));
        $this->assertNull($data['error']);
        $this->assertSame('Example feed', $data['title']);
        $this->assertCount(2, $data['items']);

        $first = $data['items'][0];
        $this->assertSame('Newer news', $first['title']);
        $this->assertSame('https://example.org/news/2', $first['link']);
        $this->assertSame('https://example.org/img/lead.jpeg', $first['image']);
        $this->assertSame('Editorial team', $first['author']);
        $this->assertSame(['Courses'], $first['categories']);
        $this->assertStringContainsString('Welcome to the new term!', $first['summary']);
        $this->assertStringNotContainsString('Vorschaubild', $first['summary']);
        // The lead image is shown separately and removed from the content.
        $this->assertStringNotContainsString('lead.jpeg', $first['content']);

        $this->assertSame('Older news', $data['items'][1]['title']);
        $this->assertSame('', $data['items'][1]['image']);
    }

    /**
     * Atom feeds.
     */
    public function test_parse_atom(): void {
        $data = feed::parse($this->fixture('atom.xml'));
        $this->assertNull($data['error']);
        $this->assertSame('Atom example', $data['title']);
        $this->assertCount(1, $data['items']);
        $item = $data['items'][0];
        $this->assertSame('Atom entry', $item['title']);
        $this->assertSame('https://example.org/atom/1', $item['link']);
        $this->assertSame('Jane Doe', $item['author']);
        $this->assertSame(['News'], $item['categories']);
        $this->assertSame('Summary of the entry', $item['summary']);
    }

    /**
     * Invalid XML returns an error and no items.
     */
    public function test_parse_invalid(): void {
        $data = feed::parse('<rss><channel><item><title>broken');
        $this->assertNotNull($data['error']);
        $this->assertSame([], $data['items']);
    }

    /**
     * The widest image wins.
     */
    public function test_image_choice(): void {
        $xml = '<rss xmlns:media="http://search.yahoo.com/mrss/"><channel><item><title>T</title>' .
            '<description><![CDATA[<img src="https://example.org/small.jpg" width="120">' .
            '<img src="https://example.org/big.jpg" width="900">]]></description>' .
            '<media:thumbnail url="https://example.org/thumb.jpg" width="150"/></item></channel></rss>';
        $data = feed::parse($xml);
        $this->assertSame('https://example.org/big.jpg', $data['items'][0]['image']);
    }

    /**
     * Sorting by date.
     */
    public function test_sort_items(): void {
        $items = [['timestamp' => 10, 'title' => 'a'], ['timestamp' => 30, 'title' => 'b'], ['timestamp' => 20, 'title' => 'c']];
        $this->assertSame(['b', 'c', 'a'], array_column(feed::sort_items($items), 'title'));
        $this->assertSame(['a', 'c', 'b'], array_column(feed::sort_items($items, true), 'title'));
    }

    /**
     * Uploaded RSS files are used as sources.
     */
    public function test_file_source(): void {
        $this->resetAfterTest();
        $fs = get_file_storage();
        $fs->create_file_from_string([
            'contextid' => \context_system::instance()->id,
            'component' => 'local_servicecenter',
            'filearea' => 'rssfiles',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'example.xml',
        ], $this->fixture('rss2.xml'));
        set_config('feeds', '[]', 'local_servicecenter');

        $this->assertTrue(config::has_news_source());
        $data = feed::get_data();
        $this->assertCount(1, $data['sources']);
        $this->assertSame('Example feed', $data['sources'][0]['title']);
        $this->assertCount(2, $data['items']);
        $this->assertSame('Example feed', $data['items'][0]['source']);
        $this->assertNotEmpty($data['items'][0]['id']);
    }
}
