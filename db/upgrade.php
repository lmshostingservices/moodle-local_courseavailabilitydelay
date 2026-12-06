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
 * local_courseavailabilitydelay file.
 *
 * @package    local_courseavailabilitydelay
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Xmldb local courseavailabilitydelay upgrade.
 *
 * @param mixed $oldversion
 * @return mixed
 */
function xmldb_local_courseavailabilitydelay_upgrade($oldversion) {
    global $DB;

    if ($oldversion < 2026072300) {
        upgrade_plugin_savepoint(true, 2026072300, 'local', 'courseavailabilitydelay');
    }

    if ($oldversion < 2026120601) {
        // Table names must start with the plugin name.
        $dbman = $DB->get_manager();
        $renames = [
            'local_cad_course_rules' => 'local_courseavailabilitydelay_rules',
            'local_cad_user_overrides' => 'local_courseavailabilitydelay_overrides',
        ];
        foreach ($renames as $old => $new) {
            $table = new xmldb_table($old);
            if ($dbman->table_exists($table) && !$dbman->table_exists(new xmldb_table($new))) {
                $dbman->rename_table($table, $new);
            }
        }
        upgrade_plugin_savepoint(true, 2026120601, 'local', 'courseavailabilitydelay');
    }
    return true;
}
