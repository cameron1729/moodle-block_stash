<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Tests for the stash persistent.
 *
 * This file was created in conjunction with OpenAI's Codex.
 *
 * @package    block_stash
 * @category   test
 * @copyright  2025 Cameron Ball <cameron@cameron1729.xyz>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
global $CFG;

use block_stash\stash;
use block_stash\trade;

/**
 * Tests for the stash persistent.
 *
 * @package    block_stash
 * @category   test
 */
class stash_test extends advanced_testcase {

    /**
     * Ensure we can detect items and retrieve the stash through related entities.
     */
    public function test_has_items_and_related_lookups() {
        $this->resetAfterTest();

        $datagenerator = $this->getDataGenerator();
        $stashgenerator = $datagenerator->get_plugin_generator('block_stash');

        $course = $datagenerator->create_course();
        $othercourse = $datagenerator->create_course();
        $stash = $stashgenerator->create_stash(['courseid' => $course->id]);

        $this->assertFalse($stash->has_items());

        $item = $stashgenerator->create_item(['stash' => $stash]);
        $drop = $stashgenerator->create_drop(['item' => $item]);

        $this->assertTrue($stash->has_items());
        $this->assertTrue(stash::course_has_item($course->id, $item->get_id()));
        $this->assertFalse(stash::course_has_item($othercourse->id, $item->get_id()));

        $stashfromitem = stash::get_by_itemid($item->get_id());
        $this->assertEquals($stash->get_id(), $stashfromitem->get_id());

        $stashfromdrop = stash::get_by_dropid($drop->get_id());
        $this->assertEquals($stash->get_id(), $stashfromdrop->get_id());

        $trade = new trade(null, (object) [
            'stashid' => $stash->get_id(),
            'name' => 'Example trade',
            'losstitle' => 'Lose',
            'gaintitle' => 'Gain',
        ]);
        $trade->create();

        $stashfromtrade = stash::get_by_tradeid($trade->get_id());
        $this->assertEquals($stash->get_id(), $stashfromtrade->get_id());
    }
}
