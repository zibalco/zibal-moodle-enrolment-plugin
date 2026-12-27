<?php
/*
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 * Landing page of Organization Manager View (Approvels)
 *
 * @package    enrol
 * @subpackage zibal
 * @copyright  2020 Zibal<zibal.ir>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(dirname(__FILE__) . '/../../config.php');
require_once("lib.php");
global $CFG, $_SESSION, $USER, $DB, $OUTPUT;
// require_once($CFG->libdir . '/eventslib.php');
require_once($CFG->libdir . '/enrollib.php');
require_once($CFG->libdir . '/filelib.php');
$systemcontext = context_system::instance();
$plugininstance = new enrol_zibal_plugin();
$PAGE->set_context($systemcontext);
$PAGE->set_pagelayout('admin');
$PAGE->set_url('/enrol/zibal/verify.php');
// SEC-004: the payment belongs to a logged-in user; a lost session goes through login and comes back here.
require_login();
echo $OUTPUT->header();
$MerchantID = $plugininstance->get_config('merchant_id');
$testing = $plugininstance->get_config('checkproductionmode');
$trackId = optional_param('trackId', 0, PARAM_INT);

$data = new stdClass();
$plugin = enrol_get_plugin('zibal');
$today = date('Y-m-d');
if (isset($_GET['status']) && isset($_GET['trackId'])) {
    // Payment log: every return from the gateway. success/status come from the browser URL:
    // they are not signed by Zibal, so they are logged for follow-up only and never trusted.
    $cbstatus  = optional_param('status', '', PARAM_INT);
    $cbsuccess = optional_param('success', '', PARAM_INT);
    $cbattempt = $DB->get_record('enrol_zibal', array('orderid' => (string) $trackId, 'userid' => $USER->id),
        'id, courseid, instanceid, amount, payment_status', IGNORE_MULTIPLE);
    enrol_zibal_log('callback', array(
        'trackid'    => $trackId,
        'status'     => $cbstatus,
        'courseid'   => $cbattempt ? $cbattempt->courseid : 0,
        'instanceid' => $cbattempt ? $cbattempt->instanceid : 0,
        'attemptid'  => $cbattempt ? $cbattempt->id : 0,
        'amount'     => $cbattempt ? $cbattempt->amount : null,
        'message'    => 'success=' . $cbsuccess . ' status=' . $cbstatus . ' (' . statusCodes($cbstatus) . ')'
            . ' - from browser, unsigned' . ($cbattempt ? '' : ' - no payment attempt of this user'),
    ));

    if ($_GET['status'] == '2') {
        // SEC-003: same rule as request.php.
        if ((string) $testing === '0') {
            $MerchantID = "zibal";
        } else if (trim((string) $MerchantID) === '') {
            echo $OUTPUT->notification(get_string('merchantmissing', 'enrol_zibal'));
            echo $OUTPUT->footer();
            die;
        }
    
        // SEC-004: only a trackId that request.php stored for THIS user, and only once.
        $lock = \core\lock\lock_config::get_lock_factory('enrol_zibal')->get_lock('verify_' . $trackId, 30);
        if (!$lock) {
            echo $OUTPUT->notification(get_string('paymentbusy', 'enrol_zibal'));
            echo $OUTPUT->footer();
            die;
        }
        core_shutdown_manager::register_function(function() use ($lock) {
            $lock->release();
        });
        $attempt = $DB->get_record('enrol_zibal', array('orderid' => (string) $trackId, 'userid' => $USER->id),
            '*', IGNORE_MULTIPLE);
        if (!$attempt) {
            echo $OUTPUT->notification(get_string('paymentnotfound', 'enrol_zibal'));
            echo $OUTPUT->footer();
            die;
        }
        if ((string) $attempt->payment_status !== '-1') {
            if ((string) $attempt->payment_status === '1') {
                echo $OUTPUT->notification(get_string('paymentalreadydone', 'enrol_zibal'), 'notifysuccess');
                echo '<div class="single_button" style="text-align:center;"><a href="' . $CFG->wwwroot
                    . '/course/view.php?id=' . (int) $attempt->courseid . '"><button>ورود به درس خریداری شده</button></a></div>';
            } else if (enrol_zibal_is_failed_status($attempt->payment_status)) {
                echo $OUTPUT->notification(get_string('paymentfailed', 'enrol_zibal',
                    statusCodes($attempt->payment_status)));
            } else {
                echo $OUTPUT->notification(get_string('paymentnotfound', 'enrol_zibal'));
            }
            echo $OUTPUT->footer();
            die;
        }
        $Price = (int) $attempt->amount;
        $logbase = array('userid' => $attempt->userid, 'courseid' => $attempt->courseid,
            'instanceid' => $attempt->instanceid, 'attemptid' => $attempt->id, 'trackid' => $trackId,
            'amount' => $attempt->amount);

        $data_array = array(
            'merchant' => $MerchantID,
            'trackId'  => $trackId,
        );
    
        $res = postToZibal("verify", $data_array);

        // SEC-005: timeout or unreadable answer is NOT a failed payment: the money may have been taken.
        // Keep the attempt pending (-1) so the user can reload this page and try again.
        if (!is_object($res) || !isset($res->result)) {
            enrol_zibal_log_api('verify_error', $logbase, null);
            echo $OUTPUT->notification(get_string('gatewayunreachable', 'enrol_zibal'));
            echo $OUTPUT->footer();
            die;
        }

        // SEC-005: 201 = Zibal already verified this trackId (e.g. our first verify was cut off before enrolling).
        // Our attempt is still pending, so ask Zibal with inquiry; continue only if it says paid and verified.
        if ((int) $res->result === 201) {
            enrol_zibal_log_api('verify_error', $logbase, $res); // Exact Zibal answer ("previously verified").
            $inquiry = postToZibal("inquiry", $data_array);
            enrol_zibal_log_api(is_object($inquiry) && isset($inquiry->result) ? 'inquiry' : 'inquiry_error',
                $logbase, (is_object($inquiry) && isset($inquiry->result)) ? $inquiry : null);
            if (!is_object($inquiry) || !isset($inquiry->result)) {
                echo $OUTPUT->notification(get_string('gatewayunreachable', 'enrol_zibal'));
                echo $OUTPUT->footer();
                die;
            }
            if ((int) $inquiry->result === 100 && isset($inquiry->status) && (int) $inquiry->status === 1) {
                $res = $inquiry; // Carries amount and status; the amount checks below still apply.
            }
        }

        if ($res->result == 100 && $Price==$res->amount) { 
            $Refnumber = $trackId;
            $Resnumber = $trackId;
            $Status = $res->status;
            $Result = $res->result;
            $PayPrice = $Price;

            // SEC-004: user, course and instance come from the stored attempt, not from the session.
            $data->id = $attempt->id;
            $coursename = $DB->get_field('course', 'fullname', ['id' => $attempt->courseid]);
            $data->userid = $attempt->userid;
            $data->courseid = $attempt->courseid;
            $data->instanceid = $attempt->instanceid;
            $coursecost = $DB->get_record('enrol', ['enrol' => 'zibal', 'courseid' => $data->courseid]);
            $time = strtotime($today);
            $paidprice = $coursecost->cost;
            $data->amount = $paidprice;
            $data->refnumber = $Refnumber;
            $data->orderid = $Resnumber;
            $data->payment_status = $Status;
            $data->timeupdated = time();
            $data->item_name = $coursename;
            $data->receiver_email = $USER->email;
            $data->receiver_id = $attempt->userid;

            if (!$user = $DB->get_record("user", ["id" => $data->userid])) {
                enrol_zibal_log_api('enrol_failed', $logbase + array('message' => 'Paid but not enrolled: not a valid user id'), $res);
                message_zibal_error_to_admin("Not a valid user id", $data);
                die;
            }
            if (!$course = $DB->get_record("course", ["id" => $data->courseid])) {
                enrol_zibal_log_api('enrol_failed', $logbase + array('message' => 'Paid but not enrolled: not a valid course id'), $res);
                message_zibal_error_to_admin("Not a valid course id", $data);
                die;
            }
            if (!$context = context_course::instance($course->id, IGNORE_MISSING)) {
                enrol_zibal_log_api('enrol_failed', $logbase + array('message' => 'Paid but not enrolled: not a valid context id'), $res);
                message_zibal_error_to_admin("Not a valid context id", $data);
                die;
            }
            if (!$plugin_instance = $DB->get_record("enrol", ["id" => $data->instanceid,
                    "courseid" => $data->courseid, "enrol" => "zibal", "status" => 0])) {
                enrol_zibal_log_api('enrol_failed', $logbase + array('message' => 'Paid but not enrolled: not a valid instance id'), $res);
                message_zibal_error_to_admin("Not a valid instance id", $data);
                die;
            }

            $coursecontext = context_course::instance($course->id, IGNORE_MISSING);

            if ( (float) $plugin_instance->cost <= 0 ) {
                $cost = (float) $plugin->get_config('cost');
            } else {
                $cost = (float) $plugin_instance->cost;
            }

            $cost = format_float($cost, 2, false);

            // SEC-001: the amount Zibal verified must equal the course price stored in the database.
            $expected = (int) round((float) ($plugin_instance->cost > 0
                ? $plugin_instance->cost : $plugin->get_config('cost')));
            if ((int) $res->amount !== $expected || (int) $res->status !== 1) {
                if ((int) $res->amount !== $expected) {
                    enrol_zibal_log_api('amount_mismatch', $logbase + array('message' =>
                        "Paid {$res->amount} Rials, course price is {$expected}: not enrolled"), $res);
                } else {
                    enrol_zibal_log_api('verify_error', $logbase + array('message' =>
                        "Zibal status is {$res->status}, not 1 (paid and verified): not enrolled"), $res);
                }
                message_zibal_error_to_admin("Amount mismatch: paid {$res->amount}, expected {$expected}", $data);
                die;
            }

            // X1: the enrolment role of this course must exist. Otherwise enrol_user() would enrol the user
            // without a working role (no access to the course) and the attempt would look completed.
            // Keep the attempt pending, so once the admin fixes the role, reopening this page enrols the user
            // (Zibal answers 201 and the inquiry path finishes the enrolment).
            if (empty($plugin_instance->roleid) || !$DB->record_exists('role', array('id' => $plugin_instance->roleid))) {
                enrol_zibal_log_api('enrol_failed', $logbase + array('message' => 'Paid but not enrolled: enrolment role (roleid '
                    . (int) $plugin_instance->roleid . ') does not exist'), $res);
                message_zibal_error_to_admin('Paid but not enrolled: the enrolment role of this course does not exist', $data);
                echo $OUTPUT->notification(get_string('paymentenrolpending', 'enrol_zibal', $trackId));
                echo $OUTPUT->footer();
                die;
            }

            $data->item_name = $course->fullname;

            if ($plugin_instance->enrolperiod) {
                $timestart = time();
                $timeend   = $timestart + $plugin_instance->enrolperiod;
            } else {
                $timestart = 0;
                $timeend   = 0;
            }

            try {
                $DB->update_record("enrol_zibal", $data); // SEC-004: pending attempt becomes paid (status 1).
                $plugin->enrol_user($plugin_instance, $user->id, $plugin_instance->roleid, $timestart, $timeend);
            } catch (Exception $e) {
                // Paid but not enrolled: log it and put the attempt back to pending, so reloading this page
                // retries (Zibal then answers 201 and the inquiry path completes the enrolment).
                // L1: only the exception type and error code go into the log. getMessage() can carry
                // SQL, parameters and user data (in debug mode); the full error still reaches the
                // server's error log because the exception is rethrown below.
                $errcode = ($e instanceof moodle_exception) ? $e->module . '/' . $e->errorcode : (string) $e->getCode();
                enrol_zibal_log_api('enrol_failed', $logbase + array('message' =>
                    'Paid but not enrolled: ' . get_class($e) . ' (' . $errcode . ')'), $res);
                $DB->set_field('enrol_zibal', 'payment_status', '-1', array('id' => $attempt->id));
                throw $e;
            }

            // Payment log, straight from the verify answer (no extra request): trackId, amount,
            // paidAt, masked card number and reference number.
            enrol_zibal_log_api('paid', $logbase, $res);

            if ($users = get_users_by_capability($context, 'moodle/course:update', 'u.*', 'u.id ASC',
                '', '', '', '', false, true)) {
                $users = sort_by_roleassignment_authority($users, $context);
                $teacher = array_shift($users);
            } else {
                $teacher = false;
            }

            $mailstudents = $plugin->get_config('mailstudents');
            $mailteachers = $plugin->get_config('mailteachers');
            $mailadmins   = $plugin->get_config('mailadmins');
            $shortname = format_string($course->shortname, true, array('context' => $context));


            if (!empty($mailstudents)) {
                $a = new stdClass();
                $a->coursename = format_string($course->fullname, true, array('context' => $coursecontext));
                $a->profileurl = "$CFG->wwwroot/user/view.php?id=$user->id";

                $eventdata = new \core\message\message();
                $eventdata->courseid          = $course->id;
                $eventdata->modulename        = 'moodle';
                $eventdata->component         = 'enrol_zibal';
                $eventdata->name              = 'zibal_enrolment';
                $eventdata->userfrom          = empty($teacher) ? core_user::get_noreply_user() : $teacher;
                $eventdata->userto            = $user;
                $eventdata->subject           = get_string("enrolmentnew", 'enrol', $shortname);
                $eventdata->fullmessage       = get_string('welcometocoursetext', '', $a);
                $eventdata->fullmessageformat = FORMAT_PLAIN;
                $eventdata->fullmessagehtml   = '';
                $eventdata->smallmessage      = '';
                message_send($eventdata);

            }

            if (!empty($mailteachers) && !empty($teacher)) {
                $a->course = format_string($course->fullname, true, array('context' => $coursecontext));
                $a->user = fullname($user);

                $eventdata = new \core\message\message();
                $eventdata->courseid          = $course->id;
                $eventdata->modulename        = 'moodle';
                $eventdata->component         = 'enrol_zibal';
                $eventdata->name              = 'zibal_enrolment';
                $eventdata->userfrom          = $user;
                $eventdata->userto            = $teacher;
                $eventdata->subject           = get_string("enrolmentnew", 'enrol', $shortname);
                $eventdata->fullmessage       = get_string('enrolmentnewuser', 'enrol', $a);
                $eventdata->fullmessageformat = FORMAT_PLAIN;
                $eventdata->fullmessagehtml   = '';
                $eventdata->smallmessage      = '';
                message_send($eventdata);
            }

            if (!empty($mailadmins)) {
                $a->course = format_string($course->fullname, true, array('context' => $coursecontext));
                $a->user = fullname($user);
                $admins = get_admins();
                foreach ($admins as $admin) {
                    $eventdata = new \core\message\message();
                    $eventdata->courseid          = $course->id;
                    $eventdata->modulename        = 'moodle';
                    $eventdata->component         = 'enrol_zibal';
                    $eventdata->name              = 'zibal_enrolment';
                    $eventdata->userfrom          = $user;
                    $eventdata->userto            = $admin;
                    $eventdata->subject           = get_string("enrolmentnew", 'enrol', $shortname);
                    $eventdata->fullmessage       = get_string('enrolmentnewuser', 'enrol', $a);
                    $eventdata->fullmessageformat = FORMAT_PLAIN;
                    $eventdata->fullmessagehtml   = '';
                    $eventdata->smallmessage      = '';
                    message_send($eventdata);
                }
            }
            $lock->release();
            echo '<h3 style="text-align:center; color: green;">با تشکر از شما، پرداخت شما با موفقیت انجام شد و به  درس انتخاب شده افزوده شدید.</h3>';
            echo '<div class="single_button" style="text-align:center;"><a href="' . $CFG->wwwroot . '/course/view.php?id=' . $course->id . '"><button>ورود به درس خریداری شده</button></a></div>';
        } else {
            if ((int) $res->result === 100) {
                // Zibal confirmed a payment, but not of the amount this attempt was created with.
                enrol_zibal_log_api('amount_mismatch', $logbase + array('message' =>
                    "Paid {$res->amount} Rials, payment attempt was {$Price}: not enrolled"), $res);
            } else if ((int) $res->result !== 201) {
                enrol_zibal_log_api('verify_error', $logbase, $res); // Exact Zibal result and message (e.g. 202, 203).
            }
            // SEC-005: 202 = "not paid or failed". Ask Zibal for the real status and mark the attempt as
            // failed only when that status is final; a payment still in progress stays pending.
            $failedstatus = null;
            if ((int) $res->result === 202) {
                $failedstatus = enrol_zibal_mark_failed($attempt, $data_array, $logbase);
            }
            // COMPAT-006: the old message printed an undefined $Status; show the real reason instead.
            if ($failedstatus !== null) {
                echo $OUTPUT->notification(get_string('paymentfailed', 'enrol_zibal', statusCodes($failedstatus)));
            } else {
                echo $OUTPUT->notification(get_string('paymentverifyerror', 'enrol_zibal',
                    (int) $res->result . ' - ' . resultCodes($res->result)));
            }
        }
    } else {
        // SEC-005: the browser says the payment did not go through (e.g. status 3, cancelled). That is
        // unsigned, so ask Zibal (inquiry) and mark this user's pending attempt as failed only if Zibal
        // confirms a final failure status.
        if ($cbattempt && (string) $cbattempt->payment_status === '-1') {
            if ((string) $testing === '0') {
                $MerchantID = "zibal";
            }
            if (trim((string) $MerchantID) !== '') {
                $lock = \core\lock\lock_config::get_lock_factory('enrol_zibal')->get_lock('verify_' . $trackId, 30);
                if ($lock) {
                    core_shutdown_manager::register_function(function() use ($lock) {
                        $lock->release();
                    });
                    $fresh = $DB->get_record('enrol_zibal', array('id' => $cbattempt->id));
                    if ($fresh && (string) $fresh->payment_status === '-1') {
                        enrol_zibal_mark_failed($fresh, array('merchant' => $MerchantID, 'trackId' => $trackId),
                            array('userid' => $fresh->userid, 'courseid' => $fresh->courseid,
                                'instanceid' => $fresh->instanceid, 'attemptid' => $fresh->id,
                                'trackid' => $trackId, 'amount' => $fresh->amount));
                    }
                    $lock->release();
                }
            }
        }
        echo $OUTPUT->notification(get_string('paymentfailed', 'enrol_zibal', statusCodes($cbstatus)));
    }
}

/**
 * SEC-005: is this a final "not paid" Zibal status (cancelled, card/balance/password errors, reversed...)?
 * -1 (pending), -2 (internal error), 1 and 2 (paid) are not final failures.
 *
 * @param string|int $status
 * @return bool
 */
