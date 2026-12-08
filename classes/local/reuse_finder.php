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
 * Finds files a learner has already submitted to other RPL evidence assignments.
 *
 * Only the learner's own files, from their latest submission in each other
 * assignment that uses this plugin, within the configured course scope.
 *
 * @package    assignsubmission_rplevidence
 * @copyright  2026 Daniel Maloney
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reuse_finder {
    /** @var string Only courses in the same category. */
    const SCOPE_CATEGORY = 'category';
    /** @var string Any course under the parent of the course's category (e.g. every intake of a qualification). */
    const SCOPE_PARENT = 'parent';
    /** @var string Any course under the same top-level category. */
    const SCOPE_TOPLEVEL = 'toplevel';
    /** @var string Any course on the site. */
    const SCOPE_SITE = 'site';

    /** @var string Component that owns the files. */
    const COMPONENT = 'assignsubmission_rplevidence';
    /** @var string File area. */
    const FILEAREA = 'submission_files';

    /**
     * Get files this learner could reuse in the given assignment.
     *
     * @param int $userid The learner.
     * @param int $assignid The assignment being submitted to (excluded from results).
     * @param int $courseid The course of that assignment, used for scope.
     * @param string[] $existinghashes Content hashes already in this submission (excluded).
     * @param array $acceptedtypes Normalised accepted file types for this assignment ([] = any).
     * @param int $maxbytes Maximum file size allowed in this assignment (0 = no limit).
     * @return \stdClass[] Candidate files keyed by file id. One entry per distinct file (content + name).
     */
    public static function get_candidates(int $userid, int $assignid, int $courseid, array $existinghashes,
            array $acceptedtypes, int $maxbytes): array {
        global $DB;

        $scope = get_config('assignsubmission_rplevidence', 'reusescope') ?: self::SCOPE_PARENT;

        $params = [
            'component' => self::COMPONENT,
            'filearea' => self::FILEAREA,
            'ctxlevel' => CONTEXT_MODULE,
            'modname' => 'assign',
            'userid' => $userid,
            'assignid' => $assignid,
            'dot' => '.',
        ];

        $scopesql = '';
        if ($scope !== self::SCOPE_SITE) {
            $categoryids = self::get_scope_category_ids($courseid, $scope);
            if (empty($categoryids)) {
                return [];
            }
            [$insql, $inparams] = $DB->get_in_or_equal($categoryids, SQL_PARAMS_NAMED, 'cat');
            $scopesql = "AND c.category $insql";
            $params += $inparams;
        }

        $sql = "SELECT f.id, f.contenthash, f.filename, f.filepath, f.filesize, f.mimetype, f.timecreated,
                       c.id AS courseid, c.shortname AS courseshortname, a.id AS assignid, a.name AS assignname,
                       cm.id AS cmid
                  FROM {files} f
                  JOIN {context} ctx ON ctx.id = f.contextid AND ctx.contextlevel = :ctxlevel
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {assign_submission} s ON s.id = f.itemid AND s.assignment = cm.instance
                  JOIN {assign} a ON a.id = s.assignment
                  JOIN {course} c ON c.id = cm.course
                 WHERE f.component = :component
                   AND f.filearea = :filearea
                   AND f.filename <> :dot
                   AND s.userid = :userid
                   AND s.latest = 1
                   AND a.id <> :assignid
                       $scopesql
              ORDER BY c.shortname, a.name, f.filename, f.id";

        $records = $DB->get_records_sql($sql, $params);

        $util = new \core_form\filetypes_util();
        $seen = array_flip($existinghashes);
        $result = [];
        foreach ($records as $record) {
            // Show each distinct file once, even if it has already been reused in several courses.
            $key = $record->contenthash . '|' . $record->filename;
            if (isset($seen[$record->contenthash]) || isset($seen[$key])) {
                continue;
            }
            if (!empty($acceptedtypes) && !$util->is_allowed_file_type($record->filename, $acceptedtypes)) {
                continue;
            }
            if ($maxbytes > 0 && $record->filesize > $maxbytes) {
                continue;
            }
            $seen[$key] = true;
            $result[$record->id] = $record;
        }
        return $result;
    }

    /**
     * Work out which course categories are in scope.
     *
     * @param int $courseid
     * @param string $scope
     * @return int[]
     */
    protected static function get_scope_category_ids(int $courseid, string $scope): array {
        global $DB;

        $categoryid = (int) $DB->get_field('course', 'category', ['id' => $courseid]);
        if (!$categoryid) {
            return [];
        }
        if ($scope === self::SCOPE_CATEGORY) {
            return [$categoryid];
        }

        $path = $DB->get_field('course_categories', 'path', ['id' => $categoryid]);
        $parts = array_values(array_filter(explode('/', (string) $path)));
        if ($scope === self::SCOPE_PARENT) {
            // Parent scope: the parent of the course's category and everything beneath it, for example
            // every intake subcategory of a qualification. A course in a top-level category has no
            // parent, so its own category (and everything beneath it) is used instead.
            $keep = max(1, count($parts) - 1);
        } else {
            // Top-level scope: the course's top-level category and everything beneath it.
            $keep = 1;
        }
        $parts = array_slice($parts, 0, $keep);
        if (empty($parts)) {
            $parts = [$categoryid];
        }
        $topid = (int) end($parts);
        // Category paths look like /3/7/12, so match on the chosen category's full path.
        $toppath = '/' . implode('/', $parts);

        $like = $DB->sql_like('path', ':pathlike');
        $ids = $DB->get_fieldset_select('course_categories', 'id', "id = :topid OR $like",
            ['topid' => $topid, 'pathlike' => $DB->sql_like_escape($toppath) . '/%']);
        return array_map('intval', $ids);
    }
}
