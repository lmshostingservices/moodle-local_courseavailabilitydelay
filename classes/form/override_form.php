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
 * Form to set a custom opening date for one learner in one course.
 *
 * @package    local_courseavailabilitydelay
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class override_form extends \moodleform {
    /**
     * Define the form.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('course', 'courseid', get_string('course_label', 'local_courseavailabilitydelay'), [
            'multiple' => false,
            'includefrontpage' => false,
        ]);
        $mform->addRule('courseid', null, 'required', null, 'client');

        $mform->addElement('autocomplete', 'userid', get_string('user_label', 'local_courseavailabilitydelay'), [], [
            'ajax' => 'core_user/form_user_selector',
            'multiple' => false,
            'noselectionstring' => get_string('select_user', 'local_courseavailabilitydelay'),
        ]);
        $mform->addRule('userid', null, 'required', null, 'client');

        $mform->addElement('date_selector', 'custom_start', get_string('custom_start_date', 'local_courseavailabilitydelay'));
        $mform->addHelpButton('custom_start', 'custom_start_date', 'local_courseavailabilitydelay');

        $this->add_action_buttons(false, get_string('save_override', 'local_courseavailabilitydelay'));
    }

    /**
     * Validate the form.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['courseid'])) {
            $errors['courseid'] = get_string('required');
        }
        if (empty($data['userid'])) {
            $errors['userid'] = get_string('required');
        }
        return $errors;
    }
}
