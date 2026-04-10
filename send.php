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
 * Send a message to course participants.
 *
 * @package    local_coursemessage
 * @copyright  2026 Moodle Estudio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/lib/filelib.php');

$courseid = required_param('id', PARAM_INT);

$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
$context = context_course::instance($courseid);

require_login($course);
require_capability('local/coursemessage:send', $context);

$PAGE->set_url(new moodle_url('/local/coursemessage/send.php', ['id' => $courseid]));
$PAGE->set_context($context);
$PAGE->set_title(get_string('sendmessage', 'local_coursemessage'));
$PAGE->set_heading($course->fullname);
$PAGE->set_pagelayout('incourse');
$PAGE->set_secondary_active_tab('coursemessage');

// Get enrolled users with minimal fields.
$enrolledusers = get_enrolled_users(
    $context,
    '',
    0,
    'u.id, u.firstname, u.lastname, u.email',
    'u.lastname, u.firstname'
);
$enrolleduserids = array_keys($enrolledusers);

// Batch-fetch all role assignments for this course in a single query.
$roleassignments = [];
$allroles = [];
if (!empty($enrolleduserids)) {
    [$insql, $params] = $DB->get_in_or_equal($enrolleduserids, SQL_PARAMS_NAMED);
    $params['contextid'] = $context->id;
    $sql = "SELECT ra.id, ra.userid, r.shortname, r.id AS roleid
              FROM {role_assignments} ra
              JOIN {role} r ON r.id = ra.roleid
             WHERE ra.contextid = :contextid AND ra.userid $insql";
    $ras = $DB->get_records_sql($sql, $params);
    foreach ($ras as $ra) {
        if (!isset($roleassignments[$ra->userid])) {
            $roleassignments[$ra->userid] = [];
        }
        $roleassignments[$ra->userid][] = $ra->shortname;
        if (!isset($allroles[$ra->shortname])) {
            $allroles[$ra->shortname] = (object)[
                'shortname' => $ra->shortname,
                'localname' => role_get_name($DB->get_record('role', ['id' => $ra->roleid]), $context),
            ];
        }
    }
}

// Build user list with roles.
$userlist = [];
foreach ($enrolledusers as $user) {
    $user->roleshortnames = $roleassignments[$user->id] ?? [];
    $user->roles = [];
    foreach ($user->roleshortnames as $shortname) {
        if (isset($allroles[$shortname])) {
            $user->roles[] = $allroles[$shortname]->localname;
        }
    }
    $userlist[] = $user;
}

uasort($allroles, fn($a, $b) => strcmp($a->localname, $b->localname));

$form = new \local_coursemessage\form\message_form(
    new moodle_url('/local/coursemessage/send.php', ['id' => $courseid]),
    [
        'courseid' => $courseid,
        'users' => $userlist,
        'roles' => $allroles,
    ]
);

if ($form->is_cancelled()) {
    redirect(new moodle_url('/course/view.php', ['id' => $courseid]));
}

if ($data = $form->get_data()) {
    require_sesskey();

    // Recipients come from raw HTML checkboxes (not moodleform advcheckbox).
    $rawrecipients = optional_param_array('recipients', [], PARAM_INT);
    $selectedusers = [];
    foreach ($rawrecipients as $userid => $selected) {
        $userid = (int)$userid;
        if ($selected && in_array($userid, $enrolleduserids)) {
            $selectedusers[] = $userid;
        }
    }

    if (empty($selectedusers)) {
        redirect(
            $PAGE->url,
            get_string('norecipients', 'local_coursemessage'),
            null,
            \core\output\notification::NOTIFY_ERROR
        );
    }

    $subject = clean_param($data->subject, PARAM_TEXT);
    $messagebody = clean_text($data->messagebody['text']);
    $messageformat = $data->messagebody['format'];

    // Save message record to get ID for file storage.
    $msgrecord = new stdClass();
    $msgrecord->courseid = $courseid;
    $msgrecord->userfrom = $USER->id;
    $msgrecord->subject = $subject;
    $msgrecord->message = $messagebody;
    $msgrecord->messageformat = $messageformat;
    $msgrecord->recipientcount = count($selectedusers);
    $msgrecord->timecreated = time();
    $msgrecord->id = $DB->insert_record('local_coursemessage_msgs', $msgrecord);

    // Move files from draft to permanent storage.
    $draftitemid = $data->attachments;
    file_save_draft_area_files(
        $draftitemid,
        $context->id,
        'local_coursemessage',
        'attachment',
        $msgrecord->id,
        ['maxfiles' => 5, 'maxbytes' => 10485760]
    );

    // Build attachment links for message body.
    $attachmentlinks = '';
    $fs = get_file_storage();
    $files = $fs->get_area_files($context->id, 'local_coursemessage', 'attachment', $msgrecord->id, 'filename', false);
    if (!empty($files)) {
        $attachmentlinks = '<br><hr><strong>' . get_string('attachments', 'local_coursemessage') . ':</strong><ul>';
        foreach ($files as $file) {
            $url = moodle_url::make_pluginfile_url(
                $file->get_contextid(),
                $file->get_component(),
                $file->get_filearea(),
                $file->get_itemid(),
                $file->get_filepath(),
                $file->get_filename(),
                true
            );
            $attachmentlinks .= '<li><a href="' . $url . '">' . s($file->get_filename()) . '</a></li>';
        }
        $attachmentlinks .= '</ul>';
    }

    $fullmessage = $messagebody . $attachmentlinks;

    // Pre-fetch all recipient users in a single query.
    [$insql, $params] = $DB->get_in_or_equal($selectedusers, SQL_PARAMS_NAMED);
    $recipients = $DB->get_records_select('user', "id $insql AND deleted = 0", $params);

    $sentcount = 0;

    foreach ($selectedusers as $userid) {
        if (!isset($recipients[$userid])) {
            continue;
        }

        $reciprecord = new stdClass();
        $reciprecord->messageid = $msgrecord->id;
        $reciprecord->userid = $userid;

        $reciprecord->sent = 1;
        $sentcount++;

        $DB->insert_record('local_coursemessage_recip', $reciprecord);
    }

    redirect(
        new moodle_url('/local/coursemessage/history.php', ['id' => $courseid]),
        get_string('messagesent', 'local_coursemessage', $sentcount),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();

echo '<div class="d-flex justify-content-between align-items-center mb-3">';
echo $OUTPUT->heading(get_string('newmessage', 'local_coursemessage'), 3, 'mb-0');
echo html_writer::link(
    new moodle_url('/local/coursemessage/history.php', ['id' => $courseid]),
    get_string('messagehistory', 'local_coursemessage'),
    ['class' => 'btn btn-outline-secondary']
);
echo '</div>';

$form->display();

$PAGE->requires->js_call_amd('local_coursemessage/recipients_filter', 'init');

echo $OUTPUT->footer();
