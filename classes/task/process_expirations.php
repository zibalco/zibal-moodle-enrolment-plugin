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
 * Ends Zibal enrolments whose enrolment period is over.
 *
 * @package    enrol_zibal
 * @copyright  2020 Zibal<zibal.ir>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_zibal\task;

defined('MOODLE_INTERNAL') || die();

/**
 * COMPAT-004: replaces enrol_zibal_plugin::cron(), which Moodle 2.7+ no longer calls for enrol plugins.
 */
class process_expirations extends \core\task\scheduled_task {

    /**
     * @return string
     */
    public function get_name() {
        return get_string('taskprocessexpirations', 'enrol_zibal');
    }

    /**
     * Applies the "Enrolment expiry action" setting to expired Zibal enrolments.
     */
    public function execute() {
        global $CFG;
        require_once($CFG->dirroot . '/enrol/zibal/lib.php');
        if (!enrol_is_enabled('zibal')) {
            return;
        }
        $plugin = enrol_get_plugin('zibal');
        $plugin->sync(new \text_progress_trace());
    }
}
