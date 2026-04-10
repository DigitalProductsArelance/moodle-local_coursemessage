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
 * Message history for a course.
 *
 * @package    local_coursemessage
 * @copyright  2026 Moodle Estudio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('id', PARAM_INT);
$viewmsg = optional_param('msg', 0, PARAM_INT);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 20;

$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
$context = context_course::instance($courseid);

require_login($course);
require_capability('local/coursemessage:viewhistory', $context);

$PAGE->set_url(new moodle_url('/local/coursemessage/history.php', ['id' => $courseid]));
$PAGE->set_context($context);
$PAGE->set_title(get_string('messagehistory', 'local_coursemessage'));
$PAGE->set_heading($course->fullname);
$PAGE->set_pagelayout('incourse');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('messagehistory', 'local_coursemessage'));

// Link to send new message.
echo html_writer::tag(
    'p',
    html_writer::link(
        new moodle_url('/local/coursemessage/send.php', ['id' => $courseid]),
        get_string('sendmessage', 'local_coursemessage'),
        ['class' => 'btn btn-primary btn-sm mb-3']
    )
);

if ($viewmsg) {
    // Validate message belongs to this course.
    $msg = $DB->get_record('local_coursemessage_msgs', ['id' => $viewmsg, 'courseid' => $courseid], '*', MUST_EXIST);
    $sender = $DB->get_record('user', ['id' => $msg->userfrom], 'id, firstname, lastname');

    echo html_writer::link(
        new moodle_url('/local/coursemessage/history.php', ['id' => $courseid]),
        '&larr; ' . get_string('back', 'local_coursemessage'),
        ['class' => 'btn btn-outline-secondary btn-sm mb-3']
    );

    echo html_writer::start_div('card');
    echo html_writer::start_div('card-header');
    echo html_writer::tag('h5', s($msg->subject));
    echo html_writer::tag(
        'small',
        get_string('from', 'local_coursemessage') . ': ' . fullname($sender) .
        ' | ' . get_string('date', 'local_coursemessage') . ': ' . userdate($msg->timecreated) .
        ' | ' . get_string('recipientcount', 'local_coursemessage', $msg->recipientcount),
        ['class' => 'text-muted']
    );
    echo html_writer::end_div();
    echo html_writer::start_div('card-body');
    echo format_text($msg->message, $msg->messageformat, ['context' => $context]);

    // Show attachments.
    $fs = get_file_storage();
    $files = $fs->get_area_files($context->id, 'local_coursemessage', 'attachment', $msg->id, 'filename', false);
    if (!empty($files)) {
        echo '<hr><strong>' . get_string('attachments', 'local_coursemessage') . ':</strong><ul>';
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
            echo '<li><a href="' . $url . '">' . s($file->get_filename()) . '</a></li>';
        }
        echo '</ul>';
    }

    echo html_writer::end_div();

    // Recipients - batch fetch.
    echo html_writer::start_div('card-footer');
    echo html_writer::tag('strong', get_string('recipients', 'local_coursemessage') . ':');
    $recipients = $DB->get_records('local_coursemessage_recip', ['messageid' => $msg->id]);

    if (!empty($recipients)) {
        $userids = array_column($recipients, 'userid');
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $users = $DB->get_records_select('user', "id $insql", $params, '', 'id, firstname, lastname');

        echo '<table class="table table-sm table-striped mt-2"><thead><tr>';
        echo '<th>' . get_string('firstname') . '</th>';
        echo '<th>' . get_string('lastname') . '</th>';
        echo '<th>' . get_string('status') . '</th>';
        echo '</tr></thead><tbody>';
        foreach ($recipients as $recip) {
            $u = $users[$recip->userid] ?? null;
            if (!$u) {
                continue;
            }
            $status = $recip->sent
                ? '<span class="badge badge-success bg-success">' . get_string('statussent', 'local_coursemessage') . '</span>'
                : '<span class="badge badge-danger bg-danger" title="' . s($recip->errormsg ?? '') . '">'
                    . get_string('statuserror', 'local_coursemessage') . '</span>';
            echo '<tr><td>' . s($u->firstname) . '</td><td>' . s($u->lastname) . '</td><td>' . $status . '</td></tr>';
        }
        echo '</tbody></table>';
    }

    echo html_writer::end_div();
    echo html_writer::end_div();
} else {
    // List messages with pagination.
    $totalcount = $DB->count_records('local_coursemessage_msgs', ['courseid' => $courseid]);

    if ($totalcount === 0) {
        echo $OUTPUT->notification(get_string('nomessages', 'local_coursemessage'), 'info');
    } else {
        $messages = $DB->get_records(
            'local_coursemessage_msgs',
            ['courseid' => $courseid],
            'timecreated DESC',
            '*',
            $page * $perpage,
            $perpage
        );

        // Batch fetch senders.
        $senderids = array_unique(array_column($messages, 'userfrom'));
        [$insql, $params] = $DB->get_in_or_equal($senderids, SQL_PARAMS_NAMED);
        $senders = $DB->get_records_select('user', "id $insql", $params, '', 'id, firstname, lastname');

        echo '<table class="table table-striped"><thead><tr>';
        echo '<th>' . get_string('date', 'local_coursemessage') . '</th>';
        echo '<th>' . get_string('from', 'local_coursemessage') . '</th>';
        echo '<th>' . get_string('subject', 'local_coursemessage') . '</th>';
        echo '<th>' . get_string('recipients', 'local_coursemessage') . '</th>';
        echo '<th></th>';
        echo '</tr></thead><tbody>';

        foreach ($messages as $msg) {
            $sender = $senders[$msg->userfrom] ?? null;
            $sendername = $sender ? fullname($sender) : '?';
            $detailurl = new moodle_url('/local/coursemessage/history.php', ['id' => $courseid, 'msg' => $msg->id]);
            echo '<tr>';
            echo '<td>' . userdate($msg->timecreated, '%d/%m/%Y %H:%M') . '</td>';
            echo '<td>' . s($sendername) . '</td>';
            echo '<td>' . s($msg->subject) . '</td>';
            echo '<td>' . $msg->recipientcount . '</td>';
            echo '<td><a href="' . $detailurl . '" class="btn btn-sm btn-outline-primary">' .
                get_string('viewdetails', 'local_coursemessage') . '</a></td>';
            echo '</tr>';
        }
        echo '</tbody></table>';

        // Pagination.
        echo $OUTPUT->paging_bar($totalcount, $page, $perpage, $PAGE->url);
    }
}

echo $OUTPUT->footer();
