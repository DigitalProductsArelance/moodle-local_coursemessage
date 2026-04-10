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
 * Message form for local_coursemessage.
 *
 * @package    local_coursemessage
 * @copyright  2026 Moodle Estudio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_coursemessage\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Message form for sending messages to course participants.
 */
class message_form extends \moodleform {
    /**
     * Define the form elements.
     */
    protected function definition() {
        $mform = $this->_form;
        $courseid = $this->_customdata['courseid'];
        $users = $this->_customdata['users'];
        $roles = $this->_customdata['roles'];

        $mform->addElement('hidden', 'id', $courseid);
        $mform->setType('id', PARAM_INT);

        // Role filter (client-side only).
        $roleoptions = ['' => get_string('allroles', 'local_coursemessage')];
        foreach ($roles as $role) {
            $roleoptions[$role->shortname] = $role->localname;
        }
        $mform->addElement(
            'select',
            'rolefilter',
            get_string('filterrole', 'local_coursemessage'),
            $roleoptions,
            ['id' => 'id_rolefilter']
        );

        // Search box.
        $mform->addElement(
            'text',
            'usersearch',
            get_string('search', 'local_coursemessage'),
            ['id' => 'id_usersearch', 'placeholder' => get_string('search', 'local_coursemessage'),
            'autocomplete' => 'off']
        );
        $mform->setType('usersearch', PARAM_TEXT);

        // Select all / deselect all buttons.
        $mform->addElement('html', '<div class="mb-2">' .
            '<button type="button" id="btn-selectall" class="btn btn-sm btn-outline-primary mr-2" aria-label="' .
            get_string('selectall', 'local_coursemessage') . '">' .
            get_string('selectall', 'local_coursemessage') . '</button>' .
            '<button type="button" id="btn-deselectall" class="btn btn-sm btn-outline-secondary" aria-label="' .
            get_string('deselectall', 'local_coursemessage') . '">' .
            get_string('deselectall', 'local_coursemessage') . '</button>' .
            '<span id="selected-count" class="ml-3 text-muted" aria-live="polite"></span>' .
            '</div>');

        // Recipients list — rendered as raw HTML for full control over attributes.
        $html = '<div id="recipients-list" role="group" aria-label="' .
            get_string('recipients', 'local_coursemessage') .
            '" style="max-height:300px;overflow-y:auto;border:1px solid #dee2e6;border-radius:.25rem;padding:.5rem;">';
        foreach ($users as $user) {
            $rolestr = implode(', ', $user->roles);
            $roledataattr = s(implode(',', $user->roleshortnames));
            $fullnamelc = s(strtolower(fullname($user)));
            $uid = (int)$user->id;
            $label = s(fullname($user)) . ' <small class="text-muted">(' . s($rolestr) . ')</small>';
            $html .= '<div class="form-check recipient-item" data-roles="' . $roledataattr .
                '" data-fullname="' . $fullnamelc . '">' .
                '<input type="checkbox" class="form-check-input recipient-cb" ' .
                'name="recipients[' . $uid . ']" value="1" id="rcpt_' . $uid . '">' .
                '<label class="form-check-label" for="rcpt_' . $uid . '">' . $label . '</label>' .
                '</div>';
        }
        $html .= '</div>';
        $mform->addElement('html', $html);

        // Subject.
        $mform->addElement('text', 'subject', get_string('subject', 'local_coursemessage'), ['size' => '80']);
        $mform->setType('subject', PARAM_TEXT);
        $mform->addRule('subject', get_string('nosubject', 'local_coursemessage'), 'required');

        // Message body with editor (noclean=false for security).
        $mform->addElement('editor', 'messagebody', get_string('messagebody', 'local_coursemessage'), [
            'rows' => 10,
            'cols' => 80,
        ], [
            'maxfiles' => 0,
        ]);
        $mform->setType('messagebody', PARAM_CLEANHTML);
        $mform->addRule('messagebody', null, 'required');

        // Attachments.
        $mform->addElement('filemanager', 'attachments', get_string('attachments', 'local_coursemessage'), null, [
            'maxbytes' => 10485760,
            'maxfiles' => 5,
            'accepted_types' => '*',
        ]);

        $this->add_action_buttons(true, get_string('send', 'local_coursemessage'));
    }
}
