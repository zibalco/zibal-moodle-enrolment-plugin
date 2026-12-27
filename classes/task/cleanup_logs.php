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
 * Deletes old Zibal payment log rows.
 *
 * @package    enrol_zibal
 * @copyright  2020 Zibal<zibal.ir>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_zibal\task;

defined('MOODLE_INTERNAL') || die();

/**
 * L6: keeps table enrol_zibal_log from growing forever.
 * Only the log is cleaned; payment records (table enrol_zibal) are never deleted here.
 */
class cleanup_logs extends \core\task\scheduled_task {

    /**
     * @return string
     */
    public function get_name() {
        return get_string('taskcleanuplogs', 'enrol_zibal');
    }

    /**
     * Deletes log rows older than the logretention setting (in days; 0 = keep forever).
     */
    public function execute() {
        global $DB;
        $days = (int) get_config('enrol_zibal', 'logretention');
        if ($days <= 0) {
            mtrace('enrol_zibal: log retention is "keep forever", nothing deleted.');
            return;
        }
        $before = time() - ($days * DAYSECS);
        $count = $DB->count_records_select('enrol_zibal_log', 'timecreated < ?', array($before));
        $DB->delete_records_select('enrol_zibal_log', 'timecreated < ?', array($before));
        mtrace("enrol_zibal: deleted {$count} payment log rows older than {$days} days.");
    }
}
