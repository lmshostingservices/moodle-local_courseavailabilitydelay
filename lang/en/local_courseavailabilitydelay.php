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
 * English language strings for Course Availability Delay plugin.
 *
 * @package    local_courseavailabilitydelay
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['actions'] = 'Actions';
$string['add_rule'] = 'Add a delay rule';
$string['apicredentials'] = 'API Credentials';
$string['apicredentials_desc'] = 'Enter your LMS Labs Site ID and API key. If LMS Labs Central Config (local_aiconfig) is installed, credentials are read from there automatically — these fields are only needed as a fallback.';
$string['apikey'] = 'API Key';
$string['apikey_desc'] = 'Your API key from lms-labs.com.';
$string['assign'] = 'Set opening dates for individual learners';
$string['assign_desc'] = 'Manually set a custom availability start date for a specific user in a course. This overrides the global delay rule for that user.';
$string['assign_heading'] = 'Opening dates for individual learners';
$string['centralconfig_fallback'] = '(Used as fallback — Central Config credentials take priority.)';
$string['confirm_delete_override'] = 'Delete the custom opening date for {$a}?';
$string['confirm_delete_rule'] = 'Delete the delay rule for {$a}? Learners will be able to open the course straight away.';
$string['course_label'] = 'Course';
$string['course_missing'] = 'Deleted course (ID {$a})';
$string['course_name'] = 'Course';
$string['courseavailabilitydelay:manage'] = 'Manage course availability delay rules';
$string['courseavailabilitydelay:viewreports'] = 'View course availability delay reports';
$string['coursenotyetopen'] = 'This course opens for you on {$a}.';
$string['csv_col_courseid'] = 'Moodle course ID (required)';
$string['csv_col_delay_days'] = 'Number of days after enrolment before the course opens (required; use 0 to remove the delay)';
$string['csv_col_fixed_date'] = 'Optional fixed date (YYYY-MM-DD). If provided, the course becomes visible on this date instead of using delay_days.';
$string['csv_format'] = 'CSV format';
$string['csv_format_desc'] = 'The CSV must have a header row and contain the following columns:';
$string['csvfile'] = 'CSV file';
$string['current_overrides'] = 'Current opening dates';
$string['current_rules'] = 'Course delay rules';
$string['custom_start_date'] = 'Opens on';
$string['custom_start_date_desc'] = 'The course will become visible to this user on or after this date.';
$string['custom_start_date_help'] = 'The course opens for this learner on this date, instead of the date worked out from the course rule.';
$string['delay_days_label'] = 'Delay (days)';
$string['delay_days_label_help'] = 'How many days after a learner is enrolled the course opens for them. Use 0 together with a fixed date to open the course on that date for everyone.';
$string['delete_override'] = 'Delete';
$string['delete_rule'] = 'Delete';
$string['download_template'] = 'Download CSV template';
$string['edit_rule'] = 'Edit';
$string['enabled'] = 'Enable Course Availability Delay';
$string['enabled_desc'] = 'When enabled, a learner cannot open a course with a delay rule until it opens for them, and Course overview lists it under Future until then. Site administrators and course staff are never delayed.';
$string['error_delay_negative'] = 'The delay cannot be negative.';
$string['error_rule_empty'] = 'Enter a delay in days, a fixed date, or both.';
$string['error_rule_exists'] = 'This course already has a delay rule. Edit that rule instead.';
$string['fixed_date_label'] = 'Fixed date';
$string['fixed_date_label_help'] = 'If set, the course opens on this date, whatever the enrolment date.';
$string['generalsettings'] = 'General Settings';
$string['import_error_courseid'] = 'courseid must be the ID of an existing course';
$string['import_error_date'] = 'fixed_date must be a date in YYYY-MM-DD format';
$string['import_error_delay'] = 'delay_days must be a whole number';
$string['import_error_empty'] = 'The uploaded file is empty or could not be read.';
$string['import_error_header'] = 'CSV header row is missing or incorrect. Expected: courseid, delay_days (and optionally fixed_date).';
$string['import_error_row'] = 'Row {$a->row}: {$a->message}';
$string['import_heading'] = 'Import rules from a CSV file';
$string['import_success'] = 'Successfully imported {$a} course rule(s).';
$string['manage'] = 'Course delay rules';
$string['manage_desc'] = 'Each rule holds a course back for a learner until a number of days after they enrol, or until a fixed date. Add rules one at a time here, or import many from a CSV file below.';
$string['manage_heading'] = 'Course Availability Delay';
$string['no_overrides'] = 'No user overrides configured yet.';
$string['no_rules'] = 'No delay rules configured yet.';
$string['override_deleted'] = 'Opening date deleted.';
$string['override_saved'] = 'Opening date saved.';
$string['plugin_locked'] = 'Plugin not unlocked';
$string['plugin_locked_desc'] = 'This plugin needs a one-time unlock (1,000 LMS Labs credits). Visit <a href="https://lms-labs.com" target="_blank">lms-labs.com</a> to unlock it.';
$string['plugindesc'] = 'Open each course to a learner a set number of days after they enrol, or on a fixed date. Until then the course is listed under Future in Course overview and cannot be opened.';
$string['pluginname'] = 'Course Availability Delay';
$string['privacy:metadata:lmslabs'] = 'The plugin asks lms-labs.com whether this site has unlocked it. No user data is sent.';
$string['privacy:metadata:lmslabs:siteid'] = 'The Site ID and API key that identify this Moodle site at lms-labs.com.';
$string['privacy:metadata:local_courseavailabilitydelay_overrides'] = 'Stores custom course availability start dates set by administrators for individual users.';
$string['privacy:metadata:local_courseavailabilitydelay_overrides:courseid'] = 'The ID of the course.';
$string['privacy:metadata:local_courseavailabilitydelay_overrides:custom_start'] = 'The custom start date set for this user and course.';
$string['privacy:metadata:local_courseavailabilitydelay_overrides:timecreated'] = 'When the override was created.';
$string['privacy:metadata:local_courseavailabilitydelay_overrides:timemodified'] = 'When the override was last modified.';
$string['privacy:metadata:local_courseavailabilitydelay_overrides:userid'] = 'The ID of the user.';
$string['rule_deleted'] = 'Delay rule deleted.';
$string['rule_saved'] = 'Delay rule saved.';
$string['save_override'] = 'Save opening date';
$string['save_rule'] = 'Save rule';
$string['select_course'] = 'Select a course';
$string['select_user'] = 'Search for a learner';
$string['siteid'] = 'Site ID';
$string['siteid_desc'] = 'Your unique site identifier from lms-labs.com.';
$string['unlock_required'] = 'Course Availability Delay needs a one-time unlock (1,000 LMS Labs credits). Unlock it from your LMS Labs dashboard at lms-labs.com, then enter your Site ID and API key in the plugin settings.';
$string['upload_csv'] = 'Upload CSV';
$string['user_label'] = 'User';
