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
 * zibal enrolment plugin.
 *
 * This plugin allows you to set up paid courses.
 * @package    enrol_zibal
 * @copyright  2020 Zibal<zibal.ir>
 * @author     Yahya Kangi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * zibal enrolment plugin implementation.
 * @author  Eugene Venter - based on code by Martin Dougiamas and others
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class enrol_zibal_plugin extends enrol_plugin {

    public function get_currencies() {
        // See https://www.zibal.com/cgi-bin/webscr?cmd=p/sell/mc/mc_intro-outside,
        // 3-character ISO-4217: https://cms.zibal.com/us/cgi-bin/?cmd=_render-content&content_ID=developer/e_howto_api_currency_codes
        $codes = array(
            'IRR', 'USD');
        $currencies = array();
        foreach ($codes as $c) {
            $currencies[$c] = new lang_string($c, 'core_currencies');
        }

        return $currencies;
    }

    /**
     * Returns optional enrolment information icons.
     *
     * This is used in course list for quick overview of enrolment options.
     *
     * We are not using single instance parameter because sometimes
     * we might want to prevent icon repetition when multiple instances
     * of one type exist. One instance may also produce several icons.
     *
     * @param array $instances all enrol instances of this type in one course
     * @return array of pix_icon
     */
    public function get_info_icons(array $instances) {
        $found = false;
        foreach ($instances as $instance) {
            if ($instance->enrolstartdate != 0 && $instance->enrolstartdate > time()) {
                continue;
            }
            if ($instance->enrolenddate != 0 && $instance->enrolenddate < time()) {
                continue;
            }
            $found = true;
            break;
        }
        if ($found) {
            return array(new pix_icon('icon', get_string('pluginname', 'enrol_zibal'), 'enrol_zibal'));
        }
        return array();
    }

    public function roles_protected() {
        // users with role assign cap may tweak the roles later
        return false;
    }

    public function allow_unenrol(stdClass $instance) {
        // users with unenrol cap may unenrol other users manually - requires enrol/zibal:unenrol
        return true;
    }

    public function allow_manage(stdClass $instance) {
        // users with manage cap may tweak period and status - requires enrol/zibal:manage
        return true;
    }

    public function show_enrolme_link(stdClass $instance) {
        return ($instance->status == ENROL_INSTANCE_ENABLED);
    }

    /**
     * Sets up navigation entries.
     *
     * @param object $instance
     * @return void
     */
    public function add_course_navigation($instancesnode, stdClass $instance) {
        if ($instance->enrol !== 'zibal') {
             throw new coding_exception('Invalid enrol instance type!');
        }

        $context = context_course::instance($instance->courseid);
        if (has_capability('enrol/zibal:config', $context)) {
            $managelink = new moodle_url('/enrol/zibal/edit.php', array('courseid'=>$instance->courseid, 'id'=>$instance->id));
            $instancesnode->add($this->get_instance_name($instance), $managelink, navigation_node::TYPE_SETTING);
        }
    }

    /**
     * Returns edit icons for the page with list of instances
     * @param stdClass $instance
     * @return array
     */
    public function get_action_icons(stdClass $instance) {
        global $OUTPUT;

        if ($instance->enrol !== 'zibal') {
            throw new coding_exception('invalid enrol instance!');
        }
        $context = context_course::instance($instance->courseid);

        $icons = array();

        if (has_capability('enrol/zibal:config', $context)) {
            $editlink = new moodle_url("/enrol/zibal/edit.php", array('courseid'=>$instance->courseid, 'id'=>$instance->id));
            $icons[] = $OUTPUT->action_icon($editlink, new pix_icon('t/edit', get_string('edit'), 'core',
                    array('class' => 'iconsmall')));
        }

        return $icons;
    }

    /**
     * Returns link to page which may be used to add new instance of enrolment plugin in course.
     * @param int $courseid
     * @return moodle_url page url
     */
    public function get_newinstance_link($courseid) {
        $context = context_course::instance($courseid, MUST_EXIST);

        if (!has_capability('moodle/course:enrolconfig', $context) or !has_capability('enrol/zibal:config', $context)) {
            return NULL;
        }

        // multiple instances supported - different cost for different roles
        return new moodle_url('/enrol/zibal/edit.php', array('courseid'=>$courseid));
    }

    /**
     * Creates course enrol form, checks if form submitted
     * and enrols user if necessary. It can also redirect.
     *
     * @param stdClass $instance
     * @return string html text, usually a form in a text box
     */
    function enrol_page_hook(stdClass $instance) {
        global $CFG, $USER, $OUTPUT, $PAGE, $DB;

        ob_start();

        if ($DB->record_exists('user_enrolments', array('userid'=>$USER->id, 'enrolid'=>$instance->id))) {
            return ob_get_clean();
        }

        if ($instance->enrolstartdate != 0 && $instance->enrolstartdate > time()) {
            return ob_get_clean();
        }

        if ($instance->enrolenddate != 0 && $instance->enrolenddate < time()) {
            return ob_get_clean();
        }

        $course = $DB->get_record('course', array('id'=>$instance->courseid));
        $context = context_course::instance($course->id);

        $shortname = format_string($course->shortname, true, array('context' => $context));
        $strloginto = get_string("loginto", "", $shortname);
        $strcourses = get_string("courses");

        // Pass $view=true to filter hidden caps if the user cannot see them
        if ($users = get_users_by_capability($context, 'moodle/course:update', 'u.*', 'u.id ASC',
                                             '', '', '', '', false, true)) {
            $users = sort_by_roleassignment_authority($users, $context);
            $teacher = array_shift($users);
        } else {
            $teacher = false;
        }

        if ( (float) $instance->cost <= 0 ) {
            $cost = (float) $this->get_config('cost');
        } else {
            $cost = (float) $instance->cost;
        }

        if (abs($cost) < 0.01) { // no cost, other enrolment methods (instances) should be used
            echo '<p>'.get_string('nocost', 'enrol_zibal').'</p>';
        } else {

            // Calculate localised and "." cost, make sure we send zibal the same value,
            // please note zibal expects amount with 2 decimal places and "." separator.
            $localisedcost = format_float($cost, 2, true);
            $cost = format_float($cost, 2, false);

            if (isguestuser()) { // force login only for guest user, not real users with guest role
                if (empty($CFG->loginhttps)) {
                    $wwwroot = $CFG->wwwroot;
                } else {
                    // This actually is not so secure ;-), 'cause we're
                    // in unencrypted connection...
                    $wwwroot = str_replace("http://", "https://", $CFG->wwwroot);
                }
                echo '<div class="mdl-align"><p>'.get_string('paymentrequired').'</p>';
                echo '<p><b>'.get_string('cost').": $instance->currency $localisedcost".'</b></p>';
                echo '<p><a href="'.$wwwroot.'/login/">'.get_string('loginsite').'</a></p>';
                echo '</div>';
            } else {
                //Sanitise some fields before building the zibal form
                $coursefullname  = format_string($course->fullname, true, array('context'=>$context));
                $courseshortname = $shortname;
                $userfullname    = fullname($USER);
                $userfirstname   = $USER->firstname;
                $userlastname    = $USER->lastname;
                $useraddress     = $USER->address;
                $usercity        = $USER->city;
                $instancename    = $this->get_instance_name($instance);
                include($CFG->dirroot.'/enrol/zibal/enrol.html');
            }

        }

        return $OUTPUT->box(ob_get_clean());
    }

    /** 
     * Restore instance and map settings.
     *
     * @param restore_enrolments_structure_step $step
     * @param stdClass $data
     * @param stdClass $course
     * @param int $oldid
     */
    public function restore_instance(restore_enrolments_structure_step $step, stdClass $data, $course, $oldid) {
        global $DB;
        if ($step->get_task()->get_target() == backup::TARGET_NEW_COURSE) {
            $merge = false;
        } else {
            $merge = array(
                'courseid'   => $data->courseid,
                'enrol'      => $this->get_name(),
                'roleid'     => $data->roleid,
                'cost'       => $data->cost,
                'currency'   => $data->currency,
            );
        }
        if ($merge and $instances = $DB->get_records('enrol', $merge, 'id')) {
            $instance = reset($instances);
            $instanceid = $instance->id;
        } else {
            $instanceid = $this->add_instance($course, (array)$data);
        }
        $step->set_mapping('enrol', $oldid, $instanceid);
    }

    /**
     * Restore user enrolment.
     *
     * @param restore_enrolments_structure_step $step
     * @param stdClass $data
     * @param stdClass $instance
     * @param int $oldinstancestatus
     * @param int $userid
     */
    public function restore_user_enrolment(restore_enrolments_structure_step $step, $data, $instance, $userid, $oldinstancestatus) {
        $this->enrol_user($instance, $userid, null, $data->timestart, $data->timeend, $data->status);
    }

    /**
     * Gets an array of the user enrolment actions
     *
     * @param course_enrolment_manager $manager
     * @param stdClass $ue A user enrolment object
     * @return array An array of user_enrolment_actions
     */
    public function get_user_enrolment_actions(course_enrolment_manager $manager, $ue) {
        $actions = array();
        $context = $manager->get_context();
        $instance = $ue->enrolmentinstance;
        $params = $manager->get_moodlepage()->url->params();
        $params['ue'] = $ue->id;
        if ($this->allow_unenrol($instance) && has_capability("enrol/zibal:unenrol", $context)) {
            $url = new moodle_url('/enrol/unenroluser.php', $params);
            $actions[] = new user_enrolment_action(new pix_icon('t/delete', ''), get_string('unenrol', 'enrol'), $url, array('class'=>'unenrollink', 'rel'=>$ue->id));
        }
        if ($this->allow_manage($instance) && has_capability("enrol/zibal:manage", $context)) {
            $url = new moodle_url('/enrol/editenrolment.php', $params);
            $actions[] = new user_enrolment_action(new pix_icon('t/edit', ''), get_string('edit'), $url, array('class'=>'editenrollink', 'rel'=>$ue->id));
        }
        return $actions;
    }

    // COMPAT-004: the old cron() was removed; expirations run in the scheduled task
    // \enrol_zibal\task\process_expirations (db/tasks.php).

    /**
     * Execute synchronisation.
     * @param progress_trace $trace
     * @return int exit code, 0 means ok
     */
    public function sync(progress_trace $trace) {
        $this->process_expirations($trace);
        return 0;
    }

    /**
     * Is it possible to delete enrol instance via standard UI?
     *
     * @param stdClass $instance
     * @return bool
     */
    public function can_delete_instance($instance) {
        $context = context_course::instance($instance->courseid);
        return has_capability('enrol/zibal:config', $context);
    }

    /**
     * Is it possible to hide/show enrol instance via standard UI?
     *
     * @param stdClass $instance
     * @return bool
     */
    public function can_hide_show_instance($instance) {
        $context = context_course::instance($instance->courseid);
        return has_capability('enrol/zibal:config', $context);
    }
}

