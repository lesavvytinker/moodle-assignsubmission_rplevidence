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
 * Admin settings for the RPL evidence submission plugin.
 *
 * @package    assignsubmission_rplevidence
 * @copyright  2026 Daniel Maloney
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use assignsubmission_rplevidence\local\reuse_finder;

$settings->add(new admin_setting_configcheckbox('assignsubmission_rplevidence/default',
    new lang_string('default', 'assignsubmission_rplevidence'),
    new lang_string('default_help', 'assignsubmission_rplevidence'), 0));

$settings->add(new admin_setting_configselect('assignsubmission_rplevidence/reusescope',
    new lang_string('reusescope', 'assignsubmission_rplevidence'),
    new lang_string('reusescope_help', 'assignsubmission_rplevidence'),
    reuse_finder::SCOPE_PARENT,
    [
        reuse_finder::SCOPE_PARENT => new lang_string('scopeparent', 'assignsubmission_rplevidence'),
        reuse_finder::SCOPE_CATEGORY => new lang_string('scopecategory', 'assignsubmission_rplevidence'),
        reuse_finder::SCOPE_TOPLEVEL => new lang_string('scopetoplevel', 'assignsubmission_rplevidence'),
        reuse_finder::SCOPE_SITE => new lang_string('scopesite', 'assignsubmission_rplevidence'),
    ]));

$settings->add(new admin_setting_configtext('assignsubmission_rplevidence/maxfiles',
    new lang_string('maxfilesdefault', 'assignsubmission_rplevidence'),
    new lang_string('maxfilesdefault_help', 'assignsubmission_rplevidence'), 50, PARAM_INT));

$settings->add(new admin_setting_filetypes('assignsubmission_rplevidence/filetypes',
    new lang_string('acceptedfiletypes', 'assignsubmission_rplevidence'),
    new lang_string('acceptedfiletypes_help', 'assignsubmission_rplevidence'), ''));

if (isset($CFG->maxbytes)) {
    $maxbytes = get_config('assignsubmission_rplevidence', 'maxbytes');
    $settings->add(new admin_setting_configselect('assignsubmission_rplevidence/maxbytes',
        new lang_string('maxbytes', 'assignsubmission_rplevidence'),
        new lang_string('maxbytesdefault_help', 'assignsubmission_rplevidence'),
        $CFG->maxbytes,
        get_max_upload_sizes($CFG->maxbytes, 0, 0, $maxbytes)));
}
