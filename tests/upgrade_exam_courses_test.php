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
 * Tests for the upgrade step of the exam courses.
 *
 * @package     mod_bookit
 * @copyright   2026 ssystems GmbH <oss@ssystems.de>
 * @author      Andreas Rosenthal
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      ::xmldb_bookit_upgrade
 */
final class upgrade_exam_courses_test extends advanced_testcase {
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
}
