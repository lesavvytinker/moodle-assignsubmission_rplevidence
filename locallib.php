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
 * RPL evidence submission plugin.
 *
 * Works like a file submission, plus the learner can tick files they already
 * submitted in sibling RPL courses. Ticked files are copied into this
 * submission (Moodle stores the content once, so there is no extra disk use)
 * and the source course and assignment are recorded for the assessor.
 *
 * @package    assignsubmission_rplevidence
 * @copyright  2026 Daniel Maloney
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use assignsubmission_rplevidence\local\claims;
use assignsubmission_rplevidence\local\reuse_finder;
use core_external\external_value;

defined('MOODLE_INTERNAL') || die();

define('ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA', 'submission_files');
define('ASSIGNSUBMISSION_RPLEVIDENCE_MAXSUMMARYFILES', 5);

/**
 * Library class for the RPL evidence submission plugin.
 *
 * @package    assignsubmission_rplevidence
 * @copyright  2026 Daniel Maloney
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assign_submission_rplevidence extends assign_submission_plugin {
    /** @var string Component name. */
    const COMPONENT = 'assignsubmission_rplevidence';

    /**
     * Plugin name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('pluginname', self::COMPONENT);
    }

    /**
     * Get this plugin's record for a submission.
     *
     * @param int $submissionid
     * @return stdClass|false
     */
    protected function get_record(int $submissionid) {
        global $DB;
        return $DB->get_record('assignsubmission_rplevidence', ['submission' => $submissionid]);
    }

    /**
     * Assignment settings.
     *
     * @param MoodleQuickForm $mform
     * @return void
     */
    public function get_settings(MoodleQuickForm $mform) {
        global $CFG, $COURSE;

        if ($this->assignment->has_instance()) {
            $maxfiles = $this->get_config('maxfilesubmissions');
            $maxbytes = $this->get_config('maxsubmissionsizebytes');
            $filetypes = $this->get_config('filetypeslist');
            $allowreuse = $this->get_config('allowreuse');
        } else {
            $maxfiles = get_config(self::COMPONENT, 'maxfiles');
            $maxbytes = get_config(self::COMPONENT, 'maxbytes');
            $filetypes = get_config(self::COMPONENT, 'filetypes');
            $allowreuse = 1;
        }
        if ($allowreuse === false) {
            $allowreuse = 1;
        }

        $options = [];
        $sitemax = max(1, (int) get_config(self::COMPONENT, 'maxfiles'));
        for ($i = 1; $i <= $sitemax; $i++) {
            $options[$i] = $i;
        }
        $mform->addElement('select', 'assignsubmission_rplevidence_maxfiles',
            get_string('maxfiles', self::COMPONENT), $options);
        $mform->setDefault('assignsubmission_rplevidence_maxfiles', $maxfiles ?: $sitemax);
        $mform->hideIf('assignsubmission_rplevidence_maxfiles', 'assignsubmission_rplevidence_enabled', 'notchecked');

        $choices = get_max_upload_sizes($CFG->maxbytes, $COURSE->maxbytes, get_config(self::COMPONENT, 'maxbytes'));
        $mform->addElement('select', 'assignsubmission_rplevidence_maxbytes',
            get_string('maxbytes', self::COMPONENT), $choices);
        $mform->setDefault('assignsubmission_rplevidence_maxbytes', $maxbytes);
        $mform->hideIf('assignsubmission_rplevidence_maxbytes', 'assignsubmission_rplevidence_enabled', 'notchecked');

        $mform->addElement('filetypes', 'assignsubmission_rplevidence_filetypes',
            get_string('acceptedfiletypes', self::COMPONENT));
        $mform->setDefault('assignsubmission_rplevidence_filetypes', (string) $filetypes);
        $mform->hideIf('assignsubmission_rplevidence_filetypes', 'assignsubmission_rplevidence_enabled', 'notchecked');

        $mform->addElement('selectyesno', 'assignsubmission_rplevidence_allowreuse',
            get_string('allowreuse', self::COMPONENT));
        $mform->addHelpButton('assignsubmission_rplevidence_allowreuse', 'allowreuse', self::COMPONENT);
        $mform->setDefault('assignsubmission_rplevidence_allowreuse', $allowreuse);
        $mform->hideIf('assignsubmission_rplevidence_allowreuse', 'assignsubmission_rplevidence_enabled', 'notchecked');

        $mform->addElement('select', 'assignsubmission_rplevidence_mapping', get_string('mapping', self::COMPONENT), [
            claims::MAPPING_OFF => get_string('mappingoff', self::COMPONENT),
            claims::MAPPING_OPTIONAL => get_string('mappingoptional', self::COMPONENT),
            claims::MAPPING_REQUIRED => get_string('mappingrequired', self::COMPONENT),
        ]);
        $mform->addHelpButton('assignsubmission_rplevidence_mapping', 'mapping', self::COMPONENT);
        $mform->setDefault('assignsubmission_rplevidence_mapping', $this->get_mapping());
        $mform->hideIf('assignsubmission_rplevidence_mapping', 'assignsubmission_rplevidence_enabled', 'notchecked');

        $mform->addElement('select', 'assignsubmission_rplevidence_mappingmode', get_string('mappingmode', self::COMPONENT), [
            claims::MODE_PERFILE => get_string('mappingmodeperfile', self::COMPONENT),
            claims::MODE_PERPC => get_string('mappingmodeperpc', self::COMPONENT),
        ]);
        $mform->addHelpButton('assignsubmission_rplevidence_mappingmode', 'mappingmode', self::COMPONENT);
        $mform->setDefault('assignsubmission_rplevidence_mappingmode', $this->get_mapping_mode());
        $mform->hideIf('assignsubmission_rplevidence_mappingmode', 'assignsubmission_rplevidence_enabled', 'notchecked');
        $mform->hideIf('assignsubmission_rplevidence_mappingmode', 'assignsubmission_rplevidence_mapping', 'eq',
            claims::MAPPING_OFF);
    }

    /**
     * Mapping setting for this assignment (off, optional, required).
     *
     * @return string
     */
    public function get_mapping(): string {
        $value = $this->assignment->has_instance() ? $this->get_config('mapping') : false;
        return in_array($value, [claims::MAPPING_OFF, claims::MAPPING_OPTIONAL, claims::MAPPING_REQUIRED], true)
            ? $value : claims::MAPPING_OPTIONAL;
    }

    /**
     * Mapping mode for this assignment (per file or per criterion).
     *
     * @return string
     */
    public function get_mapping_mode(): string {
        $value = $this->assignment->has_instance() ? $this->get_config('mappingmode') : false;
        return $value === claims::MODE_PERPC ? claims::MODE_PERPC : claims::MODE_PERFILE;
    }

    /**
     * Mapping status for a submission.
     *
     * @param stdClass $submission
     * @return array ['competencies' => competency[], 'claims' => array, 'filenames' => string[], 'unclaimed' => int[]]
     */
    public function get_mapping_status(stdClass $submission): array {
        $competencies = claims::linked_competencies($this->assignment);
        $claims = claims::load((int) $submission->id);
        $filenames = array_map(function($file) {
            return $file->get_filename();
        }, array_values($this->get_files($submission, new stdClass())));
        return [
            'competencies' => $competencies,
            'claims' => $claims,
            'filenames' => $filenames,
            'unclaimed' => claims::unclaimed($claims, $filenames, array_keys($competencies)),
        ];
    }

    /**
     * Link to the mapping page for a submission, if the current user may edit it.
     *
     * @param stdClass $submission
     * @return moodle_url|null
     */
    protected function get_map_url(stdClass $submission): ?moodle_url {
        global $USER;
        if ($this->get_mapping() === claims::MAPPING_OFF) {
            return null;
        }
        $userid = !empty($submission->userid) ? (int) $submission->userid : (int) $USER->id;
        if (!$this->assignment->can_edit_submission($userid, $USER->id)) {
            return null;
        }
        if ($userid != $USER->id && !has_capability('mod/assign:editothersubmission', $this->assignment->get_context())) {
            return null;
        }
        return new moodle_url('/mod/assign/submission/rplevidence/map.php',
            ['id' => $this->assignment->get_course_module()->id, 'userid' => $userid]);
    }

    /**
     * Save assignment settings.
     *
     * @param stdClass $data
     * @return bool
     */
    public function save_settings(stdClass $data) {
        $this->set_config('maxfilesubmissions', $data->assignsubmission_rplevidence_maxfiles);
        $this->set_config('maxsubmissionsizebytes', $data->assignsubmission_rplevidence_maxbytes);
        $this->set_config('filetypeslist', $data->assignsubmission_rplevidence_filetypes ?? '');
        $this->set_config('allowreuse', empty($data->assignsubmission_rplevidence_allowreuse) ? 0 : 1);
        $this->set_config('mapping', $data->assignsubmission_rplevidence_mapping ?? claims::MAPPING_OPTIONAL);
        $this->set_config('mappingmode', $data->assignsubmission_rplevidence_mappingmode ?? claims::MODE_PERFILE);
        return true;
    }

    /**
     * File manager options.
     *
     * @return array
     */
    protected function get_file_options(): array {
        $maxbytes = (int) $this->get_config('maxsubmissionsizebytes');
        if ($maxbytes == 0) {
            $maxbytes = (int) get_config(self::COMPONENT, 'maxbytes');
        }
        return [
            'subdirs' => 0,
            'maxbytes' => $maxbytes,
            'maxfiles' => (int) $this->get_config('maxfilesubmissions'),
            'accepted_types' => $this->get_accepted_types(),
            'return_types' => FILE_INTERNAL | FILE_CONTROLLED_LINK,
        ];
    }

    /**
     * Normalised accepted file types for this assignment.
     *
     * @return array
     */
    protected function get_accepted_types(): array {
        $util = new \core_form\filetypes_util();
        return $util->normalize_file_types((string) $this->get_config('filetypeslist'));
    }

    /**
     * Is reuse switched on for this assignment and usable for this submission?
     *
     * @return bool
     */
    protected function reuse_enabled(): bool {
        if ($this->get_config('allowreuse') === '0' || $this->get_config('allowreuse') === 0) {
            return false;
        }
        // Team submissions belong to a group, not one learner, so reuse does not apply.
        return empty($this->assignment->get_instance()->teamsubmission);
    }

    /**
     * Content hashes of the files currently in a submission.
     *
     * @param int $submissionid
     * @return string[]
     */
    protected function get_existing_hashes(int $submissionid): array {
        if (!$submissionid) {
            return [];
        }
        $fs = get_file_storage();
        $files = $fs->get_area_files($this->assignment->get_context()->id, self::COMPONENT,
            ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA, $submissionid, 'id', false);
        $hashes = [];
        foreach ($files as $file) {
            $hashes[] = $file->get_contenthash();
        }
        return $hashes;
    }

    /**
     * Files the learner could reuse here.
     *
     * @param int $userid
     * @param int $submissionid
     * @return stdClass[]
     */
    protected function get_reuse_candidates(int $userid, int $submissionid): array {
        global $USER;
        // Only the learner themselves sees their files from other courses. A teacher editing a
        // submission on someone's behalf may not have access to those courses.
        if (!$this->reuse_enabled() || !$userid || $userid != $USER->id) {
            return [];
        }
        $options = $this->get_file_options();
        return reuse_finder::get_candidates(
            $userid,
            (int) $this->assignment->get_instance()->id,
            (int) $this->assignment->get_course()->id,
            $this->get_existing_hashes($submissionid),
            $this->get_accepted_types(),
            (int) $options['maxbytes']
        );
    }

    /**
     * Submission form elements.
     *
     * @param mixed $submission stdClass|null
     * @param MoodleQuickForm $mform
     * @param stdClass $data
     * @return bool
     */
    public function get_form_elements($submission, MoodleQuickForm $mform, stdClass $data) {
        global $USER;

        if ($this->get_config('maxfilesubmissions') <= 0) {
            return false;
        }

        $options = $this->get_file_options();
        $submissionid = $submission ? (int) $submission->id : 0;

        file_prepare_standard_filemanager($data, 'rplevidence', $options, $this->assignment->get_context(),
            self::COMPONENT, ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA, $submissionid);
        $mform->addElement('filemanager', 'rplevidence_filemanager', get_string('uploadnew', self::COMPONENT),
            null, $options);

        if ($this->get_mapping() !== claims::MAPPING_OFF && claims::linked_competencies($this->assignment)) {
            $note = get_string('mapafterupload', self::COMPONENT);
            // Staff editing on a learner's behalf get a direct link (e.g. assessor-led mapping as a reasonable adjustment).
            if ($submission && !empty($submission->userid) && $submission->userid != $USER->id
                    && ($url = $this->get_map_url($submission))) {
                $note = html_writer::link($url, get_string('mapforlearner', self::COMPONENT));
            }
            $mform->addElement('static', 'rplevidence_mapnote', '', html_writer::div($note, 'alert alert-info mb-0'));
        }

        $userid = ($submission && !empty($submission->userid)) ? (int) $submission->userid : (int) $USER->id;
        $candidates = $this->get_reuse_candidates($userid, $submissionid);
        if (!empty($candidates)) {
            $mform->addElement('static', 'rplevidence_reuseintro', get_string('reuseheading', self::COMPONENT),
                get_string('reuseintro', self::COMPONENT));
            foreach ($candidates as $file) {
                $a = (object) [
                    'filename' => s($file->filename),
                    'course' => s($file->courseshortname),
                    'assignment' => s(format_string($file->assignname)),
                    'size' => display_size($file->filesize),
                    'date' => userdate($file->timecreated, get_string('strftimedate', 'langconfig')),
                ];
                $mform->addElement('advcheckbox', 'rplevidence_reuse[' . $file->id . ']', '',
                    get_string('reuseoption', self::COMPONENT, $a), ['group' => 1], [0, 1]);
            }
        }

        return true;
    }

    /**
     * Save the submission: uploaded files first, then copies of any reused files.
     *
     * @param stdClass $submission
     * @param stdClass $data
     * @return bool
     */
    public function save(stdClass $submission, stdClass $data) {
        global $DB, $USER;

        $context = $this->assignment->get_context();
        $options = $this->get_file_options();

        // Work out which reused files were ticked, and check them against what this learner is allowed to reuse.
        $ticked = [];
        if (!empty($data->rplevidence_reuse) && is_array($data->rplevidence_reuse)) {
            foreach ($data->rplevidence_reuse as $fileid => $value) {
                if (!empty($value)) {
                    $ticked[] = (int) $fileid;
                }
            }
        }
        $toreuse = [];
        if ($ticked) {
            $userid = !empty($submission->userid) ? (int) $submission->userid : (int) $USER->id;
            $candidates = $this->get_reuse_candidates($userid, (int) $submission->id);
            foreach ($ticked as $fileid) {
                if (isset($candidates[$fileid])) {
                    $toreuse[$fileid] = $candidates[$fileid];
                }
            }
        }

        // Respect the file limit across uploads and reused files together.
        if (!empty($options['maxfiles']) && $options['maxfiles'] > 0 && isset($data->rplevidence_filemanager)) {
            $fs = get_file_storage();
            $draftcount = count($fs->get_area_files(context_user::instance($USER->id)->id, 'user', 'draft',
                $data->rplevidence_filemanager, 'id', false));
            if ($draftcount + count($toreuse) > $options['maxfiles']) {
                $this->set_error(get_string('toomanyfiles', self::COMPONENT, $options['maxfiles']));
                return false;
            }
        }

        if (isset($data->rplevidence_filemanager)) {
            file_postupdate_standard_filemanager($data, 'rplevidence', $options, $context, self::COMPONENT,
                ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA, $submission->id);
        }

        $record = $this->get_record($submission->id);
        $sources = $record && !empty($record->sources) ? (array) json_decode($record->sources, true) : [];

        $fs = get_file_storage();
        foreach ($toreuse as $fileid => $candidate) {
            $source = $fs->get_file_by_id($fileid);
            if (!$source) {
                continue;
            }
            $filename = $fs->get_unused_filename($context->id, self::COMPONENT, ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA,
                $submission->id, '/', $source->get_filename());
            $fs->create_file_from_storedfile([
                'contextid' => $context->id,
                'component' => self::COMPONENT,
                'filearea' => ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA,
                'itemid' => $submission->id,
                'filepath' => '/',
                'filename' => $filename,
                'userid' => $source->get_userid(),
            ], $source);
            $sources[] = [
                'filename' => $filename,
                'contenthash' => $source->get_contenthash(),
                'sourcecmid' => (int) $candidate->cmid,
                'sourcecourseid' => (int) $candidate->courseid,
                'sourcecourse' => $candidate->courseshortname,
                'sourceassignment' => format_string($candidate->assignname),
                'timereused' => time(),
                'reusedby' => (int) $USER->id,
            ];
        }

        $files = $fs->get_area_files($context->id, self::COMPONENT, ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA,
            $submission->id, 'id', false);

        // Drop source notes for files that have since been removed from the submission.
        $present = [];
        foreach ($files as $file) {
            $present[$file->get_filename() . '|' . $file->get_contenthash()] = true;
        }
        $sources = array_values(array_filter($sources, function($entry) use ($present) {
            return isset($present[$entry['filename'] . '|' . $entry['contenthash']]);
        }));

        $this->trigger_assessable_uploaded($submission, $files);

        if ($record) {
            $record->numfiles = count($files);
            $record->sources = json_encode($sources);
            return $DB->update_record('assignsubmission_rplevidence', $record);
        }
        $record = (object) [
            'assignment' => $this->assignment->get_instance()->id,
            'submission' => $submission->id,
            'numfiles' => count($files),
            'sources' => json_encode($sources),
        ];
        return $DB->insert_record('assignsubmission_rplevidence', $record) > 0;
    }

    /**
     * Let plagiarism plugins and other listeners know files were submitted.
     *
     * @param stdClass $submission
     * @param stored_file[] $files
     * @return void
     */
    protected function trigger_assessable_uploaded(stdClass $submission, array $files): void {
        global $USER;
        $params = [
            'context' => $this->assignment->get_context(),
            'courseid' => $this->assignment->get_course()->id,
            'objectid' => $submission->id,
            'other' => [
                'content' => '',
                'pathnamehashes' => array_keys($files),
            ],
        ];
        if (!empty($submission->userid) && $submission->userid != $USER->id) {
            $params['relateduserid'] = $submission->userid;
        }
        if ($this->assignment->is_blind_marking()) {
            $params['anonymous'] = 1;
        }
        $event = \assignsubmission_rplevidence\event\assessable_uploaded::create($params);
        $event->set_legacy_files($files);
        $event->trigger();
    }

    /**
     * Source notes for a submission, keyed by filename|contenthash.
     *
     * @param int $submissionid
     * @return array
     */
    protected function get_sources(int $submissionid): array {
        $record = $this->get_record($submissionid);
        if (!$record || empty($record->sources)) {
            return [];
        }
        $result = [];
        foreach ((array) json_decode($record->sources, true) as $entry) {
            $result[$entry['filename'] . '|' . $entry['contenthash']] = $entry;
        }
        return $result;
    }

    /**
     * Count files in a submission.
     *
     * @param int $submissionid
     * @return int
     */
    protected function count_files(int $submissionid): int {
        $fs = get_file_storage();
        return count($fs->get_area_files($this->assignment->get_context()->id, self::COMPONENT,
            ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA, $submissionid, 'id', false));
    }

    /**
     * Summary shown in the submission status table.
     *
     * @param stdClass $submission
     * @param bool $showviewlink
     * @return string
     */
    public function view_summary(stdClass $submission, &$showviewlink) {
        $count = $this->count_files($submission->id);
        $reused = count($this->get_sources($submission->id));
        $showviewlink = $count > ASSIGNSUBMISSION_RPLEVIDENCE_MAXSUMMARYFILES || $reused > 0;
        if ($count > ASSIGNSUBMISSION_RPLEVIDENCE_MAXSUMMARYFILES) {
            $out = get_string('countfiles', self::COMPONENT, $count);
        } else {
            $out = $this->assignment->render_area_files(self::COMPONENT, ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA,
                $submission->id);
        }
        if ($reused) {
            $out .= html_writer::div(get_string('countreused', self::COMPONENT, $reused), 'small text-muted');
        }
        $out .= $this->render_mapping_summary($submission, $showviewlink);
        return $out;
    }

    /**
     * "Criteria claimed: X of Y" plus the Map your evidence button.
     *
     * @param stdClass $submission
     * @param bool $showviewlink
     * @return string
     */
    protected function render_mapping_summary(stdClass $submission, &$showviewlink): string {
        global $OUTPUT, $USER;
        if ($this->get_mapping() === claims::MAPPING_OFF || $this->count_files($submission->id) == 0) {
            return '';
        }
        $status = $this->get_mapping_status($submission);
        $total = count($status['competencies']);
        if (!$total) {
            return '';
        }
        $showviewlink = true;
        $claimed = $total - count($status['unclaimed']);
        $class = $claimed === $total ? 'badge bg-success text-white' : 'badge bg-warning text-dark';
        $out = html_writer::div(get_string('mapsummary', self::COMPONENT, (object) ['claimed' => $claimed, 'total' => $total]),
            $class . ' mt-2');
        // The button is for the learner. Staff see the claims in the grader and can map on a
        // learner's behalf from the edit submission page.
        $isowner = !empty($submission->userid) ? ((int) $submission->userid === (int) $USER->id)
            : $this->assignment->get_instance()->teamsubmission;
        if ($isowner && ($url = $this->get_map_url($submission))) {
            $out .= html_writer::div($OUTPUT->single_button($url, get_string('mapbutton', self::COMPONENT), 'get',
                ['type' => \core\output\single_button::BUTTON_PRIMARY]), 'mt-2');
        }
        return $out;
    }

    /**
     * The learner's mapping as a table grouped by element, for the assessor.
     *
     * @param stdClass $submission
     * @return string
     */
    protected function render_mapping_table(stdClass $submission): string {
        if ($this->get_mapping() === claims::MAPPING_OFF) {
            return '';
        }
        $status = $this->get_mapping_status($submission);
        if (!$status['competencies']) {
            return '';
        }
        $context = $this->assignment->get_context();
        $bycomp = claims::by_competency($status['claims'], $status['filenames']);
        $table = new html_table();
        $table->attributes['class'] = 'generaltable assignsubmission_rplevidence-map';
        $table->head = [
            get_string('mapcriterion', self::COMPONENT),
            get_string('mapclaimedfiles', self::COMPONENT),
            get_string('mapnote', self::COMPONENT),
        ];
        foreach (claims::group_by_element($status['competencies'], $context) as $group) {
            $header = new html_table_row([new html_table_cell($group['label'])]);
            $header->cells[0]->header = true;
            $header->cells[0]->colspan = 3;
            $header->attributes['class'] = 'pcm-view-group';
            $table->data[] = $header;
            foreach ($group['competencies'] as $competencyid => $competency) {
                $entry = $bycomp[$competencyid] ?? ['files' => [], 'notes' => []];
                $files = $entry['files']
                    ? implode('<br>', array_map('s', $entry['files']))
                    : html_writer::span(get_string('mapnotclaimed', self::COMPONENT), 'badge bg-warning text-dark');
                $table->data[] = [
                    claims::line($competency, $context, false),
                    $files,
                    implode('<br>', array_map(function($note) {
                        return nl2br(s($note));
                    }, $entry['notes'])),
                ];
            }
        }
        return html_writer::tag('h5', get_string('mapheading', self::COMPONENT), ['class' => 'mt-3']) .
            html_writer::table($table);
    }

    /**
     * Block "submit for grading" until every criterion has a file claimed, when mapping is required.
     *
     * @param stdClass|false $submission
     * @return bool|string
     */
    public function precheck_submission($submission) {
        if (!$submission || $this->get_mapping() !== claims::MAPPING_REQUIRED) {
            return true;
        }
        $status = $this->get_mapping_status($submission);
        if (!$status['competencies'] || !$status['unclaimed']) {
            return true;
        }
        $message = get_string('mapprecheck', self::COMPONENT, count($status['unclaimed']));
        if ($url = $this->get_map_url($submission)) {
            $message .= ' ' . html_writer::link($url, get_string('mapbutton', self::COMPONENT));
        }
        return $message;
    }

    /**
     * Full view: the files plus where any reused files came from.
     *
     * @param stdClass $submission
     * @return string
     */
    public function view(stdClass $submission) {
        $out = $this->assignment->render_area_files(self::COMPONENT, ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA,
            $submission->id);
        $sources = $this->get_sources($submission->id);
        if ($sources) {
            $items = [];
            foreach ($sources as $entry) {
                $a = (object) [
                    'filename' => s($entry['filename']),
                    'course' => s($entry['sourcecourse']),
                    'assignment' => s($entry['sourceassignment']),
                    'date' => userdate($entry['timereused'], get_string('strftimedatetimeshort', 'langconfig')),
                ];
                $items[] = get_string('reusedfrom', self::COMPONENT, $a);
            }
            $out .= html_writer::tag('h5', get_string('reusedheading', self::COMPONENT), ['class' => 'mt-3']);
            $out .= html_writer::alist($items, ['class' => 'small']);
        }
        $out .= $this->render_mapping_table($submission);
        return $out;
    }

    /**
     * Files for export / download all.
     *
     * @param stdClass $submission
     * @param stdClass $user
     * @return array
     */
    public function get_files(stdClass $submission, stdClass $user) {
        $result = [];
        $fs = get_file_storage();
        $files = $fs->get_area_files($this->assignment->get_context()->id, self::COMPONENT,
            ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA, $submission->id, 'timemodified, id', false);
        foreach ($files as $file) {
            if (isset($submission->exportfullpath) && $submission->exportfullpath == false) {
                $result[$file->get_filename()] = $file;
            } else {
                $result[$file->get_filepath() . $file->get_filename()] = $file;
            }
        }
        return $result;
    }

    /**
     * Remove files from a submission.
     *
     * @param stdClass $submission
     * @return bool
     */
    public function remove(stdClass $submission) {
        global $DB;
        $fs = get_file_storage();
        $fs->delete_area_files($this->assignment->get_context()->id, self::COMPONENT,
            ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA, $submission->id);
        if ($record = $this->get_record($submission->id)) {
            $record->numfiles = 0;
            $record->sources = json_encode([]);
            $record->claims = null;
            $DB->update_record('assignsubmission_rplevidence', $record);
        }
        return true;
    }

    /**
     * Copy files and source notes when a new attempt is based on the previous one.
     *
     * @param stdClass $sourcesubmission
     * @param stdClass $destsubmission
     * @return bool
     */
    public function copy_submission(stdClass $sourcesubmission, stdClass $destsubmission) {
        global $DB;
        $fs = get_file_storage();
        $files = $fs->get_area_files($this->assignment->get_context()->id, self::COMPONENT,
            ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA, $sourcesubmission->id, 'id', false);
        foreach ($files as $file) {
            $fs->create_file_from_storedfile(['itemid' => $destsubmission->id], $file);
        }
        if ($record = $this->get_record($sourcesubmission->id)) {
            unset($record->id);
            $record->submission = $destsubmission->id;
            $DB->insert_record('assignsubmission_rplevidence', $record);
        }
        return true;
    }

    /**
     * Clean up when the assignment is deleted.
     *
     * @return bool
     */
    public function delete_instance() {
        global $DB;
        $DB->delete_records('assignsubmission_rplevidence', ['assignment' => $this->assignment->get_instance()->id]);
        return true;
    }

    /**
     * Is the saved submission empty?
     *
     * @param stdClass $submission
     * @return bool
     */
    public function is_empty(stdClass $submission) {
        return $this->count_files($submission->id) == 0;
    }

    /**
     * Is the submission about to be saved empty?
     *
     * @param stdClass $data
     * @return bool
     */
    public function submission_is_empty(stdClass $data) {
        global $USER;
        if (!empty($data->rplevidence_reuse) && is_array($data->rplevidence_reuse) &&
                array_filter($data->rplevidence_reuse)) {
            return false;
        }
        if (!isset($data->rplevidence_filemanager)) {
            return true;
        }
        $fs = get_file_storage();
        $files = $fs->get_area_files(context_user::instance($USER->id)->id, 'user', 'draft',
            $data->rplevidence_filemanager, 'id', false);
        return count($files) == 0;
    }

    /**
     * File areas used by this plugin.
     *
     * @return array
     */
    public function get_file_areas() {
        return [ASSIGNSUBMISSION_RPLEVIDENCE_FILEAREA => $this->get_name()];
    }

    /**
     * Web service parameters (uploads only; reuse is web form only for now).
     *
     * @return array
     */
    public function get_external_parameters() {
        return [
            'rplevidence_filemanager' => new external_value(PARAM_INT,
                'The id of a draft area containing files for this submission.', VALUE_OPTIONAL),
        ];
    }

    /**
     * Plugin config for external functions.
     *
     * @return array
     */
    public function get_config_for_external() {
        return (array) $this->get_config();
    }

    /**
     * Allow image conversion for annotation.
     *
     * @return bool
     */
    public function allow_image_conversion() {
        return true;
    }
}
