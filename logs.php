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
 * Zibal payment log viewer: Site administration > Reports > Zibal payment logs.
 *
 * @package    enrol_zibal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(dirname(__FILE__) . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

// Login + capability check of the admin page (enrol/zibal:viewlogs).
admin_externalpage_setup('enrolziballogs');
$context = context_system::instance();
require_capability('enrol/zibal:viewlogs', $context);

$trackid  = optional_param('trackid', '', PARAM_ALPHANUM);
$userid   = optional_param('userid', 0, PARAM_INT);
$courseid = optional_param('courseid', 0, PARAM_INT);
$action   = optional_param('logaction', '', PARAM_ALPHANUMEXT);
$page     = optional_param('page', 0, PARAM_INT);
$perpage  = 50;

$filters = array();
if ($trackid !== '') {
    $filters['trackid'] = $trackid;
}
if ($userid) {
    $filters['userid'] = $userid;
}
if ($courseid) {
    $filters['courseid'] = $courseid;
}
if ($action !== '') {
    $filters['logaction'] = $action;
}
$baseurl = new moodle_url('/enrol/zibal/logs.php', $filters);

// Build the query from the filters (all values bound as parameters).
$where = array();
$params = array();
if ($trackid !== '') {
    $where[] = 'trackid = :trackid';
    $params['trackid'] = $trackid;
}
if ($userid) {
    $where[] = 'userid = :userid';
    $params['userid'] = $userid;
}
if ($courseid) {
    $where[] = 'courseid = :courseid';
    $params['courseid'] = $courseid;
}
if ($action !== '') {
    $where[] = 'action = :action';
    $params['action'] = $action;
}
$wheresql = $where ? implode(' AND ', $where) : '1=1';

$total = $DB->count_records_select('enrol_zibal_log', $wheresql, $params);
$logs  = $DB->get_records_select('enrol_zibal_log', $wheresql, $params, 'timecreated DESC, id DESC', '*',
    $page * $perpage, $perpage);

// Names of the users and courses on this page.
$userids = array();
$courseids = array();
foreach ($logs as $log) {
    if ($log->userid) {
        $userids[$log->userid] = $log->userid;
    }
    if ($log->courseid) {
        $courseids[$log->courseid] = $log->courseid;
    }
}
$users   = $userids ? $DB->get_records_list('user', 'id', $userids) : array();
$courses = $courseids ? $DB->get_records_list('course', 'id', $courseids, '', 'id, fullname') : array();

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('logs', 'enrol_zibal'));

// Filter form (GET).
$actions = $DB->get_fieldset_sql('SELECT DISTINCT action FROM {enrol_zibal_log} ORDER BY action');
$actionoptions = array('' => get_string('logall', 'enrol_zibal'));
foreach ($actions as $a) {
    $actionoptions[$a] = $a;
}
echo html_writer::start_tag('form', array('method' => 'get', 'action' => $PAGE->url->out_omit_querystring(),
    'class' => 'form-inline', 'style' => 'margin-bottom:1em; gap:.5em; display:flex; flex-wrap:wrap; align-items:center'));
echo html_writer::label(get_string('logtrackid', 'enrol_zibal'), 'zibal-trackid');
echo html_writer::empty_tag('input', array('type' => 'text', 'name' => 'trackid', 'id' => 'zibal-trackid',
    'value' => $trackid, 'size' => 12, 'class' => 'form-control'));
echo html_writer::label(get_string('user') . ' (id)', 'zibal-userid');
echo html_writer::empty_tag('input', array('type' => 'number', 'name' => 'userid', 'id' => 'zibal-userid',
    'value' => $userid ? $userid : '', 'style' => 'width:6em', 'class' => 'form-control'));
echo html_writer::label(get_string('course') . ' (id)', 'zibal-courseid');
echo html_writer::empty_tag('input', array('type' => 'number', 'name' => 'courseid', 'id' => 'zibal-courseid',
    'value' => $courseid ? $courseid : '', 'style' => 'width:6em', 'class' => 'form-control'));
echo html_writer::label(get_string('logaction', 'enrol_zibal'), 'zibal-logaction');
echo html_writer::select($actionoptions, 'logaction', $action, false, array('id' => 'zibal-logaction'));
echo html_writer::empty_tag('input', array('type' => 'submit', 'value' => get_string('logfilter', 'enrol_zibal'),
    'class' => 'btn btn-primary'));
echo html_writer::end_tag('form');

