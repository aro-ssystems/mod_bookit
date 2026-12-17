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
 * Tests for the upgrade step of the resources module.
 *
 * @package     mod_bookit
 * @copyright   2026 ssystems GmbH <oss@ssystems.de>
 * @author      Andreas Rosenthal
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      ::xmldb_bookit_upgrade
 */
final class upgrade_resources_test extends advanced_testcase {
    /** @var int Version of release 1.0.0, the state every upgrade starts from. */
    private const RELEASE_VERSION = 2026102600;

    /** @var string[] Notification settings for resource status changes and their stored defaults. */
    private const RESOURCE_STATUS_DEFAULTS = [
        'resourcestatus_notifications_enabled' => '1',
        'resourcestatus_notify_bookingperson' => '1',
        'resourcestatus_notify_personincharge' => '1',
        'resourcestatus_notify_otherexaminers' => '0',
    ];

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
     * Missing notification settings for resource status changes get their defaults.
     *
     * @return void
     */
    public function test_resource_status_notification_defaults_are_set(): void {
        $this->resetAfterTest(true);
        foreach (array_keys(self::RESOURCE_STATUS_DEFAULTS) as $name) {
            unset_config($name, 'mod_bookit');
        }

        $this->upgrade_from_release();

        foreach (self::RESOURCE_STATUS_DEFAULTS as $name => $value) {
            $this->assertSame($value, get_config('mod_bookit', $name), $name);
        }
    }

    /**
     * Notification settings that were saved before the upgrade keep their value.
     *
     * @return void
     */
    public function test_saved_resource_status_notification_settings_stay(): void {
        $this->resetAfterTest(true);
        foreach (array_keys(self::RESOURCE_STATUS_DEFAULTS) as $name) {
            unset_config($name, 'mod_bookit');
        }
        set_config('resourcestatus_notify_bookingperson', 0, 'mod_bookit');
        set_config('resourcestatus_notify_otherexaminers', 1, 'mod_bookit');

        $this->upgrade_from_release();
        $this->upgrade_from_release();

        $this->assertSame('0', get_config('mod_bookit', 'resourcestatus_notify_bookingperson'));
        $this->assertSame('1', get_config('mod_bookit', 'resourcestatus_notify_otherexaminers'));
        $this->assertSame('1', get_config('mod_bookit', 'resourcestatus_notifications_enabled'));
        $this->assertSame('1', get_config('mod_bookit', 'resourcestatus_notify_personincharge'));
    }

    /**
     * The upgrade keeps resources that are already booked.
     *
     * @return void
     */
    public function test_booked_resources_stay_untouched(): void {
        global $DB;
        $this->resetAfterTest(true);
        $id = $DB->insert_record('bookit_event_resource', (object)[
            'eventid' => 1,
            'resourceid' => 1,
            'amount' => 2,
            'status' => 'requested',
            'usermodified' => 2,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $before = $DB->get_record('bookit_event_resource', ['id' => $id]);

        $this->upgrade_from_release();

        $this->assertEquals($before, $DB->get_record('bookit_event_resource', ['id' => $id]));
        $this->assertNull($before->statusnote);
    }
}
