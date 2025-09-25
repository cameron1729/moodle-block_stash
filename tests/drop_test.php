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
 * Tests for the drop persistent.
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

use block_stash\drop;
use block_stash\drop_pickup;

/**
 * Tests for the drop persistent.
 *
 * @package    block_stash
 * @category   test
 */
class drop_test extends advanced_testcase {

    /**
     * Ensure the pickup rules are enforced before a user can collect an item.
     */
    public function test_can_pickup_rules() {
        $this->resetAfterTest();

        $datagenerator = $this->getDataGenerator();
        $stashgenerator = $datagenerator->get_plugin_generator('block_stash');

        $course = $datagenerator->create_course();
        $user = $datagenerator->create_user();
        $stash = $stashgenerator->create_stash(['courseid' => $course->id]);
        $item = $stashgenerator->create_item(['stash' => $stash]);
        $drop = $stashgenerator->create_drop([
            'item' => $item,
            'maxpickup' => 2,
            'pickupinterval' => HOURSECS,
        ]);

        $relation = drop_pickup::get_relation($drop->get_id(), $user->id);
        $relation->set_pickupcount(0);
        $relation->set_lastpickup(time() - DAYSECS);
        $this->assertTrue($drop->can_pickup($relation));

        $relation->set_pickupcount(2);
        $this->assertFalse($drop->can_pickup($relation));

        $relation->set_pickupcount(1);
        $relation->set_lastpickup(time());
        $this->assertFalse($drop->can_pickup($relation));

        $drop->set_maxpickup(null);
        $drop->set_pickupinterval(0);
        $this->assertTrue($drop->can_pickup($relation));
    }

    /**
     * Ensure hashcode lookups require a single match and behave when the hash is missing.
     */
    public function test_get_by_hashcode_portion() {
        $this->resetAfterTest();

        $datagenerator = $this->getDataGenerator();
        $stashgenerator = $datagenerator->get_plugin_generator('block_stash');

        $course = $datagenerator->create_course();
        $stash = $stashgenerator->create_stash(['courseid' => $course->id]);
        $item = $stashgenerator->create_item(['stash' => $stash]);

        $match = $stashgenerator->create_drop([
            'item' => $item,
            'hashcode' => 'ABC111',
        ]);
        $stashgenerator->create_drop([
            'item' => $item,
            'hashcode' => 'XYZ999',
        ]);

        $result = drop::get_by_hashcode_portion($stash->get_id(), 'ABC111');
        $this->assertEquals($match->get_id(), $result->get_id());

        try {
            drop::get_by_hashcode_portion($stash->get_id(), 'MISSING');
            $this->fail('Expected \dml_missing_record_exception to be thrown.');
        } catch (\dml_missing_record_exception $ex) {
            // Expected exception.
        }

        $stashgenerator->create_drop([
            'item' => $item,
            'hashcode' => 'ABC222',
        ]);

        $this->expectException(\dml_multiple_records_exception::class);
        drop::get_by_hashcode_portion($stash->get_id(), 'ABC');
    }
}