if (!$logs) {
    echo $OUTPUT->notification(get_string('nologs', 'enrol_zibal'), 'info');
    echo $OUTPUT->footer();
    die;
}

echo html_writer::tag('p', get_string('logtotal', 'enrol_zibal', $total));

$table = new html_table();
$table->attributes['class'] = 'generaltable';
$table->head = array(
    get_string('logtime', 'enrol_zibal'),
    get_string('logaction', 'enrol_zibal'),
    get_string('user'),
    get_string('course'),
    get_string('logtrackid', 'enrol_zibal'),
    get_string('logamount', 'enrol_zibal'),
    get_string('logresult', 'enrol_zibal'),
    get_string('logstatus', 'enrol_zibal'),
    get_string('logmessage', 'enrol_zibal'),
    get_string('logcard', 'enrol_zibal'),
    get_string('logref', 'enrol_zibal'),
    get_string('logpaidat', 'enrol_zibal'),
    get_string('logcreatedat', 'enrol_zibal'),
    get_string('loghttp', 'enrol_zibal'),
);
/**
 * Shows a Zibal date (ISO, Tehran time, e.g. 2026-12-21T15:44:45.084000) as a readable date
 * in the viewer's own calendar and timezone; the exact value Zibal sent is kept in the tooltip.
 *
 * @param string $value
 * @return string HTML
 */
function enrol_zibal_logs_date($value) {
    try {
        $dt = new DateTime($value, new DateTimeZone('Asia/Tehran'));
        $text = userdate($dt->getTimestamp(), get_string('strftimedatetime', 'langconfig'));
    } catch (Exception $e) {
        $text = $value; // Not a date we can read: show it as Zibal sent it.
    }
    return html_writer::tag('span', s($text), array('title' => $value));
}

foreach ($logs as $log) {
    // On a successful payment an empty Zibal field means Zibal did not send it (e.g. test mode).
    $notsent = $log->action === 'paid' ? html_writer::tag('em', get_string('lognotsent', 'enrol_zibal')) : '-';
    if ($log->userid && isset($users[$log->userid])) {
        $usercell = html_writer::link(new moodle_url('/user/profile.php', array('id' => $log->userid)),
            fullname($users[$log->userid]));
    } else {
        $usercell = $log->userid ? s($log->userid) : '-';
    }
    if ($log->courseid && isset($courses[$log->courseid])) {
        $coursecell = html_writer::link(new moodle_url('/course/view.php', array('id' => $log->courseid)),
            format_string($courses[$log->courseid]->fullname, true, array('context' => $context)));
    } else {
        $coursecell = $log->courseid ? s($log->courseid) : '-';
    }
    $trackcell = ($log->trackid !== null && $log->trackid !== '')
        ? html_writer::link(new moodle_url('/enrol/zibal/logs.php', array('trackid' => $log->trackid)), s($log->trackid))
        : '-';
    $table->data[] = array(
        userdate($log->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
        s($log->action),
        $usercell,
        $coursecell,
        $trackcell,
        $log->amount !== null ? format_float($log->amount, 0) : '-',
        $log->result !== null ? s($log->result) : '-',
        $log->status !== null ? s($log->status) : '-',
        // Exact message, plus the raw curl answer in a collapsible box.
        // L4: messages are mostly English (Zibal/curl text), so show them left-to-right even on RTL pages.
        ($log->message !== null ? html_writer::div(s($log->message), '', array('dir' => 'ltr',
            'style' => 'text-align:left; unicode-bidi:plaintext')) : '')
            . (($log->response !== null && $log->response !== '')
                ? html_writer::tag('details', html_writer::tag('summary', get_string('logresponse', 'enrol_zibal'))
                    . html_writer::tag('pre', s($log->response), array('dir' => 'ltr',
                        'style' => 'white-space:pre-wrap; word-break:break-all; max-width:28em; text-align:left')))
                : ''),
        $log->cardnumber !== null ? html_writer::tag('span', s($log->cardnumber), array('dir' => 'ltr')) : $notsent,
        $log->refnumber !== null ? s($log->refnumber) : $notsent,
        $log->paidat !== null ? enrol_zibal_logs_date($log->paidat) : $notsent,
        $log->createdat !== null ? enrol_zibal_logs_date($log->createdat) : '-',
        $log->httpcode !== null ? s($log->httpcode) : '-',
    );
}
echo html_writer::table($table);
echo $OUTPUT->paging_bar($total, $page, $perpage, $baseurl);

echo $OUTPUT->footer();
