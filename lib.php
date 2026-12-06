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
 * Library functions for Course Availability Delay plugin.
 *
 * Hooks into Moodle's enrolled-course listing to hide courses that are still
 * within their configured delay period for the current student.
 *
 * Supports both Moodle 4.x (callback convention) and Moodle 5.x (same callback
 * remains valid; hook-system alternative not yet required for this filter).
 *
 * @package    local_courseavailabilitydelay
 * @copyright  2026 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Stop learners opening a course before it opens for them.
 *
 * Called by require_login() for every course page. A learner who opens the course early
 * (from a link, a notification or the Future tab) sees when it opens instead.
 *
 * @param stdClass|int|null $courseorid
 * @param bool $autologinguest
 * @param cm_info|stdClass|null $cm
 * @param bool $setwantsurltome
 * @param bool $preventredirect
 * @return void
 */
function local_courseavailabilitydelay_after_require_login(
    $courseorid = null,
    $autologinguest = true,
    $cm = null,
    $setwantsurltome = true,
    $preventredirect = false
): void {
    global $USER;

    if (empty($courseorid) || !isloggedin()) {
        return;
    }
    $courseid = is_object($courseorid) ? (int)$courseorid->id : (int)$courseorid;
    if (!\local_courseavailabilitydelay\local\course_filter::applies_to_user((int)$USER->id, $courseid)) {
        return;
    }
    $unlock = \local_courseavailabilitydelay\local\course_filter::get_unlock_time((int)$USER->id, $courseid);
    if ($unlock === null || time() >= $unlock) {
        return;
    }
    $message = get_string(
        'coursenotyetopen',
        'local_courseavailabilitydelay',
        userdate($unlock, get_string('strftimedate', 'langconfig'))
    );
    if ($preventredirect || AJAX_SCRIPT || WS_SERVER) {
        throw new moodle_exception(
            'coursenotyetopen',
            'local_courseavailabilitydelay',
            '',
            userdate($unlock, get_string('strftimedate', 'langconfig'))
        );
    }
    redirect(new moodle_url('/my/courses.php'), $message, null, \core\output\notification::NOTIFY_INFO);
}

/**
 * Show a delayed course under Future in Course overview, dated the day it opens.
 *
 * @param stdClass $course Course being classified (changed in place).
 * @param stdClass $user
 * @param completion_info $completioninfo
 * @return void
 */
function local_courseavailabilitydelay_extend_course_classify_for_timeline($course, $user, $completioninfo): void {
    if (empty($course->id) || empty($user->id)) {
        return;
    }
    if (!\local_courseavailabilitydelay\local\course_filter::applies_to_user((int)$user->id, (int)$course->id)) {
        return;
    }
    $unlock = \local_courseavailabilitydelay\local\course_filter::get_unlock_time((int)$user->id, (int)$course->id);
    if ($unlock !== null && time() < $unlock && (empty($course->startdate) || $course->startdate < $unlock)) {
        $course->startdate = $unlock;
    }
}
