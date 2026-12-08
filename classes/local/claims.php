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

namespace assignsubmission_rplevidence\local;

/**
 * The learner's evidence mapping: which of their files they claim show which criteria.
 *
 * Stored as JSON on the submission record:
 * {"pairs": [["resume.pdf", 12], ...], "filenotes": {"resume.pdf": "pp. 3-5"},
 *  "pcnotes": {"12": "see 2024 role"}, "timemodified": 1765000000}
 *
 * Files are identified by file name (unique within a submission). Claims for files
 * that have since been removed are ignored when read.
 *
 * Other plugins (PC matrix) read claims through {@see self::by_competency()}.
 *
 * @package    assignsubmission_rplevidence
 * @copyright  2026 Daniel Maloney
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class claims {
    /** @var string Mapping switched off. */
    const MAPPING_OFF = 'off';
    /** @var string Learners may map their evidence. */
    const MAPPING_OPTIONAL = 'optional';
    /** @var string Learners must claim evidence for every criterion before submitting. */
    const MAPPING_REQUIRED = 'required';

    /** @var string Learner tags each file with criteria. */
    const MODE_PERFILE = 'perfile';
    /** @var string Learner picks files for each criterion. */
    const MODE_PERPC = 'perpc';

    /**
     * An empty claims structure.
     *
     * @return array
     */
    public static function blank(): array {
        return ['pairs' => [], 'filenotes' => [], 'pcnotes' => [], 'timemodified' => 0];
    }

    /**
     * Load claims for a submission.
     *
     * @param int $submissionid
     * @return array
     */
    public static function load(int $submissionid): array {
        global $DB;
        $json = $DB->get_field('assignsubmission_rplevidence', 'claims', ['submission' => $submissionid]);
        return self::decode($json ?: null);
    }

    /**
     * Decode and normalise stored claims.
     *
     * @param string|null $json
     * @return array
     */
    public static function decode(?string $json): array {
        $claims = self::blank();
        if (!$json) {
            return $claims;
        }
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return $claims;
        }
        foreach ((array) ($data['pairs'] ?? []) as $pair) {
            if (is_array($pair) && count($pair) === 2 && is_string($pair[0])) {
                $claims['pairs'][] = [$pair[0], (int) $pair[1]];
            }
        }
        foreach ((array) ($data['filenotes'] ?? []) as $filename => $note) {
            if ((string) $note !== '') {
                $claims['filenotes'][(string) $filename] = (string) $note;
            }
        }
        foreach ((array) ($data['pcnotes'] ?? []) as $competencyid => $note) {
            if ((string) $note !== '') {
                $claims['pcnotes'][(int) $competencyid] = (string) $note;
            }
        }
        $claims['timemodified'] = (int) ($data['timemodified'] ?? 0);
        return $claims;
    }

    /**
     * Save claims for a submission (the submission record must already exist, or is created).
     *
     * @param int $assignid
     * @param int $submissionid
     * @param array $claims
     * @return void
     */
    public static function save(int $assignid, int $submissionid, array $claims): void {
        global $DB;
        $claims['pairs'] = array_values(array_unique(array_map(function($pair) {
            return json_encode([(string) $pair[0], (int) $pair[1]]);
        }, $claims['pairs'])));
        $claims['pairs'] = array_map(function($json) {
            return json_decode($json, true);
        }, $claims['pairs']);
        $claims['timemodified'] = time();
        $json = json_encode($claims);

        $record = $DB->get_record('assignsubmission_rplevidence', ['submission' => $submissionid]);
        if ($record) {
            $record->claims = $json;
            $DB->update_record('assignsubmission_rplevidence', $record);
        } else {
            $DB->insert_record('assignsubmission_rplevidence', (object) [
                'assignment' => $assignid,
                'submission' => $submissionid,
                'numfiles' => 0,
                'sources' => json_encode([]),
                'claims' => $json,
            ]);
        }
    }

    /**
     * Claims seen per criterion, ignoring files that are no longer in the submission.
     *
     * @param array $claims
     * @param string[] $filenames File names currently in the submission.
     * @return array [competencyid => ['files' => string[], 'notes' => string[] (each labelled with its file),
     *     'pcnote' => string, 'filenotes' => [filename => note]]]
     */
    public static function by_competency(array $claims, array $filenames): array {
        $present = array_flip($filenames);
        $result = [];
        foreach ($claims['pairs'] as [$filename, $competencyid]) {
            if (!isset($present[$filename])) {
                continue;
            }
            $result[$competencyid]['files'][] = $filename;
        }
        foreach ($result as $competencyid => &$entry) {
            $entry['files'] = array_values(array_unique($entry['files']));
            sort($entry['files'], SORT_NATURAL | SORT_FLAG_CASE);
            $entry['notes'] = [];
            $entry['pcnote'] = (string) ($claims['pcnotes'][$competencyid] ?? '');
            $entry['filenotes'] = [];
            if ($entry['pcnote'] !== '') {
                $entry['notes'][] = $entry['pcnote'];
            }
            foreach ($entry['files'] as $filename) {
                if (!empty($claims['filenotes'][$filename])) {
                    $entry['filenotes'][$filename] = $claims['filenotes'][$filename];
                    $entry['notes'][] = $filename . ': ' . $claims['filenotes'][$filename];
                }
            }
        }
        unset($entry);
        // Criterion notes without files still count as something to show the assessor.
        foreach ($claims['pcnotes'] as $competencyid => $note) {
            if (!isset($result[$competencyid])) {
                $result[$competencyid] = ['files' => [], 'notes' => [$note], 'pcnote' => $note, 'filenotes' => []];
            }
        }
        return $result;
    }

    /**
     * Criteria (by id) with no file claimed.
     *
     * @param array $claims
     * @param string[] $filenames
     * @param int[] $competencyids Linked criteria.
     * @return int[]
     */
    public static function unclaimed(array $claims, array $filenames, array $competencyids): array {
        $bycomp = self::by_competency($claims, $filenames);
        return array_values(array_filter($competencyids, function($id) use ($bycomp) {
            return empty($bycomp[$id]['files']);
        }));
    }

    /**
     * Competencies linked to an assignment's course module, in linked order.
     *
     * @param \assign $assign
     * @return \core_competency\competency[] keyed by id
     */
    public static function linked_competencies(\assign $assign): array {
        if (!\core_competency\api::is_enabled()) {
            return [];
        }
        return \core_competency\course_module_competency::list_competencies($assign->get_course_module()->id);
    }

    /**
     * Group competencies by their parent (unit element), keeping order.
     *
     * @param \core_competency\competency[] $competencies
     * @param \context $context
     * @return array[] each ['label' => string, 'competencies' => competency[]]
     */
    public static function group_by_element(array $competencies, \context $context): array {
        $groups = [];
        $parents = [];
        foreach ($competencies as $competencyid => $competency) {
            $parentid = (int) $competency->get('parentid');
            if (!isset($groups[$parentid])) {
                $label = get_string('ungrouped', 'assignsubmission_rplevidence');
                if ($parentid) {
                    if (!array_key_exists($parentid, $parents)) {
                        $parents[$parentid] = \core_competency\competency::get_record(['id' => $parentid]);
                    }
                    if ($parents[$parentid]) {
                        $label = self::label($parents[$parentid], $context);
                    }
                }
                $groups[$parentid] = ['label' => $label, 'competencies' => []];
            }
            $groups[$parentid]['competencies'][$competencyid] = $competency;
        }
        return array_values($groups);
    }

    /**
     * Readable competency label (ID number then short name).
     *
     * @param \core_competency\competency $competency
     * @param \context $context
     * @return string
     */
    public static function label($competency, \context $context): string {
        $label = format_string($competency->get('shortname'), true, ['context' => $context]);
        $idnumber = (string) $competency->get('idnumber');
        if ($idnumber !== '' && $idnumber !== $competency->get('shortname')) {
            $label = s($idnumber) . ' ' . $label;
        }
        return $label;
    }

    /**
     * Full description HTML, unless it only repeats the short name.
     *
     * @param \core_competency\competency $competency
     * @param \context $context
     * @return string
     */
    public static function description($competency, \context $context): string {
        $description = (string) $competency->get('description');
        if (trim(strip_tags($description)) === '') {
            return '';
        }
        $normalise = function(string $text): string {
            $text = \core_text::strtolower(trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5)));
            $text = preg_replace('/^[a-z]{1,4}\d+(\.\d+)*\s+/', '', $text);
            $text = preg_replace('/(\.\.\.|…)$/u', '', $text);
            return preg_replace('/\s+/', ' ', trim($text, " \t\n\r\0\x0B.:;,"));
        };
        if ($normalise($description) === $normalise((string) $competency->get('shortname'))) {
            return '';
        }
        return \html_writer::div(format_text($description, $competency->get('descriptionformat'),
            ['context' => $context]), 'pcm-tile-desc');
    }
}
