# Course Messaging (local_coursemessage)

A Moodle local plugin that allows teachers and managers to send messages with attachments to course participants directly from the course navigation.

## Features

- Send messages to selected course participants with a rich text editor
- Attach files to messages (up to 5 files, 10 MB each)
- Filter recipients by role and search by name
- Select/deselect all visible recipients
- Full message history with pagination
- View message details including recipient delivery status
- Integrates into the course secondary navigation bar

## Requirements

- Moodle 4.2 or later (tested on Moodle 5.0)
- PHP 8.2 or later

## Installation

1. Copy the `coursemessage` folder into `local/` in your Moodle installation
2. Log in as admin and go to Site Administration > Notifications
3. Follow the prompts to complete the installation

Or install via CLI:

```bash
php admin/cli/upgrade.php
```

## Capabilities

| Capability | Description | Default roles |
|---|---|---|
| `local/coursemessage:send` | Send messages to course participants | Teacher, Editing Teacher, Manager |
| `local/coursemessage:viewhistory` | View course message history | Teacher, Editing Teacher, Manager |

## Usage

1. Navigate to any course
2. Click "Course messaging" in the secondary navigation bar
3. Click "Send message to course" to compose a new message
4. Select recipients (filter by role or search by name)
5. Write the subject and message body
6. Optionally attach files
7. Click "Send message"

## Privacy (GDPR)

This plugin stores personal data (sender, recipients, message content). It implements the Moodle Privacy API to support data export and deletion requests.

## Languages

- English (en)
- Spanish (es)

## License

This plugin is licensed under the GNU GPL v3 or later. See [LICENSE](http://www.gnu.org/copyleft/gpl.html) for details.
