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

namespace local_courseavailabilitydelay;

use local_courseavailabilitydelay\local\course_filter;

#[\PHPUnit\Framework\Attributes\CoversClass(course_filter::class)]
/**
 * Tests for the course availability delay rules.
 *
 * @package    local_courseavailabilitydelay
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_courseavailabilitydelay\local\course_filter
 */
final class course_filter_test extends \advanced_testcase {
    /**
     * The delay counts from enrolment, a fixed date wins over it and an override wins over both.
     */
    public function test_unlock_time(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $learner = $gen->create_user();
        $gen->enrol_user($learner->id, $course->id, 'student');
        $enrolled = $DB->get_field_sql('SELECT MIN(ue.timecreated) FROM {user_enrolments} ue
            JOIN {enrol} e ON e.id = ue.enrolid WHERE e.courseid = ? AND ue.userid = ?', [$course->id, $learner->id]);

        $this->assertNull(course_filter::get_unlock_time($learner->id, $course->id));

        $rule = (object)['courseid' => $course->id, 'delay_days' => 14, 'fixed_date' => 0,
            'timecreated' => time(), 'timemodified' => time(), 'createdby' => 2];
        $rule->id = $DB->insert_record('local_courseavailabilitydelay_rules', $rule);
        $this->assertSame((int)$enrolled + 14 * DAYSECS, course_filter::get_unlock_time($learner->id, $course->id));
        $this->assertFalse(course_filter::is_course_visible_for_user($learner->id, $course->id));

        $DB->set_field('local_courseavailabilitydelay_rules', 'fixed_date', time() - DAYSECS, ['id' => $rule->id]);
        $this->assertTrue(course_filter::is_course_visible_for_user($learner->id, $course->id));

        $DB->insert_record('local_courseavailabilitydelay_overrides', (object)['userid' => $learner->id, 'courseid' => $course->id,
            'custom_start' => time() + 3 * DAYSECS, 'timecreated' => time(), 'timemodified' => time(), 'createdby' => 2]);
        $this->assertFalse(course_filter::is_course_visible_for_user($learner->id, $course->id));
    }

    /**
     * Course staff are never delayed.
     */
    public function test_staff_are_not_delayed(): void {
        $this->resetAfterTest();
        set_config('enabled', 1, 'local_courseavailabilitydelay');
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $teacher = $gen->create_user();
        $assessor = $gen->create_user();
        $gen->enrol_user($teacher->id, $course->id, 'editingteacher');
        $gen->enrol_user($assessor->id, $course->id, 'teacher');
        $this->assertFalse(course_filter::applies_to_user($teacher->id, $course->id));
        $this->assertFalse(course_filter::applies_to_user($assessor->id, $course->id));
    }
}
