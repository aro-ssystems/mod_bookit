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

/**
 * Upgrade script.
 *
 * @package     mod_bookit
 * @copyright   2024 Melanie Treitinger, Ruhr-Universität Bochum <melanie.treitinger@ruhr-uni-bochum.de>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade script.
 *
 * @param int $oldversion
 * @return bool
 * @throws ddl_exception
 * @throws ddl_field_missing_exception
 * @throws ddl_table_missing_exception
 */
function xmldb_bookit_upgrade(int $oldversion): bool {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026102600) {
        $table = new xmldb_table('bookit_event');
        $field = new xmldb_field(
            'totalparticipantsamount',
            XMLDB_TYPE_INTEGER,
            '11',
            null,
            null,
            null,
            null,
            'participantsamount'
        );

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_mod_savepoint(true, 2026102600, 'bookit');
    }

    if ($oldversion < 2026121100) {
        // Give the room created by the installation the shortname a new installation uses.
        // Rooms that were renamed, already have a shortname or would collide stay untouched.
        $defaultrooms = $DB->get_records_select(
            'bookit_room',
            $DB->sql_compare_text('name') . ' = ' . $DB->sql_compare_text(':name'),
            ['name' => 'Default room'],
            'id ASC',
            'id, shortname'
        );
        if (count($defaultrooms) === 1) {
            $defaultroom = reset($defaultrooms);
            if (trim((string)$defaultroom->shortname) === '' && !$DB->record_exists('bookit_room', ['shortname' => 'DFLT'])) {
                $DB->set_field('bookit_room', 'shortname', 'DFLT', ['id' => $defaultroom->id]);
            }
        }

        upgrade_mod_savepoint(true, 2026121100, 'bookit');
    }

    if ($oldversion < 2026121101) {
        // Note or reason that belongs to the status of a booked resource.
        $table = new xmldb_table('bookit_event_resource');
        $field = new xmldb_field('statusnote', XMLDB_TYPE_TEXT, null, null, null, null, null, 'status');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Notification settings for resource status changes. Values that were already saved stay.
        $defaults = [
            'resourcestatus_notifications_enabled' => 1,
            'resourcestatus_notify_bookingperson' => 1,
            'resourcestatus_notify_personincharge' => 1,
            'resourcestatus_notify_otherexaminers' => 0,
        ];
        foreach ($defaults as $name => $value) {
            if (get_config('mod_bookit', $name) === false) {
                set_config($name, $value, 'mod_bookit');
            }
        }

        upgrade_mod_savepoint(true, 2026121101, 'bookit');
    }

    if ($oldversion < 2026121102) {
        // Course categories for exam courses per institution and semester.
        $table = new xmldb_table('bookit_examcourse_map');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('purpose', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('institutionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('semester', XMLDB_TYPE_INTEGER, '8', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('categoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('purpose_inst_sem_uk', XMLDB_INDEX_UNIQUE, ['purpose', 'institutionid', 'semester']);
        $table->add_index('institutionid_idx', XMLDB_INDEX_NOTUNIQUE, ['institutionid']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Exam course settings. Values that were already saved stay.
        $defaults = [
            'examcourse_autocreate_enabled' => 0,
            'examcourse_include_teacher_courses' => 0,
            'examcourse_template_categoryid' => 0,
            'examcourse_target_categoryid' => 0,
        ];
        foreach ($defaults as $name => $value) {
            if (get_config('mod_bookit', $name) === false) {
                set_config($name, $value, 'mod_bookit');
            }
        }

        // The BookIt roles of an existing site get the new capabilities their role presets carry.
        // A capability has to be known before it can be assigned, and permissions that were
        // already set for a role are kept.
        update_capabilities('mod_bookit');
        $rolecapabilities = [
            'bookit_bookingperson' => 'mod/bookit:selectexamcoursetemplate',
            'bookit_examiner' => 'mod/bookit:selectexamcoursetemplate',
            'bookit_serviceteam' => 'mod/bookit:selectexamcoursetemplate',
            'bookit_supportonsite' => 'mod/bookit:viewexamcourse',
        ];
        $systemcontext = context_system::instance();
        foreach ($rolecapabilities as $shortname => $capability) {
            $roleid = $DB->get_field('role', 'id', ['shortname' => $shortname]);
            if ($roleid) {
                assign_capability($capability, CAP_ALLOW, $roleid, $systemcontext->id, false);
            }
        }

        upgrade_mod_savepoint(true, 2026121102, 'bookit');
    }

    if ($oldversion < 2026121103) {
        // Checklist items can be deactivated. Existing items stay active.
        $table = new xmldb_table('bookit_checklist_item');
        $field = new xmldb_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', 'state');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_mod_savepoint(true, 2026121103, 'bookit');
    }

    return true;
}
