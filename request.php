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
 * @package    enrol_zibal
 * @copyright  2020 Zibal<zibal.ir>
 * @author     Yahya Kangi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
require_once(dirname(__FILE__) . '/../../config.php');
require_once("lib.php");
global $CFG, $_SESSION, $USER, $DB;

$systemcontext = context_system::instance();
$PAGE->set_context($systemcontext);
$plugininstance = new enrol_zibal_plugin();

// SEC-006: only logged-in users, only from our own form.
require_login();
require_sesskey();

$courseid   = required_param('course_id', PARAM_INT);
$instanceid = required_param('instance_id', PARAM_INT);

// SEC-001: the price comes from the enrolment instance in the database, never from the browser.
$instance = $DB->get_record('enrol', array(
    'id' => $instanceid,
    'courseid' => $courseid,
    'enrol' => 'zibal',
    'status' => ENROL_INSTANCE_ENABLED,
), '*', MUST_EXIST);

$cost = (float) $instance->cost;
if ($cost <= 0) {
    $cost = (float) $plugininstance->get_config('cost');
}
$intPrice = (int) round($cost); // Rials.
if ($intPrice < 1000) {
    throw new moodle_exception('costerror', 'enrol_zibal');
}


$MerchantID = $plugininstance->get_config('merchant_id');
$testing = $plugininstance->get_config('checkproductionmode');
$use_zibal = $plugininstance->get_config('usezibal');
$ReturnPath = $CFG->wwwroot.'/enrol/zibal/verify.php';
$Paymenter = $USER->firstname. ' ' .$USER->lastname;
$Email = $USER->email;
$Mobile = $USER->phone1;

// SEC-003: test mode only when the admin explicitly unticked production mode (stored value '0').
// A missing setting means production; never fall back to the test merchant silently.
if ((string) $testing === '0') {
    $MerchantID = "zibal";
} else if (trim((string) $MerchantID) === '') {
    throw new moodle_exception('merchantmissing', 'enrol_zibal');
}

$coursefullname = (string) $DB->get_field('course', 'fullname', array('id' => $courseid));
$logbase = array('userid' => $USER->id, 'courseid' => $courseid, 'instanceid' => $instance->id, 'amount' => $intPrice);

// HARD-006: create the local payment attempt first, so its id can be sent to Zibal as orderId
// (shown in the Zibal panel and reports). The trackId is filled in once Zibal answers.
$attempt = new stdClass();
$attempt->userid         = $USER->id;
$attempt->courseid       = $courseid;
$attempt->instanceid     = $instance->id;
$attempt->amount         = (string) $intPrice;
$attempt->orderid        = '';
$attempt->refnumber      = '';
$attempt->item_name      = $coursefullname;
$attempt->payment_status = '-1'; // Pending (same meaning as Zibal status -1).
$attempt->timeupdated    = time();
$attemptid = $DB->insert_record('enrol_zibal', $attempt);
$orderid = 'MDL-' . $attemptid . '-C' . (int) $courseid . '-U' . (int) $USER->id;

$data_array = array (
    "merchant" => $MerchantID,
    "amount" => $intPrice,
    "callbackUrl" => $ReturnPath,
    // COMPAT-009: Zibal's field is "description" (lowercase); "Description" was silently ignored.
    // The course name comes from the database, not from the browser form.
    "description" => 'پرداخت شهریه ' . $coursefullname,
    "orderId" => $orderid,
    "mobile" => $Mobile,
);

$res = PostToZibal("request", $data_array);
$logbase['attemptid'] = $attemptid;

// SEC-005: timeout or unreadable answer -> no payment session for the user, the attempt is removed
// and the user can simply try again.
if (!is_object($res) || !isset($res->result)) {
    $DB->delete_records('enrol_zibal', array('id' => $attemptid, 'orderid' => ''));
    enrol_zibal_log_api('request_error', $logbase + array('message' => 'orderId ' . $orderid), null);
    throw new moodle_exception('gatewayunreachablerequest', 'enrol_zibal');
}

if ($res->result == 100) {
    // SEC-004: bind this trackId to this user, course, instance and amount in the database.
    // verify.php only accepts a trackId that has a pending row here for the logged-in user.
    $DB->set_field('enrol_zibal', 'orderid', (string) (int) $res->trackId, array('id' => $attemptid));
    enrol_zibal_log_api('request', $logbase + array('message' => 'orderId ' . $orderid), $res);

    Header('Location: https://gateway.zibal.ir/start/'.$res->trackId);
} else {
    $DB->delete_records('enrol_zibal', array('id' => $attemptid, 'orderid' => ''));
    enrol_zibal_log_api('request_error', $logbase + array('message' => 'orderId ' . $orderid), $res); // Exact Zibal result and message.
    echo'ERR: '.$res->result. ' '.resultCodes($res->result);
}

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
            return "";
    }
}