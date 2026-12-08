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
 * Map your evidence: the learner claims which of their files show which criteria.
 *
 * @package    assignsubmission_rplevidence
 * @copyright  2026 Daniel Maloney
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use assignsubmission_rplevidence\form\map_form;
use assignsubmission_rplevidence\local\claims;

require(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');

$cmid = required_param('id', PARAM_INT);
$userid = optional_param('userid', $USER->id, PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($cmid, 'assign');
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
$assign = new assign($context, $cm, $course);

$url = new moodle_url('/mod/assign/submission/rplevidence/map.php', ['id' => $cm->id, 'userid' => $userid]);
$returnurl = new moodle_url('/mod/assign/view.php', ['id' => $cm->id]);
$PAGE->set_url($url);
$PAGE->set_title(get_string('maptitle', 'assignsubmission_rplevidence'));
$PAGE->set_heading($course->fullname);
$PAGE->activityheader->set_attrs(['description' => '', 'hidecompletion' => true]);

$plugin = $assign->get_submission_plugin_by_type('rplevidence');
$mapping = $plugin ? ($plugin->get_config('mapping') ?: claims::MAPPING_OPTIONAL) : claims::MAPPING_OFF;
if (!$plugin || !$plugin->is_enabled() || $mapping === claims::MAPPING_OFF) {
    throw new moodle_exception('mappingnotenabled', 'assignsubmission_rplevidence', $returnurl);
}

// The learner maps their own evidence; anyone who can edit their submission can too.
if ($userid != $USER->id) {
    require_capability('mod/assign:editothersubmission', $context);
}
if (!$assign->can_edit_submission($userid, $USER->id)) {
    throw new moodle_exception('mapnotallowed', 'assignsubmission_rplevidence', $returnurl);
}

$submission = $assign->get_instance()->teamsubmission
    ? $assign->get_group_submission($userid, 0, false)
    : $assign->get_user_submission($userid, false);

$fs = get_file_storage();
$files = $submission ? $fs->get_area_files($context->id, 'assignsubmission_rplevidence', 'submission_files',
    $submission->id, 'filename', false) : [];
$competencies = claims::linked_competencies($assign);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('maptitle', 'assignsubmission_rplevidence'), 3);

if (empty($competencies)) {
    echo $OUTPUT->notification(get_string('mapnocompetencies', 'assignsubmission_rplevidence'), 'info');
    echo $OUTPUT->continue_button($returnurl);
    echo $OUTPUT->footer();
    exit;
}
if (empty($files)) {
    echo $OUTPUT->notification(get_string('mapnofiles', 'assignsubmission_rplevidence'), 'info');
    echo $OUTPUT->continue_button(new moodle_url('/mod/assign/view.php', ['id' => $cm->id, 'action' => 'editsubmission']));
    echo $OUTPUT->footer();
    exit;
}

$mode = $plugin->get_config('mappingmode') ?: claims::MODE_PERFILE;
$existing = claims::load((int) $submission->id);
$form = new map_form($url, [
    'mode' => $mode,
    'files' => $files,
    'competencies' => $competencies,
    'context' => $context,
    'cmid' => $cm->id,
    'userid' => $userid,
    'existing' => $existing,
]);

if ($form->is_cancelled()) {
    redirect($returnurl);
} else if ($data = $form->get_data()) {
    claims::save((int) $assign->get_instance()->id, (int) $submission->id, $form->get_claims($data));
    redirect($returnurl, get_string('mapsaved', 'assignsubmission_rplevidence'), null,
        \core\output\notification::NOTIFY_SUCCESS);
}

$form->set_claims($existing);

// Show what is still unclaimed, so the learner knows what to look for.
$filenames = array_map(function($file) {
    return $file->get_filename();
}, array_values($files));
$unclaimed = claims::unclaimed($existing, $filenames, array_keys($competencies));
$intro = get_string($mode === claims::MODE_PERPC ? 'mapintroperpc' : 'mapintroperfile', 'assignsubmission_rplevidence');
echo html_writer::div($intro, 'mb-3');
if ($unclaimed) {
    $items = array_map(function($id) use ($competencies, $context) {
        return claims::label($competencies[$id], $context);
    }, $unclaimed);
    $message = get_string('mapunclaimed', 'assignsubmission_rplevidence', count($unclaimed)) .
        html_writer::alist($items, ['class' => 'mb-0 mt-2']);
    if ($mapping === claims::MAPPING_REQUIRED) {
        $message .= html_writer::div(get_string('maprequirednote', 'assignsubmission_rplevidence'), 'mt-2');
    }
    echo $OUTPUT->notification($message, 'warning', false);
} else if ($existing['timemodified']) {
    echo $OUTPUT->notification(get_string('mapallclaimed', 'assignsubmission_rplevidence'), 'success', false);
}

$form->display();
echo $OUTPUT->footer();