function enrol_zibal_is_failed_status($status) {
    return in_array((string) $status, array('3', '4', '5', '6', '7', '8', '9', '10', '11', '12',
        '15', '16', '18', '21'), true);
}

/**
 * SEC-005: asks Zibal (inquiry, server to server) for the status of a pending attempt and stores a
 * final failure on it, so it no longer shows as pending. Nothing changes when Zibal cannot be
 * reached or the payment may still go through.
 *
 * @param stdClass $attempt enrol_zibal row (pending)
 * @param array $data_array merchant and trackId
 * @param array $logbase log fields
 * @return int|null the failure status stored, or null
 */
function enrol_zibal_mark_failed($attempt, array $data_array, array $logbase) {
    global $DB;
    $inquiry = postToZibal("inquiry", $data_array);
    if (!is_object($inquiry) || !isset($inquiry->result)) {
        enrol_zibal_log_api('inquiry_error', $logbase, null);
        return null;
    }
    enrol_zibal_log_api((int) $inquiry->result === 100 ? 'inquiry' : 'inquiry_error', $logbase, $inquiry);
    if ((int) $inquiry->result !== 100 || !isset($inquiry->status) || !enrol_zibal_is_failed_status($inquiry->status)) {
        return null;
    }
    $DB->set_field('enrol_zibal', 'payment_status', (string) (int) $inquiry->status,
        array('id' => $attempt->id, 'payment_status' => '-1'));
    $DB->set_field('enrol_zibal', 'timeupdated', time(), array('id' => $attempt->id));
    enrol_zibal_log('payment_failed', $logbase + array('status' => (int) $inquiry->status,
        'message' => 'Zibal status ' . (int) $inquiry->status . ' (' . statusCodes($inquiry->status)
            . '): attempt marked as failed'));
    return (int) $inquiry->status;
}


