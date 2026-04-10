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
 * Hook callbacks for local_coursemessage.
 *
 * @package    local_coursemessage
 * @copyright  2026 Moodle Estudio
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_coursemessage;

/**
 * Hook callbacks for adding course messaging to navigation.
 */
class hook_callbacks {
    /**
     * Add course messaging tab to secondary navigation, positioned after Participants.
     */
    public static function secondary_extend(\core\hook\navigation\secondary_extend $hook): void {
        global $COURSE;

        if (!$COURSE || $COURSE->id <= 1) {
            return;
        }

        $context = \context_course::instance($COURSE->id, IGNORE_MISSING);
        if (!$context || !has_capability('local/coursemessage:send', $context)) {
            return;
        }

        $secondaryview = $hook->secondaryview;
        $url = new \moodle_url('/local/coursemessage/history.php', ['id' => $COURSE->id]);
        $node = \navigation_node::create(
            get_string('pluginname', 'local_coursemessage'),
            $url,
            \navigation_node::TYPE_CUSTOM,
            null,
            'coursemessage',
            new \pix_icon('t/email', '')
        );
        $node->set_force_into_more_menu(false);

        // Insert after Participants (before grades).
        // Try known keys in order to find a suitable insertion point.
        $beforekeys = ['grades', 'coursehome'];
        $inserted = false;
        foreach ($beforekeys as $key) {
            if ($secondaryview->get($key)) {
                $secondaryview->add_node($node, $key);
                $inserted = true;
                break;
            }
        }
        if (!$inserted) {
            // Fallback: add to the beginning by inserting before the first child.
            $keys = $secondaryview->children->get_key_list();
            if (!empty($keys)) {
                $secondaryview->add_node($node, $keys[0]);
            } else {
                $secondaryview->add_node($node);
            }
        }
    }
}
