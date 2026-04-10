<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * CLI script to remove duplicate activities from a course created by repeated imports.
 *
 * Usage: php local/coursemessage/cli/cleanup_duplicates.php --courseid=1839
 *
 * @package    local_coursemessage
 * @copyright  2026 Moodle Estudio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');

[$options, $unrecognized] = cli_get_params(['courseid' => 0]);

$courseid = (int) $options['courseid'];
if (!$courseid) {
    cli_error('Usage: php cleanup_duplicates.php --courseid=ID');
}

$course = $DB->get_record('course', ['id' => $courseid]);
if (!$course) {
    cli_error("Course {$courseid} not found.");
}

cli_writeln("Analyzing course: {$course->fullname} (id={$courseid})");

// Get all course modules grouped by type, name, and section.
$sql = "SELECT cm.id AS cmid, m.name AS modname, cm.instance, cm.section, cm.module
        FROM {course_modules} cm
        JOIN {modules} m ON m.id = cm.module
        WHERE cm.course = :courseid
        ORDER BY m.name, cm.section, cm.id";

$modules = $DB->get_records_sql($sql, ['courseid' => $courseid]);

// Group by type + name + section to find duplicates.
$groups = [];
foreach ($modules as $mod) {
    // Get the instance name from the module table.
    $name = $DB->get_field($mod->modname, 'name', ['id' => $mod->instance]);
    if ($name === false) {
        $name = '(no name)';
    }
    $key = $mod->modname . '|' . $name . '|' . $mod->section;
    if (!isset($groups[$key])) {
        $groups[$key] = [];
    }
    $groups[$key][] = $mod->cmid;
}

// Find groups with duplicates and collect cmids to delete.
$todelete = [];
$tokeep = 0;
foreach ($groups as $key => $cmids) {
    if (count($cmids) > 1) {
        [$type, $name, $section] = explode('|', $key, 3);
        $keep = min($cmids); // Keep the first one (lowest cmid).
        $delete = array_filter($cmids, fn($id) => $id != $keep);
        cli_writeln("  {$type} \"{$name}\": keeping cmid {$keep}, deleting " . count($delete) . " duplicates");
        $todelete = array_merge($todelete, $delete);
        $tokeep++;
    }
}

if (empty($todelete)) {
    cli_writeln("No duplicates found.");
    exit(0);
}

cli_writeln("");
cli_writeln("Total: " . count($todelete) . " duplicate activities to delete, {$tokeep} to keep.");
cli_writeln("Deleting...");

$deleted = 0;
$errors = 0;
foreach ($todelete as $cmid) {
    try {
        course_delete_module($cmid);
        $deleted++;
    } catch (\Exception $e) {
        cli_writeln("  [ERROR] cmid {$cmid}: " . $e->getMessage());
        $errors++;
    }
}

cli_writeln("");
cli_writeln("Done: {$deleted} deleted, {$errors} errors.");
