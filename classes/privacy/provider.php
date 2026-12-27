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
 * Privacy Subsystem implementation for enrol_zibal.
 *
 * Declares the personal data the plugin stores and sends to Zibal, and exports it on request.
 * The data is not deleted on a privacy request: the payment log is kept to find technical problems and
 * problems connecting to the Zibal gateway, and the payment records are the site's financial records.
 * Old log rows are removed by the cleanup_logs scheduled task after the configured retention period.
 *
 * @package    enrol_zibal
 * @category   privacy
 * @copyright  2020 Zibal<zibal.ir>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_zibal\privacy;

defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy Subsystem implementation for enrol_zibal.
 *
 * @copyright  2020 Zibal<zibal.ir>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
        \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider,
        \core_privacy\local\request\core_userlist_provider {

    /**
     * Describes the personal data stored by this plugin and sent to Zibal.
     *
     * @param collection $collection The initialised collection to add items to.
     * @return collection
     */
    public static function get_metadata(collection $collection) : collection {
        $collection->add_external_location_link('zibal.ir', [
            'amount'      => 'privacy:metadata:zibal_ir:amount',
            'orderid'     => 'privacy:metadata:zibal_ir:orderid',
            'description' => 'privacy:metadata:zibal_ir:description',
            'mobile'      => 'privacy:metadata:zibal_ir:mobile',
        ], 'privacy:metadata:zibal_ir');

        $collection->add_database_table('enrol_zibal', [
            'userid'         => 'privacy:metadata:enrol_zibal:userid',
            'receiver_id'    => 'privacy:metadata:enrol_zibal:receiver_id',
            'receiver_email' => 'privacy:metadata:enrol_zibal:receiver_email',
            'courseid'       => 'privacy:metadata:enrol_zibal:courseid',
            'instanceid'     => 'privacy:metadata:enrol_zibal:instanceid',
            'item_name'      => 'privacy:metadata:enrol_zibal:item_name',
            'amount'         => 'privacy:metadata:enrol_zibal:amount',
            'orderid'        => 'privacy:metadata:enrol_zibal:orderid',
            'refnumber'      => 'privacy:metadata:enrol_zibal:refnumber',
            'payment_status' => 'privacy:metadata:enrol_zibal:payment_status',
            'timeupdated'    => 'privacy:metadata:enrol_zibal:timeupdated',
        ], 'privacy:metadata:enrol_zibal');

        $collection->add_database_table('enrol_zibal_log', [
            'userid'      => 'privacy:metadata:enrol_zibal_log:userid',
            'courseid'    => 'privacy:metadata:enrol_zibal_log:courseid',
            'action'      => 'privacy:metadata:enrol_zibal_log:action',
            'trackid'     => 'privacy:metadata:enrol_zibal_log:trackid',
            'amount'      => 'privacy:metadata:enrol_zibal_log:amount',
            'status'      => 'privacy:metadata:enrol_zibal_log:status',
            'message'     => 'privacy:metadata:enrol_zibal_log:message',
            'cardnumber'  => 'privacy:metadata:enrol_zibal_log:cardnumber',
            'refnumber'   => 'privacy:metadata:enrol_zibal_log:refnumber',
            'paidat'      => 'privacy:metadata:enrol_zibal_log:paidat',
            'response'    => 'privacy:metadata:enrol_zibal_log:response',
            'timecreated' => 'privacy:metadata:enrol_zibal_log:timecreated',
        ], 'privacy:metadata:enrol_zibal_log');

        return $collection;
    }

    /**
     * Course contexts in which the user has payments or payment log rows; the user context holds
     * log rows that belong to no existing course.
     *
     * @param int $userid The user to search.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid) : contextlist {
        $contextlist = new contextlist();
        $params = ['contextcourse' => CONTEXT_COURSE, 'userid' => $userid];

        $contextlist->add_from_sql("SELECT ctx.id
                                      FROM {enrol_zibal} ez
                                      JOIN {context} ctx ON ctx.instanceid = ez.courseid AND ctx.contextlevel = :contextcourse
                                     WHERE ez.userid = :userid", $params);
        $contextlist->add_from_sql("SELECT ctx.id
                                      FROM {enrol_zibal_log} zl
                                      JOIN {context} ctx ON ctx.instanceid = zl.courseid AND ctx.contextlevel = :contextcourse
                                     WHERE zl.userid = :userid", $params);
        $contextlist->add_from_sql("SELECT ctx.id
                                      FROM {context} ctx
                                     WHERE ctx.instanceid = :userid AND ctx.contextlevel = :contextuser
                                       AND (EXISTS (" . self::orphan_sql('enrol_zibal_log') . " AND t.userid = :loguserid)
                                            OR EXISTS (" . self::orphan_sql('enrol_zibal') . " AND t.userid = :payuserid))",
            ['userid' => $userid, 'contextuser' => CONTEXT_USER, 'loguserid' => $userid, 'payuserid' => $userid]);

        return $contextlist;
    }

    /**
     * Users who have data in the given context.
     *
     * @param userlist $userlist The userlist to fill.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();

        if ($context->contextlevel == CONTEXT_COURSE) {
            $params = ['courseid' => $context->instanceid];
            $userlist->add_from_sql('userid', "SELECT userid FROM {enrol_zibal} WHERE courseid = :courseid AND userid > 0", $params);
            $userlist->add_from_sql('userid', "SELECT userid FROM {enrol_zibal_log} WHERE courseid = :courseid AND userid > 0",
                $params);
        } else if ($context->contextlevel == CONTEXT_USER) {
            foreach (['enrol_zibal_log', 'enrol_zibal'] as $table) {
                $userlist->add_from_sql('userid', self::orphan_sql($table, 't.userid') . " AND t.userid = :userid",
                    ['userid' => $context->instanceid]);
            }
        }
    }

    /**
     * Export the user's payments and payment log, per course.
     *
     * @param approved_contextlist $contextlist The approved contexts to export information for.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $userid = $contextlist->get_user()->id;
        $subcontext = [get_string('pluginname', 'enrol_zibal')];

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_COURSE) {
                $payments = $DB->get_records('enrol_zibal', ['userid' => $userid, 'courseid' => $context->instanceid], 'id');
                $logs = $DB->get_records('enrol_zibal_log', ['userid' => $userid, 'courseid' => $context->instanceid], 'id');
            } else if ($context->contextlevel == CONTEXT_USER && $context->instanceid == $userid) {
                $payments = $DB->get_records_sql(self::orphan_sql('enrol_zibal', 't.*') . " AND t.userid = :userid ORDER BY t.id",
                    ['userid' => $userid]);
                $logs = $DB->get_records_sql(self::orphan_sql('enrol_zibal_log', 't.*') . " AND t.userid = :userid ORDER BY t.id",
                    ['userid' => $userid]);
            } else {
                continue;
            }
            if (!$payments && !$logs) {
                continue;
            }

            $data = (object) ['payments' => [], 'log' => []];
            foreach ($payments as $p) {
                $data->payments[] = (object) [
                    'course'         => $p->item_name,
                    'amount'         => $p->amount,
                    'trackid'        => $p->orderid,
                    'refnumber'      => $p->refnumber,
                    'email'          => $p->receiver_email,
                    'payment_status' => $p->payment_status,
                    'timeupdated'    => transform::datetime($p->timeupdated),
                ];
            }
            foreach ($logs as $l) {
                $data->log[] = (object) [
                    'time'       => transform::datetime($l->timecreated),
                    'action'     => $l->action,
                    'trackid'    => $l->trackid,
                    'amount'     => $l->amount,
                    'result'     => $l->result,
                    'status'     => $l->status,
                    'message'    => $l->message,
                    'cardnumber' => $l->cardnumber,
                    'refnumber'  => $l->refnumber,
                    'paidat'     => $l->paidat,
                ];
            }
            writer::with_context($context)->export_data($subcontext, $data);
        }
    }

    /**
     * Payment records and the payment log are not deleted on a privacy request.
     *
     * They are kept on purpose: the log is needed to find technical problems and problems connecting to
     * the Zibal gateway, and the payment records are the site's financial records. Old log rows are still
     * removed by the cleanup_logs scheduled task, after the "Keep payment logs for" period.
     *
     * @param \context $context The context to delete data for.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        // Intentionally kept: see the method comment.
    }

    /**
     * Payment records and the payment log are not deleted on a privacy request (see above).
     *
     * @param approved_contextlist $contextlist The approved contexts and user.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        // Intentionally kept: see delete_data_for_all_users_in_context().
    }

    /**
     * Payment records and the payment log are not deleted on a privacy request (see above).
     *
     * @param approved_userlist $userlist The approved context and users.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        // Intentionally kept: see delete_data_for_all_users_in_context().
    }

    /**
     * SQL selecting rows of a table (alias t) whose course does not exist (courseid 0 or a deleted course).
     *
     * @param string $table enrol_zibal or enrol_zibal_log.
     * @param string $fields Fields to select.
     * @return string SQL ending in a WHERE clause, ready for more "AND" conditions.
     */
    protected static function orphan_sql(string $table, string $fields = '1') : string {
        return "SELECT $fields
                  FROM {{$table}} t
             LEFT JOIN {course} c ON c.id = t.courseid
                 WHERE c.id IS NULL";
    }
}
