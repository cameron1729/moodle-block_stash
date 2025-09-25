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
 * Tests for the user item persistent.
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

use block_stash\user_item;

/**
 * Tests for the user item persistent.
 *
 * @package    block_stash
 * @category   test
 */
class user_item_test extends advanced_testcase {

    /**
     * Ensure user item visibility is respected and helper methods reflect stored values.
     */
    public function test_get_all_in_stash_visibility() {
        $this->resetAfterTest();

        $datagenerator = $this->getDataGenerator();
        $stashgenerator = $datagenerator->get_plugin_generator('block_stash');

        $course = $datagenerator->create_course();
        $user = $datagenerator->create_user();
        $stash = $stashgenerator->create_stash(['courseid' => $course->id]);
        $visibleitem = $stashgenerator->create_item(['stash' => $stash]);
        $hiddenitem = $stashgenerator->create_item(['stash' => $stash]);

        $visibleuseritem = $stashgenerator->create_user_item([
            'item' => $visibleitem,
            'userid' => $user->id,
            'quantity' => 3,
        ]);
        $hiddenuseritem = $stashgenerator->create_user_item([
            'item' => $hiddenitem,
            'userid' => $user->id,
            'quantity' => null,
        ]);

        $visiblepersistent = new user_item($visibleuseritem->get_id());
        $hiddenpersistent = new user_item($hiddenuseritem->get_id());
        $this->assertTrue($visiblepersistent->has_stock());
        $this->assertTrue($visiblepersistent->is_visible());
        $this->assertFalse($hiddenpersistent->has_stock());
        $this->assertFalse($hiddenpersistent->is_visible());

        $visibleonly = user_item::get_all_in_stash($user->id, $stash->get_id());
        $this->assertCount(1, $visibleonly);
        $this->assertArrayHasKey($visibleitem->get_id(), $visibleonly);

        $allitems = user_item::get_all_in_stash($user->id, $stash->get_id(), false);
        $this->assertCount(2, $allitems);
        $this->assertArrayHasKey($hiddenitem->get_id(), $allitems);
        $this->assertFalse($allitems[$hiddenitem->get_id()]->useritem->is_visible());
    }

    /**
     * Ensure scarce item lookups and deletion helper behave as expected.
     */
    public function test_scarce_items_and_deletion() {
        $this->resetAfterTest();

        $datagenerator = $this->getDataGenerator();
        $stashgenerator = $datagenerator->get_plugin_generator('block_stash');

        $course = $datagenerator->create_course();
        $user = $datagenerator->create_user();
        $stash = $stashgenerator->create_stash(['courseid' => $course->id]);
        $scarceitem = $stashgenerator->create_item([
            'stash' => $stash,
            'amountlimit' => 5,
            'currentamount' => 5,
        ]);
        $regularitem = $stashgenerator->create_item(['stash' => $stash]);

        $scarceuseritem = $stashgenerator->create_user_item([
            'item' => $scarceitem,
            'userid' => $user->id,
            'quantity' => 1,
        ]);
        $regularuseritem = $stashgenerator->create_user_item([
            'item' => $regularitem,
            'userid' => $user->id,
            'quantity' => 1,
        ]);
        $otheruser = $datagenerator->create_user();
        $otherusersameitem = $stashgenerator->create_user_item([
            'item' => $regularitem,
            'userid' => $otheruser->id,
            'quantity' => 2,
        ]);

        $scarceitems = user_item::get_all_scarce_in_stash($user->id, $stash->get_id());
        $this->assertCount(1, $scarceitems);
        $scarceentry = reset($scarceitems);
        $this->assertEquals($scarceitem->get_id(), $scarceentry->item->get_id());

        $othercourse = $datagenerator->create_course();
        $otherstash = $stashgenerator->create_stash(['courseid' => $othercourse->id]);
        $otheritem = $stashgenerator->create_item(['stash' => $otherstash]);
        $otheruseritem = $stashgenerator->create_user_item([
            'item' => $otheritem,
            'userid' => $user->id,
            'quantity' => 2,
        ]);

        user_item::delete_all_for_user_in_stash($user->id, $stash->get_id());
        $this->assertFalse(user_item::record_exists($scarceuseritem->get_id()));
        $this->assertFalse(user_item::record_exists($regularuseritem->get_id()));
        $this->assertTrue(user_item::record_exists($otherusersameitem->get_id()));
        $this->assertTrue(user_item::record_exists($otheruseritem->get_id()));
    }
}
