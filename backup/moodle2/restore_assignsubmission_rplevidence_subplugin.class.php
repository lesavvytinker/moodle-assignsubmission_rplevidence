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
 * Restore for the RPL evidence submission plugin.
 *
 * @package    assignsubmission_rplevidence
 * @copyright  2026 Daniel Maloney
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Restores the submission record and its files.
 *
 * @package    assignsubmission_rplevidence
 * @copyright  2026 Daniel Maloney
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_assignsubmission_rplevidence_subplugin extends restore_subplugin {
    /**
     * Paths handled at submission level.
     *
     * @return array
     */
    protected function define_submission_subplugin_structure() {
        return [
            new restore_path_element($this->get_namefor('submission'), $this->get_pathfor('/submission_rplevidence')),
        ];
    }

    /**
     * Process one submission_rplevidence element.
     *
     * Source course and assignment ids in the notes point at the original site;
     * they are kept as a historical record, along with the course short name.
     *
     * @param array $data
     */
    public function process_assignsubmission_rplevidence_submission($data) {
        global $DB;
        $data = (object) $data;
        $data->assignment = $this->get_new_parentid('assign');
        $oldsubmissionid = $data->submission;
        $data->submission = $this->get_mappingid('submission', $data->submission);
        $DB->insert_record('assignsubmission_rplevidence', $data);
        $this->add_related_files('assignsubmission_rplevidence', 'submission_files', 'submission', null, $oldsubmissionid);
    }
}
