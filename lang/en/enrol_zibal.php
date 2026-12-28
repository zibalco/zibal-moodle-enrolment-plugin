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
 * Strings for component 'enrol_zibal', language 'en'.
 * @package    enrol_zibal
 * @copyright  2020 Zibal<zibal.ir>
 * @author     Yahya Kangi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['assignrole'] = 'Assign role';
$string['merchant_id'] = 'Merchant account merchant_id';
$string['merchant_id_desc'] = 'Your gateway (merchant) code from the Zibal panel. For testing, untick the production mode setting below.';
$string['checkproductionmode'] = 'Production mode (real payments)';
$string['checkproductionmode_desc'] = 'Enabled by default. Untick only to use Zibal test mode (merchant "zibal"): in test mode no real money is taken and every payment succeeds, so anyone can enrol for free. Never leave test mode on in a live site.';
$string['paymentnotfound'] = 'This payment was not started by you on this site, or it has already been processed.';
$string['paymentalreadydone'] = 'This payment has already been confirmed and you are enrolled.';
$string['paymentbusy'] = 'This payment is being processed. Please wait a moment and reload the page.';
$string['gatewayunreachable'] = 'Could not reach the Zibal payment gateway. If money was taken from your account, do not pay again: reload this page in a few minutes.';
$string['gatewayunreachablerequest'] = 'Could not reach the Zibal payment gateway. No payment was made; please try again in a few minutes.';
$string['logs'] = 'Zibal payment logs';
$string['zibal:viewlogs'] = 'View Zibal payment logs';
$string['nologs'] = 'No payment log entries yet.';
$string['logtime'] = 'Time';
$string['logaction'] = 'Action';
$string['logtrackid'] = 'trackId';
$string['logamount'] = 'Amount (Rials)';
$string['logresult'] = 'Result';
$string['logstatus'] = 'Status';
$string['logmessage'] = 'Message';
$string['logfilter'] = 'Filter';
$string['logall'] = 'All';
$string['logtotal'] = '{$a} entries';
$string['logcard'] = 'Card (masked)';
$string['logref'] = 'Reference number';
$string['logpaidat'] = 'Paid at (Zibal)';
$string['logcreatedat'] = 'Created at (Zibal)';
$string['loghttp'] = 'HTTP';
$string['logresponse'] = 'Raw response';
$string['merchantmissing'] = 'Zibal merchant code is not configured. Please contact the site administrator.';
$string['cost'] = 'Enrol cost';
$string['costerror'] = 'The enrolment cost is not numeric';
$string['costorkey'] = 'Please choose one of the following methods of enrolment.';
$string['currency'] = 'Currency';
$string['defaultrole'] = 'Default role assignment';
$string['defaultrole_desc'] = 'Select role which should be assigned to users during zibal enrolments';
$string['enrolenddate'] = 'End date';
$string['enrolenddate_help'] = 'If enabled, users can be enrolled until this date only.';
$string['enrolenddaterror'] = 'Enrolment end date cannot be earlier than start date';
$string['enrolperiod'] = 'Enrolment duration';
$string['enrolperiod_desc'] = 'Default length of time that the enrolment is valid. If set to zero, the enrolment duration will be unlimited by default.';
$string['enrolperiod_help'] = 'Length of time that the enrolment is valid, starting with the moment the user is enrolled. If disabled, the enrolment duration will be unlimited.';
$string['enrolstartdate'] = 'Start date';
$string['enrolstartdate_help'] = 'If enabled, users can be enrolled from this date onward only.';
$string['expiredaction'] = 'Enrolment expiration action';
$string['expiredaction_help'] = 'Select action to carry out when user enrolment expires. Please note that some user data and settings are purged from course during course unenrolment.';
$string['mailadmins'] = 'Notify admin';
$string['mailstudents'] = 'Notify students';
$string['mailteachers'] = 'Notify teachers';
$string['messageprovider:zibal_enrolment'] = 'zibal enrolment messages';
$string['nocost'] = 'There is no cost associated with enrolling in this course!';
$string['zibal:config'] = 'Configure zibal enrol instances';
$string['zibal:manage'] = 'Manage enrolled users';
$string['zibal:unenrol'] = 'Unenrol users from course';
$string['zibal:unenrolself'] = 'Unenrol self from the course';
$string['zibalaccepted'] = 'zibal payments accepted';
$string['pluginname'] = 'zibal';
$string['pluginname_desc'] = 'The zibal module allows you to set up paid courses.  If the cost for any course is zero, then students are not asked to pay for entry.  There is a site-wide cost that you set here as a default for the whole site and then a course setting that you can set for each course individually. The course cost overrides the site cost.';
$string['sendpaymentbutton'] = 'Send payment via zibal';
$string['status'] = 'Allow zibal enrolments';
$string['status_desc'] = 'Allow users to use zibal to enrol into a course by default.';
$string['unenrolselfconfirm'] = 'Do you really want to unenrol yourself from course "{$a}"?';
$string['usezibal'] = 'Use zibal';
$string['lognotsent'] = 'Not sent by Zibal';
$string['paymentfailed'] = 'Payment was not completed: {$a}. You can pay again from the course page.';
$string['paymentverifyerror'] = 'Payment could not be confirmed by Zibal ({$a}). If money was taken from your account, contact the site administrator with your tracking number.';
$string['taskprocessexpirations'] = 'Process expired Zibal enrolments';
$string['taskcleanuplogs'] = 'Delete old Zibal payment logs';
$string['logretention'] = 'Keep payment logs for';
$string['logretention_desc'] = 'Payment log rows older than this are deleted automatically by a scheduled task. Payment records themselves are not deleted.';
$string['logretentionforever'] = 'Forever (never delete)';
$string['paymentenrolpending'] = 'Your payment was received (tracking number {$a}), but you could not be enrolled because of a course setting. The site administrator has been informed. After it is fixed, open this page again to complete your enrolment; you will not be charged again.';
$string['privacy:metadata:enrol_zibal'] = 'Zibal payment records. They are the site\'s financial records and are not deleted on a privacy request.';
$string['privacy:metadata:enrol_zibal:amount'] = 'The amount paid, in Rials.';
$string['privacy:metadata:enrol_zibal:courseid'] = 'The course the payment was for.';
$string['privacy:metadata:enrol_zibal:instanceid'] = 'The enrolment instance the payment was for.';
$string['privacy:metadata:enrol_zibal:item_name'] = 'The name of the course.';
$string['privacy:metadata:enrol_zibal:orderid'] = 'The Zibal tracking number (trackId) of the payment.';
$string['privacy:metadata:enrol_zibal:payment_status'] = 'The status of the payment.';
$string['privacy:metadata:enrol_zibal:receiver_email'] = 'The e-mail address of the user who paid.';
$string['privacy:metadata:enrol_zibal:receiver_id'] = 'The ID of the user who paid.';
$string['privacy:metadata:enrol_zibal:refnumber'] = 'The Zibal reference of the payment.';
$string['privacy:metadata:enrol_zibal:timeupdated'] = 'The time the payment record was last updated.';
$string['privacy:metadata:enrol_zibal:userid'] = 'The ID of the user who paid.';
$string['privacy:metadata:enrol_zibal_log'] = 'The Zibal payment log: one row for each step of a payment. It is kept to find technical problems and problems connecting to the Zibal gateway, so it is not deleted on a privacy request; old rows are deleted automatically after the "Keep payment logs for" period.';
$string['privacy:metadata:enrol_zibal_log:action'] = 'The payment step that was logged.';
$string['privacy:metadata:enrol_zibal_log:amount'] = 'The amount of the payment, in Rials.';
$string['privacy:metadata:enrol_zibal_log:cardnumber'] = 'The masked card number returned by Zibal.';
$string['privacy:metadata:enrol_zibal_log:courseid'] = 'The course the payment was for.';
$string['privacy:metadata:enrol_zibal_log:message'] = 'A short description of the step or of the error.';
$string['privacy:metadata:enrol_zibal_log:paidat'] = 'The payment time reported by Zibal.';
$string['privacy:metadata:enrol_zibal_log:refnumber'] = 'The bank reference number returned by Zibal.';
$string['privacy:metadata:enrol_zibal_log:response'] = 'The raw response from Zibal, stored only for errors.';
$string['privacy:metadata:enrol_zibal_log:status'] = 'The payment status returned by Zibal.';
$string['privacy:metadata:enrol_zibal_log:timecreated'] = 'The time the step was logged.';
$string['privacy:metadata:enrol_zibal_log:trackid'] = 'The Zibal tracking number (trackId).';
$string['privacy:metadata:enrol_zibal_log:userid'] = 'The ID of the user who paid.';
$string['privacy:metadata:zibal_ir'] = 'To take the payment, the plugin sends data to the Zibal payment gateway (zibal.ir).';
$string['privacy:metadata:zibal_ir:amount'] = 'The amount to pay, in Rials.';
$string['privacy:metadata:zibal_ir:description'] = 'A description of the payment that contains the course name.';
$string['privacy:metadata:zibal_ir:mobile'] = 'The user\'s phone number from their profile, if set.';
$string['privacy:metadata:zibal_ir:orderid'] = 'An order number that contains the IDs of the payment, the course and the user.';
