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

namespace assignsubmission_rplevidence\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\writer;
use mod_assign\privacy\assign_plugin_request_data;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/assign/locallib.php');

/**
 * Privacy provider for the RPL evidence submission plugin.
 *
 * @package    assignsubmission_rplevidence
 * @copyright  2026 Daniel Maloney
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
        \core_privacy\local\metadata\provider,
        \mod_assign\privacy\assignsubmission_provider,
        \mod_assign\privacy\assignsubmission_user_provider {

    /**
     * Metadata.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('assignsubmission_rplevidence', [
            'assignment' => 'privacy:metadata:assignmentid',
            'submission' => 'privacy:metadata:submissionid',
            'sources' => 'privacy:metadata:sources',
            'claims' => 'privacy:metadata:claims',
        ], 'privacy:metadata:tablesummary');
        $collection->link_subsystem('core_files', 'privacy:metadata:filepurpose');
        return $collection;
    }

    /**
     * Covered by mod_assign.
     *
     * @param int $userid
     * @param contextlist $contextlist
     */
    public static function get_context_for_userid_within_submission(int $userid, contextlist $contextlist) {
    }

    /**
     * Covered by mod_assign.
     *
     * @param \mod_assign\privacy\useridlist $useridlist
     */
    public static function get_student_user_ids(\mod_assign\privacy\useridlist $useridlist) {
    }

    /**
     * Covered by mod_assign.
     *
     * @param \core_privacy\local\request\userlist $userlist
     */
    public static function get_userids_from_context(\core_privacy\local\request\userlist $userlist) {
    }

    /**
     * Export files and reuse sources for a submission.
     *
     * @param assign_plugin_request_data $exportdata
     */
    public static function export_submission_user_data(assign_plugin_request_data $exportdata) {
        global $DB;
        if ($exportdata->get_user() != null) {
            return null;
        }
        $context = $exportdata->get_context();
        $submission = $exportdata->get_pluginobject();
        $plugin = $exportdata->get_assign()->get_plugin_by_type('assignsubmission', 'rplevidence');
        foreach ($plugin->get_files($submission, new \stdClass()) as $file) {
            writer::with_context($context)->export_file($exportdata->get_subcontext(), $file);
        }
        $record = $DB->get_record('assignsubmission_rplevidence', ['submission' => $submission->id], 'sources, claims');
        $sources = ($record && $record->sources) ? json_decode($record->sources, true) : [];
        $claims = ($record && $record->claims) ? json_decode($record->claims, true) : [];
        if (!empty($sources) || !empty($claims)) {
            $path = array_merge($exportdata->get_subcontext(),
                [get_string('privacy:sourcespath', 'assignsubmission_rplevidence')]);
            writer::with_context($context)->export_data($path, (object) ['sources' => $sources, 'mapping' => $claims]);
        }
    }

    /**
     * Delete everything for an assignment context.
     *
     * @param assign_plugin_request_data $requestdata
     */
    public static function delete_submission_for_context(assign_plugin_request_data $requestdata) {
        global $DB;
        $fs = get_file_storage();
        $fs->delete_area_files($requestdata->get_context()->id, 'assignsubmission_rplevidence',
            ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA);
        $DB->delete_records('assignsubmission_rplevidence',
            ['assignment' => $requestdata->get_assign()->get_instance()->id]);
    }

    /**
     * Delete one submission.
     *
     * @param assign_plugin_request_data $deletedata
     */
    public static function delete_submission_for_userid(assign_plugin_request_data $deletedata) {
        global $DB;
        $submissionid = $deletedata->get_pluginobject()->id;
        $fs = get_file_storage();
        $fs->delete_area_files($deletedata->get_context()->id, 'assignsubmission_rplevidence',
            ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA, $submissionid);
        $DB->delete_records('assignsubmission_rplevidence',
            ['assignment' => $deletedata->get_assignid(), 'submission' => $submissionid]);
    }

    /**
     * Delete several submissions.
     *
     * @param assign_plugin_request_data $deletedata
     */
    public static function delete_submissions(assign_plugin_request_data $deletedata) {
        global $DB;
        if (empty($deletedata->get_submissionids())) {
            return;
        }
        $fs = get_file_storage();
        [$sql, $params] = $DB->get_in_or_equal($deletedata->get_submissionids(), SQL_PARAMS_NAMED);
        $fs->delete_area_files_select($deletedata->get_context()->id, 'assignsubmission_rplevidence',
            ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA, $sql, $params);
        $params['assignid'] = $deletedata->get_assignid();
        $DB->delete_records_select('assignsubmission_rplevidence', "assignment = :assignid AND submission $sql", $params);
    }
}
