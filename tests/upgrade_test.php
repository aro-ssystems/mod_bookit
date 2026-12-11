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
 * Tests for the upgrade steps that follow release 1.0.0.
 *
 * @package     mod_bookit
 * @copyright   2026 ssystems GmbH <oss@ssystems.de>
 * @author      Andreas Rosenthal
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      ::xmldb_bookit_upgrade
 */
final class upgrade_test extends advanced_testcase {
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
     * Replace all rooms by the given ones.
     *
     * @param array $rooms List of [name, shortname].
     * @return int[] Room ids in the given order.
     */
    private function set_rooms(array $rooms): array {
        global $DB;
        $DB->delete_records('bookit_room');
        $ids = [];
        foreach ($rooms as [$name, $shortname]) {
            $ids[] = (int)$DB->insert_record('bookit_room', (object)[
                'name' => $name,
                'shortname' => $shortname,
                'eventcolor' => '#3a87ad',
                'active' => 1,
                'seats' => 10,
                'usermodified' => 2,
                'timecreated' => time(),
                'timemodified' => time(),
            ]);
        }
        return $ids;
    }

    /**
     * The upgrade succeeds and stores the version of the plugin.
     *
     * @return void
     */
    public function test_upgrade_reaches_plugin_version(): void {
        global $CFG;
        $this->resetAfterTest(true);

        $plugin = new \stdClass();
        require($CFG->dirroot . '/mod/bookit/version.php');

        $this->assertTrue($this->upgrade_from_release());
        $this->assertGreaterThan(self::RELEASE_VERSION, (int)get_config('mod_bookit', 'version'));
        $this->assertLessThanOrEqual((int)$plugin->version, (int)get_config('mod_bookit', 'version'));
    }

    /**
     * The default room of the installation gets the default shortname.
     *
     * @return void
     */
    public function test_default_room_without_shortname_gets_default_shortname(): void {
        global $DB;
        $this->resetAfterTest(true);
        [$defaultid, $otherid] = $this->set_rooms([['Default room', ''], ['Lecture hall', 'LH1']]);

        $this->upgrade_from_release();

        $this->assertSame('DFLT', $DB->get_field('bookit_room', 'shortname', ['id' => $defaultid]));
        $this->assertSame('LH1', $DB->get_field('bookit_room', 'shortname', ['id' => $otherid]));
    }

    /**
     * A missing shortname is handled like an empty one.
     *
     * @return void
     */
    public function test_default_room_with_null_shortname_gets_default_shortname(): void {
        global $DB;
        $this->resetAfterTest(true);
        [$defaultid] = $this->set_rooms([['Default room', null]]);

        $this->upgrade_from_release();

        $this->assertSame('DFLT', $DB->get_field('bookit_room', 'shortname', ['id' => $defaultid]));
    }

    /**
     * Rooms the upgrade must not touch.
     *
     * @dataProvider untouched_rooms_provider
     * @param array $rooms List of [name, shortname].
     * @return void
     */
    public function test_other_rooms_stay_untouched(array $rooms): void {
        global $DB;
        $this->resetAfterTest(true);
        $ids = $this->set_rooms($rooms);

        $this->upgrade_from_release();

        foreach ($ids as $index => $id) {
            $this->assertSame(
                (string)$rooms[$index][1],
                (string)$DB->get_field('bookit_room', 'shortname', ['id' => $id]),
                'Room "' . $rooms[$index][0] . '" changed.'
            );
        }
    }

    /**
     * Data provider for {@see self::test_other_rooms_stay_untouched()}.
     *
     * @return array
     */
    public static function untouched_rooms_provider(): array {
        return [
            'default room with its own shortname' => [[['Default room', 'MAIN']]],
            'renamed room without shortname' => [[['Lecture hall', '']]],
            'another room already uses the default shortname' => [[['Default room', ''], ['Lecture hall', 'DFLT']]],
            'two rooms carry the default name' => [[['Default room', ''], ['Default room', '']]],
        ];
    }

    /**
     * Running the upgrade a second time changes nothing.
     *
     * @return void
     */
    public function test_upgrade_can_run_twice(): void {
        global $DB;
        $this->resetAfterTest(true);
        $this->set_rooms([['Default room', ''], ['Lecture hall', 'LH1']]);

        $this->upgrade_from_release();
        $first = $DB->get_records('bookit_room', null, 'id ASC', 'id, name, shortname');
        $version = get_config('mod_bookit', 'version');

        $this->assertTrue($this->upgrade_from_release());

        $this->assertEquals($first, $DB->get_records('bookit_room', null, 'id ASC', 'id, name, shortname'));
        $this->assertSame($version, get_config('mod_bookit', 'version'));
    }
}
