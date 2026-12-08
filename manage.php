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
 * Course Availability Delay: course delay rules (list, add, edit, delete, CSV import).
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
$baseurl = new moodle_url('/local/courseavailabilitydelay/manage.php');

$PAGE->set_url($baseurl);
$PAGE->set_context($context);
$PAGE->set_title(get_string('manage_heading', 'local_courseavailabilitydelay'));
$PAGE->set_heading(get_string('manage_heading', 'local_courseavailabilitydelay'));
$PAGE->set_pagelayout('admin');

if (!\local_courseavailabilitydelay\unlock_verifier::is_unlocked()) {
    \core\notification::warning(get_string('unlock_required', 'local_courseavailabilitydelay'));
}

// CSV template download.
if ($action === 'template') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="courseavailabilitydelay_template.csv"');
    echo "courseid,delay_days,fixed_date\n";
    echo "123,14,\n";
    echo "456,0,2026-09-01\n";
    die;
}

// Delete, with confirmation.
if ($action === 'delete' && $id) {
    $rule = $DB->get_record('local_courseavailabilitydelay_rules', ['id' => $id], '*', MUST_EXIST);
    if (optional_param('confirm', 0, PARAM_BOOL) && confirm_sesskey()) {
        $DB->delete_records('local_courseavailabilitydelay_rules', ['id' => $id]);
        redirect(
            $baseurl,
            get_string('rule_deleted', 'local_courseavailabilitydelay'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    $coursename = $DB->get_field('course', 'fullname', ['id' => $rule->courseid]);
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('confirm_delete_rule', 'local_courseavailabilitydelay', format_string($coursename ?: $rule->courseid)),
        new moodle_url($baseurl, ['action' => 'delete', 'id' => $id, 'confirm' => 1, 'sesskey' => sesskey()]),
        $baseurl
    );
    echo $OUTPUT->footer();
    die;
}

// Add or edit one rule.
if ($action === 'edit') {
    $form = new \local_courseavailabilitydelay\form\rule_form(new moodle_url($baseurl, ['action' => 'edit']));
    if ($id) {
        $rule = $DB->get_record('local_courseavailabilitydelay_rules', ['id' => $id], '*', MUST_EXIST);
        $form->set_data($rule);
    }
    if ($form->is_cancelled()) {
        redirect($baseurl);
    } else if ($data = $form->get_data()) {
        $record = (object)[
            'courseid' => (int)$data->courseid,
            'delay_days' => (int)$data->delay_days,
            'fixed_date' => !empty($data->fixed_date) ? (int)$data->fixed_date : null,
            'timemodified' => time(),
        ];
        if (!empty($data->id)) {
            $record->id = (int)$data->id;
            $DB->update_record('local_courseavailabilitydelay_rules', $record);
        } else {
            $record->timecreated = $record->timemodified;
            $record->createdby = $USER->id;
            $DB->insert_record('local_courseavailabilitydelay_rules', $record);
        }
        redirect(
            $baseurl,
            get_string('rule_saved', 'local_courseavailabilitydelay'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string($id ? 'edit_rule' : 'add_rule', 'local_courseavailabilitydelay'));
    $form->display();
    echo $OUTPUT->footer();
    die;
}

// CSV import.
$importform = new \local_courseavailabilitydelay\form\import_form($baseurl);
$errors = [];
if ($importdata = $importform->get_data()) {
    $content = $importform->get_file_content('csvfile');
    $result = \local_courseavailabilitydelay\local\rule_importer::import((string)$content, (int)$USER->id);
    $errors = $result->errors;
    if ($result->imported > 0 && empty($errors)) {
        redirect(
            $baseurl,
            get_string('import_success', 'local_courseavailabilitydelay', $result->imported),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
}

$rules = $DB->get_records_sql(
    "SELECT r.*, c.fullname AS coursename
       FROM {local_courseavailabilitydelay_rules} r
  LEFT JOIN {course} c ON c.id = r.courseid
   ORDER BY c.fullname ASC"
);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('current_rules', 'local_courseavailabilitydelay'));
echo html_writer::tag('p', get_string('manage_desc', 'local_courseavailabilitydelay'));
echo $OUTPUT->single_button(
    new moodle_url($baseurl, ['action' => 'edit']),
    get_string('add_rule', 'local_courseavailabilitydelay'),
    'get',
    ['type' => single_button::BUTTON_PRIMARY]
);

if (empty($rules)) {
    echo $OUTPUT->notification(get_string('no_rules', 'local_courseavailabilitydelay'), 'info', false);
} else {
    $table = new html_table();
    $table->head = [
        get_string('course_name', 'local_courseavailabilitydelay'),
        get_string('delay_days_label', 'local_courseavailabilitydelay'),
        get_string('fixed_date_label', 'local_courseavailabilitydelay'),
        get_string('actions', 'local_courseavailabilitydelay'),
    ];
    $table->attributes = ['class' => 'generaltable'];
    foreach ($rules as $rule) {
        $coursename = $rule->coursename !== null
            ? html_writer::link(new moodle_url('/course/view.php', ['id' => $rule->courseid]), format_string($rule->coursename))
            : get_string('course_missing', 'local_courseavailabilitydelay', $rule->courseid);
        $actions = html_writer::link(
            new moodle_url($baseurl, ['action' => 'edit', 'id' => $rule->id]),
            get_string('edit_rule', 'local_courseavailabilitydelay'),
            ['class' => 'btn btn-secondary btn-sm me-1']
        ) .
            html_writer::link(
                new moodle_url($baseurl, ['action' => 'delete', 'id' => $rule->id]),
                get_string('delete_rule', 'local_courseavailabilitydelay'),
                ['class' => 'btn btn-outline-danger btn-sm']
            );
        $table->data[] = [
            $coursename,
            get_string('numdays', 'core', (int)$rule->delay_days),
            !empty($rule->fixed_date) ? userdate($rule->fixed_date, get_string('strftimedatefullshort', 'langconfig')) : '-',
            $actions,
        ];
    }
    echo html_writer::table($table);
}

echo html_writer::link(
    new moodle_url('/local/courseavailabilitydelay/assign.php'),
    get_string('assign', 'local_courseavailabilitydelay'),
    ['class' => 'btn btn-outline-primary mb-4']
);

// Bulk import.
echo $OUTPUT->heading(get_string('import_heading', 'local_courseavailabilitydelay'), 3);
echo html_writer::tag('p', get_string('csv_format_desc', 'local_courseavailabilitydelay'));
echo html_writer::alist([
    html_writer::tag('code', 'courseid') . ': ' . get_string('csv_col_courseid', 'local_courseavailabilitydelay'),
    html_writer::tag('code', 'delay_days') . ': ' . get_string('csv_col_delay_days', 'local_courseavailabilitydelay'),
    html_writer::tag('code', 'fixed_date') . ': ' . get_string('csv_col_fixed_date', 'local_courseavailabilitydelay'),
]);
echo html_writer::link(
    new moodle_url($baseurl, ['action' => 'template']),
    get_string('download_template', 'local_courseavailabilitydelay'),
    ['class' => 'btn btn-secondary btn-sm mb-3']
);
foreach ($errors as $error) {
    echo $OUTPUT->notification($error, 'error');
}
$importform->display();

echo $OUTPUT->footer();
