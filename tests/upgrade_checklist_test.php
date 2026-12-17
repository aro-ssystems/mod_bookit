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

namespace mod_bookit;

use advanced_testcase;

/**
 * Tests for the upgrade step of the checklist.
 *
 * @package     mod_bookit
 * @copyright   2026 ssystems GmbH <oss@ssystems.de>
 * @author      Andreas Rosenthal
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      ::xmldb_bookit_upgrade
 */
final class upgrade_checklist_test extends advanced_testcase {
    /** @var int Version of release 1.0.0, the state every upgrade starts from. */
    private const RELEASE_VERSION = 2026102600;

    /**
     * Load the upgrade script.
     *
     * @return void
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->dirroot . '/mod/bookit/db/upgrade.php');
        require_once($CFG->libdir . '/upgradelib.php');
    }

    /**
     * Run the upgrade as if release 1.0.0 was installed.
     *
     * @return bool
     */
    private function upgrade_from_release(): bool {
        // The savepoint refuses to go backwards, so the stored version has to be the old one.
        set_config('version', self::RELEASE_VERSION, 'mod_bookit');
        return xmldb_bookit_upgrade(self::RELEASE_VERSION);
    }

    /**
     * Checklist items keep their data, deactivated items stay deactivated.
     *
     * @return void
     */
    public function test_checklist_items_stay_untouched(): void {
        global $DB;
        $this->resetAfterTest(true);
        $ids = [];
        foreach ([1, 0] as $active) {
            $ids[] = $DB->insert_record('bookit_checklist_item', (object)[
                'masterid' => 1,
                'title' => 'Item ' . $active,
                'itemtype' => 1,
                'active' => $active,
                'usermodified' => 2,
                'timecreated' => time(),
                'timemodified' => time(),
            ]);
        }
        $before = $DB->get_records_list('bookit_checklist_item', 'id', $ids, 'id ASC');

        $this->upgrade_from_release();

        $after = $DB->get_records_list('bookit_checklist_item', 'id', $ids, 'id ASC');
        $this->assertEquals($before, $after);
        $this->assertEquals([1, 0], array_values(array_map(fn($item) => (int)$item->active, $after)));
    }
}
