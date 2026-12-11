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

    /**
     * Missing exam course settings get their defaults, saved ones keep their value.
     *
     * @return void
     */
    public function test_exam_course_defaults_are_set_without_overwriting(): void {
        $this->resetAfterTest(true);
        $names = [
            'examcourse_autocreate_enabled',
            'examcourse_include_teacher_courses',
            'examcourse_template_categoryid',
            'examcourse_target_categoryid',
        ];
        foreach ($names as $name) {
            unset_config($name, 'mod_bookit');
        }
        set_config('examcourse_autocreate_enabled', 1, 'mod_bookit');
        set_config('examcourse_target_categoryid', 7, 'mod_bookit');

        $this->upgrade_from_release();
        $this->upgrade_from_release();

        $this->assertSame('1', get_config('mod_bookit', 'examcourse_autocreate_enabled'));
        $this->assertSame('0', get_config('mod_bookit', 'examcourse_include_teacher_courses'));
        $this->assertSame('0', get_config('mod_bookit', 'examcourse_template_categoryid'));
        $this->assertSame('7', get_config('mod_bookit', 'examcourse_target_categoryid'));
    }

    /**
     * Existing BookIt roles get the exam course capabilities of their role presets.
     *
     * @return void
     */
    public function test_existing_bookit_roles_get_exam_course_capabilities(): void {
        global $DB;
        $this->resetAfterTest(true);
        $systemcontext = \context_system::instance();
        $roleids = [];
        foreach (['bookingperson', 'examiner', 'serviceteam', 'supportonsite', 'observer'] as $name) {
            $roleids[$name] = create_role('BookIt ' . $name, 'bookit_' . $name, '');
        }

        $this->upgrade_from_release();

        $allowed = [];
        $records = $DB->get_records_list('role_capabilities', 'roleid', $roleids);
        foreach ($records as $record) {
            $this->assertEquals($systemcontext->id, $record->contextid);
            $this->assertEquals(CAP_ALLOW, $record->permission);
            $allowed[] = array_search($record->roleid, $roleids) . ' ' . $record->capability;
        }
        sort($allowed);
        $this->assertSame([
            'bookingperson mod/bookit:selectexamcoursetemplate',
            'examiner mod/bookit:selectexamcoursetemplate',
            'serviceteam mod/bookit:selectexamcoursetemplate',
            'supportonsite mod/bookit:viewexamcourse',
        ], $allowed);

        // A second run adds nothing.
        $this->upgrade_from_release();
        $this->assertCount(4, $DB->get_records_list('role_capabilities', 'roleid', $roleids));
    }

    /**
     * A site without the BookIt roles upgrades without an error and without new permissions.
     *
     * @return void
     */
    public function test_missing_bookit_roles_are_skipped(): void {
        global $DB;
        $this->resetAfterTest(true);
        $DB->delete_records_select('role', $DB->sql_like('shortname', ':pattern'), ['pattern' => 'bookit\\_%']);
        $before = $DB->count_records('role_capabilities');
        $roleid = create_role('BookIt examiner', 'bookit_examiner', '');

        $this->assertTrue($this->upgrade_from_release());

        $this->assertSame($before + 1, $DB->count_records('role_capabilities'));
        $this->assertTrue($DB->record_exists('role_capabilities', [
            'roleid' => $roleid,
            'capability' => 'mod/bookit:selectexamcoursetemplate',
        ]));
    }

    /**
     * A permission that was set for a role before the upgrade is kept.
     *
     * @return void
     */
    public function test_existing_permission_of_a_role_is_kept(): void {
        global $DB;
        $this->resetAfterTest(true);
        $systemcontext = \context_system::instance();
        $roleid = create_role('BookIt examiner', 'bookit_examiner', '');
        assign_capability('mod/bookit:selectexamcoursetemplate', CAP_PROHIBIT, $roleid, $systemcontext->id, true);

        $this->upgrade_from_release();

        $this->assertEquals(CAP_PROHIBIT, $DB->get_field('role_capabilities', 'permission', [
            'roleid' => $roleid,
            'capability' => 'mod/bookit:selectexamcoursetemplate',
            'contextid' => $systemcontext->id,
        ]));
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