/**
 * Writes one row to the Zibal payment log (table enrol_zibal_log).
 *
 * Only the whitelisted keys below are stored, so secrets such as the merchant code
 * can never end up in the log by accident. Never throws: a logging problem must not break a payment.
 *
 * @param string $action short name of the step, e.g. 'request', 'verify'
 * @param array $data optional keys: userid, courseid, instanceid, attemptid, trackid, amount, result, status, message,
 *                    cardnumber, refnumber, paidat, createdat, httpcode, response
 * @return int|false id of the new log row, or false on failure
 */
function enrol_zibal_log($action, array $data = array()) {
    global $DB, $USER;
    try {
        $row = new stdClass();
        $row->timecreated = time();
        $row->action      = core_text::substr(clean_param((string) $action, PARAM_ALPHANUMEXT), 0, 50);
        $row->userid      = isset($data['userid']) ? (int) $data['userid'] : (isset($USER->id) ? (int) $USER->id : 0);
        foreach (array('courseid', 'instanceid', 'attemptid') as $field) {
            $row->$field = isset($data[$field]) ? (int) $data[$field] : 0;
        }
        $row->trackid = isset($data['trackid']) ? core_text::substr(clean_param((string) $data['trackid'], PARAM_ALPHANUM), 0, 32) : null;
        $row->amount  = isset($data['amount']) ? (int) $data['amount'] : null;
        $row->result  = isset($data['result']) ? core_text::substr((string) $data['result'], 0, 20) : null;
        $row->status  = isset($data['status']) ? core_text::substr((string) $data['status'], 0, 20) : null;
        $row->message = isset($data['message']) ? core_text::substr((string) $data['message'], 0, 1000) : null;
        $row->cardnumber = isset($data['cardnumber']) ? core_text::substr((string) $data['cardnumber'], 0, 32) : null;
        $row->refnumber  = isset($data['refnumber']) ? core_text::substr((string) $data['refnumber'], 0, 64) : null;
        $row->paidat     = isset($data['paidat']) ? core_text::substr((string) $data['paidat'], 0, 40) : null;
        $row->createdat  = isset($data['createdat']) ? core_text::substr((string) $data['createdat'], 0, 40) : null;
        $row->httpcode   = isset($data['httpcode']) ? (int) $data['httpcode'] : null;
        $row->response   = isset($data['response']) ? core_text::substr((string) $data['response'], 0, 8000) : null;
        return $DB->insert_record('enrol_zibal_log', $row);
    } catch (Exception $e) {
        debugging('enrol_zibal: could not write payment log: ' . $e->getMessage(), DEBUG_DEVELOPER);
        return false;
    }
}

