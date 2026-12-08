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
 * Privacy provider for Course Availability Delay plugin.
 *
 * @package    local_courseavailabilitydelay
 * @copyright  2026 LMS Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_courseavailabilitydelay\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Provider.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Get metadata.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(
            'local_courseavailabilitydelay_overrides',
            [
                'userid'      => 'privacy:metadata:local_courseavailabilitydelay_overrides:userid',
                'courseid'    => 'privacy:metadata:local_courseavailabilitydelay_overrides:courseid',
                'custom_start' => 'privacy:metadata:local_courseavailabilitydelay_overrides:custom_start',
                'timecreated' => 'privacy:metadata:local_courseavailabilitydelay_overrides:timecreated',
                'timemodified' => 'privacy:metadata:local_courseavailabilitydelay_overrides:timemodified',
            ],
            'privacy:metadata:local_courseavailabilitydelay_overrides'
        );
        $collection->add_external_location_link('lmslabs', [
            'siteid' => 'privacy:metadata:lmslabs:siteid',
        ], 'privacy:metadata:lmslabs');
        return $collection;
    }

    /**
     * Get contexts for userid.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_system_context();
        return $contextlist;
    }

    /**
     * Get users in context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof \context_system) {
            return;
        }
        $sql = "SELECT DISTINCT userid FROM {local_courseavailabilitydelay_overrides}";
        $userlist->add_from_sql('userid', $sql, []);
    }

    /**
     * Export user data.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        $overrides = $DB->get_records('local_courseavailabilitydelay_overrides', ['userid' => $userid]);
        if (!empty($overrides)) {
            writer::with_context(\context_system::instance())
                ->export_data(['courseavailabilitydelay', 'user_overrides'], (object)['overrides' => array_values($overrides)]);
        }
    }

    /**
     * Delete data for all users in context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context instanceof \context_system) {
            $DB->delete_records('local_courseavailabilitydelay_overrides');
        }
    }

    /**
     * Delete data for user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        $DB->delete_records('local_courseavailabilitydelay_overrides', ['userid' => $userid]);
    }

    /**
     * Delete data for users.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        $context = $userlist->get_context();
        if (!$context instanceof \context_system) {
            return;
        }
        [$insql, $inparams] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        $DB->delete_records_select('local_courseavailabilitydelay_overrides', "userid $insql", $inparams);
    }
}