//----------------------------------------------------- HELPER FUNCTIONS --------------------------------------------------------------------------

/**
 * connects to zibal's rest api
 * @param $path
 * @param $parameters
 * @return stdClass
 */
function postToZibal($path, $parameters)
{
    $url = 'https://gateway.zibal.ir/v1/'.$path;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS,json_encode($parameters));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // SEC-005: never wait forever for Zibal; 30 seconds in total (10 of them for connecting).
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response  = curl_exec($ch);
    // Payment log: keep exactly what curl received (body, HTTP code, curl error).
    $GLOBALS['enrol_zibal_last_http'] = array(
        'body'      => ($response === false) ? null : (string) $response,
        'httpcode'  => (int) curl_getinfo($ch, CURLINFO_HTTP_CODE),
        'curlerror' => (string) curl_error($ch),
    );
    // curl_close() has done nothing since PHP 8.0 and is deprecated in PHP 8.5: just drop the handle.
    unset($ch);
    return json_decode($response);
}

/**
 * returns a string message based on result parameter from curl response
 * @param $code
 * @return String
 */
function resultCodes($code)
{
    switch ($code) 
    {
        case 100:
            return "با موفقیت تایید شد";
        
        case 102:
            return "merchant یافت نشد";

        case 103:
            return "merchant غیرفعال";

        case 104:
            return "merchant نامعتبر";

        case 201:
            return "قبلا تایید شده";
        
        case 105:
            return "amount بایستی بزرگتر از 1,000 ریال باشد";

        case 106:
            return "callbackUrl نامعتبر می‌باشد. (شروع با http و یا https)";

        case 113:
            return "amount مبلغ تراکنش از سقف میزان تراکنش بیشتر است.";

        case 201:
            return "قبلا تایید شده";
        
        case 202:
            return "سفارش پرداخت نشده یا ناموفق بوده است";

        case 203:
            return "trackId نامعتبر می‌باشد";

        default:
            return "وضعیت مشخص شده معتبر نیست";
    }
}

