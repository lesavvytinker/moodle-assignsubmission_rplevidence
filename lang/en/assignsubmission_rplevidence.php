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
 * English strings for the RPL evidence submission plugin.
 *
 * @package    assignsubmission_rplevidence
 * @copyright  2026 Daniel Maloney
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['acceptedfiletypes'] = 'Accepted file types';
$string['acceptedfiletypes_help'] = 'Leave empty to accept any file type.';
$string['allowreuse'] = 'Let learners reuse evidence from sibling courses';
$string['allowreuse_help'] = 'If enabled, learners see a list of files they have already submitted to other RPL evidence assignments (within the scope the site administrator has set) and can add them here without uploading them again. Reused files are copied into this submission, so they stay with this course even if the other course is deleted, and the source course and assignment are shown to the assessor.';
$string['countfiles'] = '{$a} files';
$string['countreused'] = '{$a} reused from other courses';
$string['default'] = 'Enabled by default';
$string['default_help'] = 'If set, RPL evidence submissions are enabled by default for new assignments.';
$string['enabled'] = 'RPL evidence';
$string['enabled_help'] = 'If enabled, learners upload RPL evidence and can reuse files they have already submitted in sibling RPL courses.';
$string['eventassessableuploaded'] = 'RPL evidence saved.';
$string['mapafterupload'] = 'Once your files are saved, use <strong>Map your evidence</strong> on the submission page to show which criteria each file covers.';
$string['mapallclaimed'] = 'Every criterion has evidence claimed. Your assessor will check each one.';
$string['mapbutton'] = 'Map your evidence';
$string['mapclaimedfiles'] = 'Evidence claimed';
$string['mapcriterion'] = 'Criterion';
$string['mapfilesforpc'] = 'Files that show this';
$string['mapforlearner'] = 'Map this learner\'s evidence (saved files only)';
$string['mapheading'] = 'Learner\'s evidence mapping';
$string['mapintroperfile'] = 'For each file, choose the criteria you think it shows. Add a note to point your assessor to the right place, for example "pages 3 to 5" or "my 2024 role". For a recording, give the time, for example "12:30 explaining how I moderate", and your assessor can play it from there. Your assessor makes the final judgement on every criterion.';
$string['mapintroperpc'] = 'For each criterion, choose the file(s) you think show it. Add a note to point your assessor to the right place, for example "pages 3 to 5". For a recording, give the time, for example "interview.mp3 12:30". Your assessor makes the final judgement on every criterion.';
$string['mapnocompetencies'] = 'No criteria are linked to this assignment yet, so there is nothing to map.';
$string['mapnofiles'] = 'Upload your evidence first, then come back to map it.';
$string['mapnotallowed'] = 'You cannot change the evidence mapping for this submission now.';
$string['mapnotclaimed'] = 'Not claimed';
$string['mapnote'] = 'Note for the assessor';
$string['mapnothingclaimed'] = 'Nothing claimed yet';
$string['mappcsforfile'] = 'Criteria this file shows';
$string['mapping'] = 'Learner evidence mapping';
$string['mapping_help'] = 'Learners show which criteria (the competencies linked to this assignment) each piece of evidence covers. Assessors see the claims in the submission and in the PC matrix, but still make every judgement.

* Off: no mapping.
* Optional: learners can map their evidence.
* Required: learners cannot submit for grading until every criterion has at least one file claimed. This only applies when learners have to click Submit.';
$string['mappingmode'] = 'Mapping layout';
$string['mappingmode_help'] = 'Per file: the learner tags each uploaded file with the criteria it shows. This is usually quicker for learners. Per criterion: the learner picks files for each criterion. Either way the assessor sees the claims per criterion.';
$string['mappingmodeperfile'] = 'Per uploaded file';
$string['mappingmodeperpc'] = 'Per criterion';
$string['mappingnotenabled'] = 'Evidence mapping is not switched on for this assignment.';
$string['mappingoff'] = 'Off';
$string['mappingoptional'] = 'Optional';
$string['mappingrequired'] = 'Required before submitting';
$string['mapprecheck'] = 'Before you submit, claim evidence for every criterion. {$a} criteria have no file claimed yet.';
$string['maprequirednote'] = 'You need to claim evidence for every criterion before you can submit.';
$string['mapsave'] = 'Save mapping';
$string['mapsaved'] = 'Evidence mapping saved.';
$string['mapsummary'] = 'Criteria claimed: {$a->claimed} of {$a->total}';
$string['maptitle'] = 'Map your evidence';
$string['mapunclaimed'] = '{$a} criteria have no evidence claimed yet:';
$string['mapyourfiles'] = 'Your evidence files';
$string['maxbytes'] = 'Maximum file size';
$string['maxbytesdefault_help'] = 'Default maximum size for each evidence file.';
$string['maxfiles'] = 'Maximum number of files';
$string['maxfilesdefault'] = 'Maximum files per submission';
$string['maxfilesdefault_help'] = 'The highest number of files a teacher can allow in one RPL evidence submission. RPL portfolios are often large, so this defaults higher than the standard file submission.';
$string['pluginname'] = 'RPL evidence';
$string['privacy:metadata:assignmentid'] = 'The assignment ID.';
$string['privacy:metadata:claims'] = 'The learner\'s evidence mapping: which files they claim show which criteria, and their notes.';
$string['privacy:metadata:filepurpose'] = 'Files submitted as RPL evidence.';
$string['privacy:metadata:sources'] = 'For each reused file: the course and assignment it was originally submitted to, when it was reused and by whom.';
$string['privacy:metadata:submissionid'] = 'The submission ID.';
$string['privacy:metadata:tablesummary'] = 'Stores the number of files and where any reused files came from.';
$string['privacy:sourcespath'] = 'Reused evidence sources';
$string['reusedfrom'] = '{$a->filename}: reused from {$a->course}, {$a->assignment} ({$a->date})';
$string['reusedheading'] = 'Evidence reused from other courses';
$string['reuseheading'] = 'Reuse evidence you have already submitted';
$string['reuseintro'] = 'Tick any files from your other RPL courses that also apply here. They are added to this submission when you save, so you do not need to upload them again.';
$string['reuseoption'] = '{$a->filename} <span class="text-muted small">({$a->course}, {$a->assignment}, {$a->size}, {$a->date})</span>';
$string['reusescope'] = 'Where learners can reuse evidence from';
$string['reusescope_help'] = 'Which courses a learner\'s earlier RPL evidence can come from. Learners only ever see their own files.

* **Courses under the parent category** (default) suits one category per qualification with a subcategory per intake: evidence from the June intake can be reused in the August intake of the same qualification, but not in another qualification. A course in a top-level category uses its own category and everything beneath it.
* **Courses in the same category** only looks at courses sitting directly in the same category, not its subcategories.
* **Courses under the same top-level category** reaches up to the top of the category tree, which may span several qualifications.';
$string['scopecategory'] = 'Courses in the same category';
$string['scopeparent'] = 'Courses under the parent category (e.g. every intake of a qualification)';
$string['scopesite'] = 'Any course on the site';
$string['scopetoplevel'] = 'Courses under the same top-level category';
$string['toomanyfiles'] = 'You can add up to {$a} files to this submission, counting uploads and reused files together.';
$string['ungrouped'] = 'Other criteria';
$string['uploadnew'] = 'Upload evidence';
