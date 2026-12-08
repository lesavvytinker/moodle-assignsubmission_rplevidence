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

namespace assignsubmission_rplevidence\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use assignsubmission_rplevidence\local\claims;
use html_writer;

/**
 * Evidence mapping form: per file (tag each file with criteria) or per criterion (pick files).
 *
 * Custom data:
 * - mode: claims::MODE_PERFILE or claims::MODE_PERPC
 * - files: stored_file[] keyed by file id
 * - competencies: competency[] keyed by id
 * - context: assignment context
 * - cmid, userid
 * - existing: the claims currently saved
 *
 * @package    assignsubmission_rplevidence
 * @copyright  2026 Daniel Maloney
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class map_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mode = $this->_customdata['mode'];
        $files = $this->_customdata['files'];
        $competencies = $this->_customdata['competencies'];
        $context = $this->_customdata['context'];

        $mform->addElement('hidden', 'id', $this->_customdata['cmid']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'userid', $this->_customdata['userid']);
        $mform->setType('userid', PARAM_INT);

        $mform->addElement('html', html_writer::start_div('assignsubmission_rplevidence-tiles'));

        if ($mode === claims::MODE_PERPC) {
            $fileoptions = [];
            foreach ($files as $fileid => $file) {
                $fileoptions[$fileid] = $file->get_filename();
            }
            $accent = 0;
            foreach (claims::group_by_element($competencies, $context) as $group) {
                $accent = ($accent % 4) + 1;
                $mform->addElement('html', html_writer::start_tag('section', ['class' => 'pcm-group pcm-accent-' . $accent]) .
                    html_writer::tag('h4', $group['label'], ['class' => 'pcm-group-title']) .
                    html_writer::start_div('pcm-grid'));
                foreach ($group['competencies'] as $competencyid => $competency) {
                    $mform->addElement('html', html_writer::start_div('pcm-tile') .
                        html_writer::div(claims::label($competency, $context), 'pcm-tile-title') .
                        claims::description($competency, $context));
                    $mform->addElement('autocomplete', 'pcfiles[' . $competencyid . ']',
                        get_string('mapfilesforpc', 'assignsubmission_rplevidence'), $fileoptions, [
                            'multiple' => true,
                            'noselectionstring' => get_string('mapnothingclaimed', 'assignsubmission_rplevidence'),
                        ]);
                    $mform->addElement('textarea', 'pcnote[' . $competencyid . ']',
                        get_string('mapnote', 'assignsubmission_rplevidence'), ['rows' => 2, 'cols' => 30]);
                    $mform->setType('pcnote[' . $competencyid . ']', PARAM_TEXT);
                    $mform->addElement('html', html_writer::end_div());
                }
                $mform->addElement('html', html_writer::end_div() . html_writer::end_tag('section'));
            }
        } else {
            // Per file: one tile per uploaded file.
            $pcoptions = [];
            foreach (claims::group_by_element($competencies, $context) as $group) {
                foreach ($group['competencies'] as $competencyid => $competency) {
                    $pcoptions[$competencyid] = strip_tags(claims::label($competency, $context));
                }
            }
            $mform->addElement('html', html_writer::start_tag('section', ['class' => 'pcm-group pcm-accent-1']) .
                html_writer::tag('h4', get_string('mapyourfiles', 'assignsubmission_rplevidence'),
                    ['class' => 'pcm-group-title']) .
                html_writer::start_div('pcm-grid'));
            foreach ($files as $fileid => $file) {
                $mform->addElement('html', html_writer::start_div('pcm-tile') .
                    html_writer::div(s($file->get_filename()), 'pcm-tile-title') .
                    html_writer::div(display_size($file->get_filesize()), 'pcm-tile-desc'));
                $mform->addElement('autocomplete', 'filepcs[' . $fileid . ']',
                    get_string('mappcsforfile', 'assignsubmission_rplevidence'), $pcoptions, [
                        'multiple' => true,
                        'noselectionstring' => get_string('mapnothingclaimed', 'assignsubmission_rplevidence'),
                    ]);
                $mform->addElement('textarea', 'filenote[' . $fileid . ']',
                    get_string('mapnote', 'assignsubmission_rplevidence'), ['rows' => 2, 'cols' => 30]);
                $mform->setType('filenote[' . $fileid . ']', PARAM_TEXT);
                $mform->addElement('html', html_writer::end_div());
            }
            $mform->addElement('html', html_writer::end_div() . html_writer::end_tag('section'));
        }

        $mform->addElement('html', html_writer::end_div());
        $this->add_action_buttons(true, get_string('mapsave', 'assignsubmission_rplevidence'));
    }

    /**
     * Turn stored claims into form defaults.
     *
     * @param array $claims
     * @return void
     */
    public function set_claims(array $claims): void {
        $files = $this->_customdata['files'];
        $idbyname = [];
        foreach ($files as $fileid => $file) {
            $idbyname[$file->get_filename()] = $fileid;
        }
        $data = ['filepcs' => [], 'filenote' => [], 'pcfiles' => [], 'pcnote' => []];
        foreach ($claims['pairs'] as [$filename, $competencyid]) {
            if (!isset($idbyname[$filename])) {
                continue;
            }
            $data['filepcs'][$idbyname[$filename]][] = $competencyid;
            $data['pcfiles'][$competencyid][] = $idbyname[$filename];
        }
        foreach ($claims['filenotes'] as $filename => $note) {
            if (isset($idbyname[$filename])) {
                $data['filenote'][$idbyname[$filename]] = $note;
            }
        }
        foreach ($claims['pcnotes'] as $competencyid => $note) {
            $data['pcnote'][$competencyid] = $note;
        }
        $this->set_data($data);
    }

    /**
     * Turn submitted form data into claims, keeping only real files and linked criteria.
     *
     * @param \stdClass $data
     * @return array
     */
    public function get_claims(\stdClass $data): array {
        $files = $this->_customdata['files'];
        $competencies = $this->_customdata['competencies'];
        $claims = claims::blank();
        // Keep notes entered under the other mode, in case the teacher switches modes later.
        $existing = $this->_customdata['existing'] ?? claims::blank();

        if ($this->_customdata['mode'] === claims::MODE_PERPC) {
            $claims['filenotes'] = $existing['filenotes'];
            foreach ($competencies as $competencyid => $competency) {
                foreach ((array) ($data->pcfiles[$competencyid] ?? []) as $fileid) {
                    if (isset($files[$fileid])) {
                        $claims['pairs'][] = [$files[$fileid]->get_filename(), (int) $competencyid];
                    }
                }
                $note = trim((string) ($data->pcnote[$competencyid] ?? ''));
                if ($note !== '') {
                    $claims['pcnotes'][(int) $competencyid] = $note;
                }
            }
        } else {
            $claims['pcnotes'] = $existing['pcnotes'];
            foreach ($files as $fileid => $file) {
                foreach ((array) ($data->filepcs[$fileid] ?? []) as $competencyid) {
                    if (isset($competencies[$competencyid])) {
                        $claims['pairs'][] = [$file->get_filename(), (int) $competencyid];
                    }
                }
                $note = trim((string) ($data->filenote[$fileid] ?? ''));
                if ($note !== '') {
                    $claims['filenotes'][$file->get_filename()] = $note;
                }
            }
        }
        return $claims;
    }
}
