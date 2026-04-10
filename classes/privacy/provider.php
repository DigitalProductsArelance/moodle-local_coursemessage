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
 * Privacy provider for local_coursemessage.
 *
 * @package    local_coursemessage
 * @copyright  2026 Moodle Estudio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_coursemessage\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider implementation for local_coursemessage.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the personal data stored by this plugin.
     *
     * @param collection $collection The collection to add metadata to.
     * @return collection The updated collection.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_coursemessage_msgs', [
            'courseid' => 'privacy:metadata:msgs:courseid',
            'userfrom' => 'privacy:metadata:msgs:userfrom',
            'subject' => 'privacy:metadata:msgs:subject',
            'message' => 'privacy:metadata:msgs:message',
            'timecreated' => 'privacy:metadata:msgs:timecreated',
        ], 'privacy:metadata:msgs');

        $collection->add_database_table('local_coursemessage_recip', [
            'messageid' => 'privacy:metadata:recip:messageid',
            'userid' => 'privacy:metadata:recip:userid',
        ], 'privacy:metadata:recip');

        return $collection;
    }

    /**
     * Get the list of contexts that contain user data for the specified user.
     *
     * @param int $userid The user ID.
     * @return contextlist The contextlist containing contexts with user data.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        // Contexts where the user sent messages.
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {local_coursemessage_msgs} m ON m.courseid = ctx.instanceid
                 WHERE ctx.contextlevel = :contextlevel
                   AND m.userfrom = :userid";
        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_COURSE,
            'userid' => $userid,
        ]);

        // Contexts where the user received messages.
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {local_coursemessage_msgs} m ON m.courseid = ctx.instanceid
                  JOIN {local_coursemessage_recip} r ON r.messageid = m.id
                 WHERE ctx.contextlevel = :contextlevel
                   AND r.userid = :userid";
        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_COURSE,
            'userid' => $userid,
        ]);

        return $contextlist;
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist The userlist to add users to.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context->contextlevel != CONTEXT_COURSE) {
            return;
        }

        // Users who sent messages.
        $sql = "SELECT m.userfrom AS userid
                  FROM {local_coursemessage_msgs} m
                 WHERE m.courseid = :courseid";
        $userlist->add_from_sql('userid', $sql, ['courseid' => $context->instanceid]);

        // Users who received messages.
        $sql = "SELECT r.userid
                  FROM {local_coursemessage_recip} r
                  JOIN {local_coursemessage_msgs} m ON m.id = r.messageid
                 WHERE m.courseid = :courseid";
        $userlist->add_from_sql('userid', $sql, ['courseid' => $context->instanceid]);
    }

    /**
     * Export all user data for the specified approved contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts to export data for.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $userid = $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_COURSE) {
                continue;
            }

            // Export sent messages.
            $messages = $DB->get_records('local_coursemessage_msgs', [
                'courseid' => $context->instanceid,
                'userfrom' => $userid,
            ]);

            foreach ($messages as $message) {
                $data = (object) [
                    'subject' => $message->subject,
                    'message' => $message->message,
                    'recipientcount' => $message->recipientcount,
                    'timecreated' => \core_privacy\local\request\transform::datetime($message->timecreated),
                ];
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_coursemessage'), $message->id],
                    $data
                );
            }
        }
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * @param \context $context The context to delete data for.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;

        if ($context->contextlevel != CONTEXT_COURSE) {
            return;
        }

        $messageids = $DB->get_fieldset_select('local_coursemessage_msgs', 'id', 'courseid = ?', [$context->instanceid]);
        if (!empty($messageids)) {
            [$insql, $params] = $DB->get_in_or_equal($messageids);
            $DB->delete_records_select('local_coursemessage_recip', "messageid $insql", $params);
        }
        $DB->delete_records('local_coursemessage_msgs', ['courseid' => $context->instanceid]);
    }

    /**
     * Delete all user data for the specified user in the specified contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts and user to delete data for.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;

        $userid = $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_COURSE) {
                continue;
            }

            // Delete recipient records for this user.
            $sql = "SELECT r.id
                      FROM {local_coursemessage_recip} r
                      JOIN {local_coursemessage_msgs} m ON m.id = r.messageid
                     WHERE m.courseid = :courseid AND r.userid = :userid";
            $recipids = $DB->get_fieldset_sql($sql, [
                'courseid' => $context->instanceid,
                'userid' => $userid,
            ]);
            if (!empty($recipids)) {
                [$insql, $params] = $DB->get_in_or_equal($recipids);
                $DB->delete_records_select('local_coursemessage_recip', "id $insql", $params);
            }

            // Delete sent messages by this user.
            $messageids = $DB->get_fieldset_select(
                'local_coursemessage_msgs',
                'id',
                'courseid = ? AND userfrom = ?',
                [$context->instanceid, $userid]
            );
            if (!empty($messageids)) {
                [$insql, $params] = $DB->get_in_or_equal($messageids);
                $DB->delete_records_select('local_coursemessage_recip', "messageid $insql", $params);
            }
            $DB->delete_records('local_coursemessage_msgs', [
                'courseid' => $context->instanceid,
                'userfrom' => $userid,
            ]);
        }
    }

    /**
     * Delete multiple users' data within a single context.
     *
     * @param approved_userlist $userlist The approved context and user list to delete data for.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;

        $context = $userlist->get_context();
        if ($context->contextlevel != CONTEXT_COURSE) {
            return;
        }

        $userids = $userlist->get_userids();
        if (empty($userids)) {
            return;
        }

        [$usersql, $userparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);

        // Delete recipient records.
        $sql = "SELECT r.id
                  FROM {local_coursemessage_recip} r
                  JOIN {local_coursemessage_msgs} m ON m.id = r.messageid
                 WHERE m.courseid = :courseid AND r.userid $usersql";
        $params = array_merge(['courseid' => $context->instanceid], $userparams);
        $recipids = $DB->get_fieldset_sql($sql, $params);
        if (!empty($recipids)) {
            [$insql, $inparams] = $DB->get_in_or_equal($recipids);
            $DB->delete_records_select('local_coursemessage_recip', "id $insql", $inparams);
        }

        // Delete sent messages.
        $messageids = $DB->get_fieldset_sql(
            "SELECT id FROM {local_coursemessage_msgs} WHERE courseid = :courseid AND userfrom $usersql",
            $params
        );
        if (!empty($messageids)) {
            [$insql, $inparams] = $DB->get_in_or_equal($messageids);
            $DB->delete_records_select('local_coursemessage_recip', "messageid $insql", $inparams);
        }

        $DB->delete_records_select(
            'local_coursemessage_msgs',
            "courseid = :courseid AND userfrom $usersql",
            $params
        );
    }
}