/**
 * returns a string message based on status parameter from $_GET
 * @param $code
 * @return String
 */
function statusCodes($code)
{
    switch ($code) 
    {
        case -1:
            return "در انتظار پردخت";
        
        case -2:
            return "خطای داخلی";

        case 1:
            return "پرداخت شده - تاییدشده";

        case 2:
            return "پرداخت شده - تاییدنشده";

        case 3:
            return "لغوشده توسط کاربر";
        
        case 4:
            return "‌شماره کارت نامعتبر می‌باشد";

        case 5:
            return "‌موجودی حساب کافی نمی‌باشد";

        case 6:
            return "رمز واردشده اشتباه می‌باشد";

        case 7:
            return "‌تعداد درخواست‌ها بیش از حد مجاز می‌باشد";
        
        case 8:
            return "‌تعداد پرداخت اینترنتی روزانه بیش از حد مجاز می‌باشد";

        case 9:
            return "مبلغ پرداخت اینترنتی روزانه بیش از حد مجاز می‌باشد";

        case 10:
            return "‌صادرکننده‌ی کارت نامعتبر می‌باشد";
        
        case 11:
            return "خطای سوییچ";

        case 12:
            return "کارت قابل دسترسی نمی‌باشد";

        case 15:
            return "تراکنش استرداد شده";

        case 16:
            return "تراکنش در حال استرداد";

        case 18:
            return "تراکنش ریورس شده";

        case 21:
            return "پذیرنده نامعتبر است";

        default:
            return "وضعیت مشخص شده معتبر نیست";
    }
}


function message_zibal_error_to_admin($subject, $data)
{
    echo $subject;
    $admin = get_admin();
    $site = get_site();

    $message = "$site->fullname:  Transaction failed.\n\n$subject\n\n";

    foreach ($data as $key => $value) {
        $message .= "$key => $value\n";
    }

    $eventdata = new \core\message\message();
    $eventdata->modulename = 'moodle';
    $eventdata->component = 'enrol_zibal';
    $eventdata->name = 'zibal_enrolment';
    $eventdata->userfrom = $admin;
    $eventdata->userto = $admin;
    $eventdata->subject = "zibal ERROR: " . $subject;
    $eventdata->fullmessage = $message;
    $eventdata->fullmessageformat = FORMAT_PLAIN;
    $eventdata->fullmessagehtml = '';
    $eventdata->smallmessage = '';
    message_send($eventdata);
}

echo $OUTPUT->footer();
