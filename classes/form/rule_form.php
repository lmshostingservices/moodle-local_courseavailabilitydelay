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

namespace local_courseavailabilitydelay\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to add or edit one course delay rule.
 *
 * @package    local_courseavailabilitydelay
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rule_form extends \moodleform {
    /**
     * Define the form.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('course', 'courseid', get_string('course_label', 'local_courseavailabilitydelay'), [
            'multiple' => false,
            'includefrontpage' => false,
        ]);
        $mform->addRule('courseid', null, 'required', null, 'client');

        $mform->addElement('text', 'delay_days', get_string('delay_days_label', 'local_courseavailabilitydelay'), ['size' => 5]);
        $mform->setType('delay_days', PARAM_INT);
        $mform->setDefault('delay_days', 0);
        $mform->addHelpButton('delay_days', 'delay_days_label', 'local_courseavailabilitydelay');

        $mform->addElement('date_selector', 'fixed_date', get_string('fixed_date_label', 'local_courseavailabilitydelay'), [
            'optional' => true,
        ]);
        $mform->addHelpButton('fixed_date', 'fixed_date_label', 'local_courseavailabilitydelay');

        $this->add_action_buttons(true, get_string('save_rule', 'local_courseavailabilitydelay'));
    }

    /**
     * Validate the form.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        global $DB;
        $errors = parent::validation($data, $files);
        if (empty($data['courseid'])) {
            $errors['courseid'] = get_string('required');
        } else {
            $existing = $DB->get_record('local_courseavailabilitydelay_rules', ['courseid' => $data['courseid']]);
            if ($existing && (int)$existing->id !== (int)$data['id']) {
                $errors['courseid'] = get_string('error_rule_exists', 'local_courseavailabilitydelay');
            }
        }
        if ((int)$data['delay_days'] < 0) {
            $errors['delay_days'] = get_string('error_delay_negative', 'local_courseavailabilitydelay');
        }
        if ((int)$data['delay_days'] === 0 && empty($data['fixed_date'])) {
            $errors['delay_days'] = get_string('error_rule_empty', 'local_courseavailabilitydelay');
        }
        return $errors;
    }
}