/**
 * Logs one call to the Zibal API together with what curl actually received.
 *
 * Uses the raw answer stored by postToZibal() in $GLOBALS['enrol_zibal_last_http'] (body, HTTP code, curl error)
 * and copies the Zibal fields (a 'message' given in $data is kept and Zibal's text is appended) from the decoded answer: result, message (exact text), status, trackId, amount,
 * cardNumber (masked by Zibal), refNumber, paidAt, createdAt. The merchant code is never part of a Zibal answer.
 *
 * @param string $action log action, e.g. 'request', 'verify_error', 'inquiry', 'paid'
 * @param array $data base data (userid, courseid, instanceid, attemptid, trackid, amount)
 * @param mixed $res decoded Zibal answer (object) or null when nothing usable was received
 * @return int|false
 */
function enrol_zibal_log_api($action, array $data, $res) {
    $http = isset($GLOBALS['enrol_zibal_last_http']) ? $GLOBALS['enrol_zibal_last_http'] : array();
    $ownmessage = isset($data['message']) ? (string) $data['message'] : '';
    $data['httpcode'] = isset($http['httpcode']) ? $http['httpcode'] : null;
    $data['response'] = isset($http['body']) ? $http['body'] : null;
    if (is_object($res)) {
        $map = array('result' => 'result', 'message' => 'message', 'status' => 'status', 'trackId' => 'trackid',
            'amount' => 'amount', 'cardNumber' => 'cardnumber', 'refNumber' => 'refnumber',
            'paidAt' => 'paidat', 'createdAt' => 'createdat');
        foreach ($map as $from => $to) {
            if (isset($res->$from) && !is_object($res->$from) && !is_array($res->$from)) {
                $data[$to] = $res->$from;
            }
        }
    } else {
        // Nothing usable from Zibal: keep the exact curl error (timeout, DNS, TLS...) as the message.
        $err = isset($http['curlerror']) ? trim($http['curlerror']) : '';
        $data['message'] = $err !== '' ? 'curl: ' . $err : 'Unreadable answer from Zibal';
    }
    // Our own explanation first, then Zibal's exact text.
    if ($ownmessage !== '') {
        $data['message'] = $ownmessage . (isset($data['message']) && $data['message'] !== '' ? ' | Zibal: ' . $data['message'] : '');
    }

    // The raw curl answer is kept only for errors (our error actions, or any Zibal result other than 100).
    $erroractions = array('request_error', 'verify_error', 'inquiry_error', 'amount_mismatch', 'enrol_failed');
    $iserror = in_array($action, $erroractions, true) || (is_object($res) && isset($res->result) && (int) $res->result !== 100);
    if (!$iserror) {
        unset($data['response']);
    }

    // Zibal sends "-" (or nothing) when it has no card number / reference number (e.g. test mode):
    // store NULL then, so the logs page can say "not sent by Zibal" instead of showing a fake value.
    foreach (array('cardnumber', 'refnumber', 'paidat', 'createdat') as $f) {
        if (isset($data[$f]) && in_array(trim((string) $data[$f]), array('', '-'), true)) {
            $data[$f] = null;
        }
    }

    // Successful payment: only trackId, amount, paidAt, masked card number and reference number
    // (plus who/which course, so the row can be found).
    if ($action === 'paid') {
        $data = array_intersect_key($data, array_flip(array('userid', 'courseid', 'instanceid', 'attemptid',
            'trackid', 'amount', 'paidat', 'cardnumber', 'refnumber')));
    }
    return enrol_zibal_log($action, $data);
}
