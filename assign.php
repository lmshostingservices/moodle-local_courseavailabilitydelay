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
 * Course Availability Delay: per-learner opening dates.
 *
 * @package    local_courseavailabilitydelay
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();
$context = context_system::instance();
require_capability('local/courseavailabilitydelay:manage', $context);

$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);
$baseurl = new moodle_url('/local/courseavailabilitydelay/assign.php');

$PAGE->set_url($baseurl);
$PAGE->set_context($context);
$PAGE->set_title(get_string('assign_heading', 'local_courseavailabilitydelay'));
$PAGE->set_heading(get_string('assign_heading', 'local_courseavailabilitydelay'));
$PAGE->set_pagelayout('admin');

if (!\local_courseavailabilitydelay\unlock_verifier::is_unlocked()) {
    \core\notification::warning(get_string('unlock_required', 'local_courseavailabilitydelay'));
}

// Delete, with confirmation.
if ($action === 'delete' && $id) {
    $override = $DB->get_record('local_courseavailabilitydelay_overrides', ['id' => $id], '*', MUST_EXIST);
    if (optional_param('confirm', 0, PARAM_BOOL) && confirm_sesskey()) {
        $DB->delete_records('local_courseavailabilitydelay_overrides', ['id' => $id]);
        redirect(
            $baseurl,
            get_string('override_deleted', 'local_courseavailabilitydelay'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    $user = core_user::get_user($override->userid);
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('confirm_delete_override', 'local_courseavailabilitydelay', $user ? fullname($user) : $override->userid),
        new moodle_url($baseurl, ['action' => 'delete', 'id' => $id, 'confirm' => 1, 'sesskey' => sesskey()]),
        $baseurl
    );
    echo $OUTPUT->footer();
    die;
}

$form = new \local_courseavailabilitydelay\form\override_form($baseurl);
if ($data = $form->get_data()) {
    $now = time();
    $existing = $DB->get_record('local_courseavailabilitydelay_overrides', [
        'userid' => (int)$data->userid,
        'courseid' => (int)$data->courseid,
    ]);
    if ($existing) {
        $existing->custom_start = (int)$data->custom_start;
        $existing->timemodified = $now;
        $DB->update_record('local_courseavailabilitydelay_overrides', $existing);
    } else {
        $DB->insert_record('local_courseavailabilitydelay_overrides', (object)[
            'userid' => (int)$data->userid,
            'courseid' => (int)$data->courseid,
            'custom_start' => (int)$data->custom_start,
            'timecreated' => $now,
            'timemodified' => $now,
            'createdby' => $USER->id,
        ]);
    }
    redirect(
        $baseurl,
        get_string('override_saved', 'local_courseavailabilitydelay'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$userfields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
$overrides = $DB->get_records_sql(
    "SELECT o.*, u.email, {$userfields}, c.fullname AS coursename
       FROM {local_courseavailabilitydelay_overrides} o
       JOIN {user} u ON u.id = o.userid
       JOIN {course} c ON c.id = o.courseid
   ORDER BY c.fullname ASC, u.lastname ASC, u.firstname ASC"
);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('assign_heading', 'local_courseavailabilitydelay'));
echo html_writer::tag('p', get_string('assign_desc', 'local_courseavailabilitydelay'));
$form->display();

echo $OUTPUT->heading(get_string('current_overrides', 'local_courseavailabilitydelay'), 3);
if (empty($overrides)) {
    echo $OUTPUT->notification(get_string('no_overrides', 'local_courseavailabilitydelay'), 'info', false);
} else {
    $table = new html_table();
    $table->head = [
        get_string('user_label', 'local_courseavailabilitydelay'),
        get_string('course_label', 'local_courseavailabilitydelay'),
        get_string('custom_start_date', 'local_courseavailabilitydelay'),
        get_string('actions', 'local_courseavailabilitydelay'),
    ];
    $table->attributes = ['class' => 'generaltable'];
    foreach ($overrides as $override) {
        $table->data[] = [
            fullname($override) . ' ' . html_writer::tag('small', s($override->email), ['class' => 'text-muted']),
            format_string($override->coursename),
            !empty($override->custom_start)
                ? userdate($override->custom_start, get_string('strftimedatefullshort', 'langconfig'))
                : '-',
            html_writer::link(
                new moodle_url($baseurl, ['action' => 'delete', 'id' => $override->id]),
                get_string('delete_override', 'local_courseavailabilitydelay'),
                ['class' => 'btn btn-outline-danger btn-sm']
            ),
        ];
    }
    echo html_writer::table($table);
}

echo html_writer::link(
    new moodle_url('/local/courseavailabilitydelay/manage.php'),
    get_string('manage', 'local_courseavailabilitydelay'),
    ['class' => 'btn btn-outline-secondary mt-2']
);

echo $OUTPUT->footer();
