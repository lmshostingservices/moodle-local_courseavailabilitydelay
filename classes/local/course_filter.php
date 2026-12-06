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
 * Core course filtering logic for Course Availability Delay.
 *
 * @package    local_courseavailabilitydelay
 * @copyright  2026 Essay Grader AI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_courseavailabilitydelay\local;

/**
 * Course filter.
 */
class course_filter {
    /**
     * When a course opens for a user, or null when nothing holds it back.
     *
     * A per-user override wins, then the course's fixed date, then the delay in days
     * counted from the user's enrolment.
     *
     * @param int $userid
     * @param int $courseid
     * @return int|null Unix timestamp the course opens at, or null for no delay.
     */
    public static function get_unlock_time(int $userid, int $courseid): ?int {
        global $DB;

        $override = $DB->get_record('local_courseavailabilitydelay_overrides', [
            'userid'   => $userid,
            'courseid' => $courseid,
        ]);
        if ($override && !empty($override->custom_start)) {
            return (int)$override->custom_start;
        }

        $rule = $DB->get_record('local_courseavailabilitydelay_rules', ['courseid' => $courseid]);
        if (!$rule) {
            return null;
        }
        if (!empty($rule->fixed_date)) {
            return (int)$rule->fixed_date;
        }
        if (empty($rule->delay_days) || (int)$rule->delay_days <= 0) {
            return null;
        }

        $enroldate = self::get_enrolment_date($userid, $courseid);
        if ($enroldate === null) {
            // Not enrolled: Moodle's own enrolment checks decide access.
            return null;
        }
        return $enroldate + ((int)$rule->delay_days * DAYSECS);
    }

    /**
     * Determine whether a given user can see a given course right now.
     *
     * @param int $userid
     * @param int $courseid
     * @return bool True when visible, false while the course is still delayed.
     */
    public static function is_course_visible_for_user(int $userid, int $courseid): bool {
        $unlock = self::get_unlock_time($userid, $courseid);
        return $unlock === null || time() >= $unlock;
    }

    /**
     * Whether the delay applies to this user in this course.
     *
     * Site admins, people who can manage the plugin and course staff (anyone who can
     * update the course or is not tracked for completion as a learner) are never delayed.
     *
     * @param int $userid
     * @param int $courseid
     * @return bool
     */
    public static function applies_to_user(int $userid, int $courseid): bool {
        if (!get_config('local_courseavailabilitydelay', 'enabled')) {
            return false;
        }
        if ($courseid == SITEID || is_siteadmin($userid) || isguestuser($userid)) {
            return false;
        }
        if (has_capability('local/courseavailabilitydelay:manage', \context_system::instance(), $userid, false)) {
            return false;
        }
        $context = \context_course::instance($courseid, IGNORE_MISSING);
        if (
            !$context || has_capability('moodle/course:update', $context, $userid)
                || !has_capability('moodle/course:isincompletionreports', $context, $userid)
        ) {
            return false;
        }
        if (!\local_courseavailabilitydelay\unlock_verifier::is_unlocked()) {
            return false;
        }
        return true;
    }

    /**
     * Get the earliest enrolment start date for a user in a course.
     *
     * @param int $userid
     * @param int $courseid
     * @return int|null Unix timestamp of enrolment, or null if not enrolled.
     */
    public static function get_enrolment_date(int $userid, int $courseid): ?int {
        global $DB;

        $sql = "SELECT MIN(ue.timestart)
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON e.id = ue.enrolid
                 WHERE ue.userid = :userid
                   AND e.courseid = :courseid
                   AND ue.status = 0";

        $result = $DB->get_field_sql($sql, ['userid' => $userid, 'courseid' => $courseid]);

        if ($result === false || $result === null) {
            // Try timecreated as a fallback (timestart may be 0 for some enrolment types).
            $sql2 = "SELECT MIN(ue.timecreated)
                       FROM {user_enrolments} ue
                       JOIN {enrol} e ON e.id = ue.enrolid
                      WHERE ue.userid = :userid
                        AND e.courseid = :courseid
                        AND ue.status = 0";
            $result2 = $DB->get_field_sql($sql2, ['userid' => $userid, 'courseid' => $courseid]);
            return ($result2 !== false && $result2 !== null) ? (int)$result2 : null;
        }

        // A timestart of 0 means no explicit start constraint — use timecreated.
        if ((int)$result === 0) {
            $sql3 = "SELECT MIN(ue.timecreated)
                       FROM {user_enrolments} ue
                       JOIN {enrol} e ON e.id = ue.enrolid
                      WHERE ue.userid = :userid
                        AND e.courseid = :courseid
                        AND ue.status = 0";
            $result3 = $DB->get_field_sql($sql3, ['userid' => $userid, 'courseid' => $courseid]);
            return ($result3 !== false && $result3 !== null) ? (int)$result3 : null;
        }

        return (int)$result;
    }

    /**
     * Given an array of course objects (as returned by get_enrolled_courses_by_timeline_classification),
     * filter out any courses that are still within their delay period for the given user.
     *
     * @param array  $courses  Array of course objects with ->id property.
     * @param int    $userid
     * @return array Filtered array (same keys preserved).
     */
    public static function filter_courses_for_user(array $courses, int $userid): array {
        if (empty($courses)) {
            return $courses;
        }

        $filtered = [];
        foreach ($courses as $key => $course) {
            if (self::is_course_visible_for_user($userid, (int)$course->id)) {
                $filtered[$key] = $course;
            }
        }

        return $filtered;
    }
}
