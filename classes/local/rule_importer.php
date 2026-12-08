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

namespace local_courseavailabilitydelay\local;

/**
 * Imports course delay rules from CSV text.
 *
 * @package    local_courseavailabilitydelay
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rule_importer {
    /**
     * Import rules. Each row adds a rule for its course or replaces the existing one.
     *
     * @param string $content CSV text with a header row: courseid, delay_days[, fixed_date].
     * @param int $userid The user doing the import.
     * @return \stdClass With imported (int) and errors (string[]).
     */
    public static function import(string $content, int $userid): \stdClass {
        global $DB;

        $result = (object)['imported' => 0, 'errors' => []];
        $component = 'local_courseavailabilitydelay';
        $lines = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', $content)))));
        if (empty($lines)) {
            $result->errors[] = get_string('import_error_empty', $component);
            return $result;
        }

        $header = array_map('strtolower', array_map('trim', str_getcsv($lines[0])));
        if (!in_array('courseid', $header) || !in_array('delay_days', $header)) {
            $result->errors[] = get_string('import_error_header', $component);
            return $result;
        }
        $col = array_flip($header);

        for ($i = 1; $i < count($lines); $i++) {
            $row = array_map('trim', str_getcsv($lines[$i]));
            $rownumber = $i + 1;
            $courseid = $row[$col['courseid']] ?? '';
            $delay = $row[$col['delay_days']] ?? '';
            $fixed = isset($col['fixed_date']) ? ($row[$col['fixed_date']] ?? '') : '';

            $message = null;
            if (!ctype_digit($courseid) || !$DB->record_exists('course', ['id' => (int)$courseid])) {
                $message = get_string('import_error_courseid', $component);
            } else if (!preg_match('/^-?\d+$/', $delay)) {
                $message = get_string('import_error_delay', $component);
            } else if ((int)$delay < 0) {
                $message = get_string('error_delay_negative', $component);
            }
            $fixeddate = null;
            if (!$message && $fixed !== '') {
                $date = \DateTime::createFromFormat('!Y-m-d', $fixed, \core_date::get_user_timezone_object());
                if (!$date || $date->format('Y-m-d') !== $fixed) {
                    $message = get_string('import_error_date', $component);
                } else {
                    $fixeddate = $date->getTimestamp();
                }
            }
            if ($message) {
                $result->errors[] = get_string('import_error_row', $component, (object)[
                    'row' => $rownumber,
                    'message' => $message,
                ]);
                continue;
            }

            $now = time();
            $record = (object)[
                'courseid' => (int)$courseid,
                'delay_days' => (int)$delay,
                'fixed_date' => $fixeddate,
                'timemodified' => $now,
            ];
            if ($existing = $DB->get_record('local_courseavailabilitydelay_rules', ['courseid' => $record->courseid])) {
                $record->id = $existing->id;
                $DB->update_record('local_courseavailabilitydelay_rules', $record);
            } else {
                $record->timecreated = $now;
                $record->createdby = $userid;
                $DB->insert_record('local_courseavailabilitydelay_rules', $record);
            }
            $result->imported++;
        }
        return $result;
    }
}
