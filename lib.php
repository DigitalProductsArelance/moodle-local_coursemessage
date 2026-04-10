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
 * Library functions for local_coursemessage.
 *
 * @package    local_coursemessage
 * @copyright  2026 Moodle Estudio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Navigation is handled via the secondary_extend hook in classes/hook_callbacks.php.

/**
 * Serve plugin files (attachments).
 *
 * Only users enrolled in the course can download attachments.
 *
 * @param stdClass $course The course object.
 * @param stdClass $cm The course module object (unused).
 * @param context $context The context.
 * @param string $filearea The file area.
 * @param array $args The file arguments.
 * @param bool $forcedownload Whether to force download.
 * @param array $options Additional options.
 * @return bool False if the file is not found.
 */
function local_coursemessage_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel != CONTEXT_COURSE) {
        return false;
    }

    require_login($course);

    if ($filearea !== 'attachment') {
        return false;
    }

    // Verify user is enrolled in the course.
    if (!is_enrolled($context)) {
        return false;
    }

    $itemid = array_shift($args);

    // Verify the message belongs to this course.
    global $DB;
    $msg = $DB->get_record('local_coursemessage_msgs', ['id' => $itemid, 'courseid' => $course->id]);
    if (!$msg) {
        return false;
    }

    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';

    $fs = get_file_storage();
    $file = $fs->get_file($context->id, 'local_coursemessage', $filearea, $itemid, $filepath, $filename);

    if (!$file) {
        return false;
    }

    send_stored_file($file, 86400, 0, $forcedownload, $options);
}
