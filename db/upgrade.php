<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Upgrade steps for the RPL evidence submission plugin.
 *
 * @package    assignsubmission_rplevidence
 * @copyright  2026 Daniel Maloney
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_assignsubmission_rplevidence_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026120700) {
        // Learner evidence mapping.
        $table = new xmldb_table('assignsubmission_rplevidence');
        $field = new xmldb_field('claims', XMLDB_TYPE_TEXT, null, null, null, null, null, 'sources');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026120700, 'assignsubmission', 'rplevidence');
    }

    if ($oldversion < 2026120902) {
        // The default reuse scope is now the parent category (every intake of a qualification).
        // Move sites still on the old default across to it.
        if (get_config('assignsubmission_rplevidence', 'reusescope') === 'category') {
            set_config('reusescope', 'parent', 'assignsubmission_rplevidence');
        }
        upgrade_plugin_savepoint(true, 2026120902, 'assignsubmission', 'rplevidence');
    }

    return true;
}
