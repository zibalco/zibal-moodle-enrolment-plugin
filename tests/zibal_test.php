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
 * zibal enrolment plugin tests.
 *
 * @package    enrol_zibal
 * @copyright  2020 Zibal<zibal.ir>
 * @author     Yahya Kangi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_zibal;

/**
 * Tests of the Zibal enrolment plugin (expiry sync and scheduled tasks).
 *
 * Namespaced test class whose name matches the file name, as PHPUnit in Moodle 4.5-5.3 expects.
 *
 * @covers \enrol_zibal_plugin
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_zibal_plugin::class)]
final class zibal_test extends \advanced_testcase {

    protected function enable_plugin(): void {
        $enabled = enrol_get_plugins(true);
        $enabled['zibal'] = true;
        $enabled = array_keys($enabled);
        set_config('enrol_plugins_enabled', implode(',', $enabled));
    }

    protected function disable_plugin(): void {
        $enabled = enrol_get_plugins(true);
        unset($enabled['zibal']);
        $enabled = array_keys($enabled);
        set_config('enrol_plugins_enabled', implode(',', $enabled));
    }

    public function test_basics(): void {
        $this->assertFalse(enrol_is_enabled('zibal'));
        $plugin = enrol_get_plugin('zibal');
        $this->assertInstanceOf(\enrol_zibal_plugin::class, $plugin);
        $this->assertEquals(ENROL_EXT_REMOVED_SUSPENDNOROLES, get_config('enrol_zibal', 'expiredaction'));
    }

    public function test_sync_nothing(): void {
        $this->resetAfterTest();

        $this->enable_plugin();
        $zibalplugin = enrol_get_plugin('zibal');

        // Just make sure the sync does not throw any errors when nothing to do.
        $zibalplugin->sync(new \null_progress_trace());
    }

    public function test_expired(): void {
        global $DB;
        $this->resetAfterTest();

        /** @var enrol_zibal_plugin $zibalplugin  */
        $zibalplugin = enrol_get_plugin('zibal');
        /** @var enrol_manual_plugin $manualplugin  */
        $manualplugin = enrol_get_plugin('manual');
        $this->assertNotEmpty($manualplugin);

        $now = time();
        $trace = new \null_progress_trace();
        $this->enable_plugin();


        // Prepare some data.

        $studentrole = $DB->get_record('role', array('shortname'=>'student'));
        $this->assertNotEmpty($studentrole);
        $teacherrole = $DB->get_record('role', array('shortname'=>'teacher'));
        $this->assertNotEmpty($teacherrole);
        $managerrole = $DB->get_record('role', array('shortname'=>'manager'));
        $this->assertNotEmpty($managerrole);

        $user1 = $this->getDataGenerator()->create_user();
        $user2 = $this->getDataGenerator()->create_user();
        $user3 = $this->getDataGenerator()->create_user();
        $user4 = $this->getDataGenerator()->create_user();

        $course1 = $this->getDataGenerator()->create_course();
        $course2 = $this->getDataGenerator()->create_course();
        $context1 = \context_course::instance($course1->id);
        $context2 = \context_course::instance($course2->id);

        $data = array('roleid'=>$studentrole->id, 'courseid'=>$course1->id);
        $id = $zibalplugin->add_instance($course1, $data);
        $instance1  = $DB->get_record('enrol', array('id'=>$id));
        $data = array('roleid'=>$studentrole->id, 'courseid'=>$course2->id);
        $id = $zibalplugin->add_instance($course2, $data);
        $instance2 = $DB->get_record('enrol', array('id'=>$id));
        $data = array('roleid'=>$teacherrole->id, 'courseid'=>$course2->id);
        $id = $zibalplugin->add_instance($course2, $data);
        $instance3 = $DB->get_record('enrol', array('id'=>$id));

        $maninstance1 = $DB->get_record('enrol', array('courseid'=>$course2->id, 'enrol'=>'manual'), '*', MUST_EXIST);

        $manualplugin->enrol_user($maninstance1, $user3->id, $studentrole->id);

        $this->assertEquals(1, $DB->count_records('user_enrolments'));
        $this->assertEquals(1, $DB->count_records('role_assignments'));
        $this->assertEquals(1, $DB->count_records('role_assignments', array('roleid'=>$studentrole->id)));

        $zibalplugin->enrol_user($instance1, $user1->id, $studentrole->id);
        $zibalplugin->enrol_user($instance1, $user2->id, $studentrole->id);
        $zibalplugin->enrol_user($instance1, $user3->id, $studentrole->id, 0, $now-60);

        $zibalplugin->enrol_user($instance2, $user1->id, $studentrole->id, 0, 0);
        $zibalplugin->enrol_user($instance2, $user2->id, $studentrole->id, 0, $now-60*60);
        $zibalplugin->enrol_user($instance2, $user3->id, $studentrole->id, 0, $now+60*60);

        $zibalplugin->enrol_user($instance3, $user1->id, $teacherrole->id, $now-60*60*24*7, $now-60);
        $zibalplugin->enrol_user($instance3, $user4->id, $teacherrole->id);

        role_assign($managerrole->id, $user3->id, $context1->id);

        $this->assertEquals(9, $DB->count_records('user_enrolments'));
        $this->assertEquals(9, $DB->count_records('role_assignments'));
        $this->assertEquals(6, $DB->count_records('role_assignments', array('roleid'=>$studentrole->id)));
        $this->assertEquals(2, $DB->count_records('role_assignments', array('roleid'=>$teacherrole->id)));
        $this->assertEquals(1, $DB->count_records('role_assignments', array('roleid'=>$managerrole->id)));

        // Execute tests.

        $zibalplugin->set_config('expiredaction', ENROL_EXT_REMOVED_KEEP);
        $code = $zibalplugin->sync($trace);
        $this->assertSame(0, $code);
        $this->assertEquals(9, $DB->count_records('user_enrolments'));
        $this->assertEquals(9, $DB->count_records('role_assignments'));


        $zibalplugin->set_config('expiredaction', ENROL_EXT_REMOVED_SUSPENDNOROLES);
        $zibalplugin->sync($trace);
        $this->assertEquals(9, $DB->count_records('user_enrolments'));
        $this->assertEquals(6, $DB->count_records('role_assignments'));
        $this->assertEquals(4, $DB->count_records('role_assignments', array('roleid'=>$studentrole->id)));
        $this->assertEquals(1, $DB->count_records('role_assignments', array('roleid'=>$teacherrole->id)));
        $this->assertFalse($DB->record_exists('role_assignments', array('contextid'=>$context1->id, 'userid'=>$user3->id, 'roleid'=>$studentrole->id)));
        $this->assertFalse($DB->record_exists('role_assignments', array('contextid'=>$context2->id, 'userid'=>$user2->id, 'roleid'=>$studentrole->id)));
        $this->assertFalse($DB->record_exists('role_assignments', array('contextid'=>$context2->id, 'userid'=>$user1->id, 'roleid'=>$teacherrole->id)));
        $this->assertTrue($DB->record_exists('role_assignments', array('contextid'=>$context2->id, 'userid'=>$user1->id, 'roleid'=>$studentrole->id)));


        $zibalplugin->set_config('expiredaction', ENROL_EXT_REMOVED_UNENROL);
        role_assign($studentrole->id, $user3->id, $context1->id);
        role_assign($studentrole->id, $user2->id, $context2->id);
        role_assign($teacherrole->id, $user1->id, $context2->id);
        $this->assertEquals(9, $DB->count_records('user_enrolments'));
        $this->assertEquals(9, $DB->count_records('role_assignments'));
        $this->assertEquals(6, $DB->count_records('role_assignments', array('roleid'=>$studentrole->id)));
        $this->assertEquals(2, $DB->count_records('role_assignments', array('roleid'=>$teacherrole->id)));
        $zibalplugin->sync($trace);
        $this->assertEquals(6, $DB->count_records('user_enrolments'));
        $this->assertFalse($DB->record_exists('user_enrolments', array('enrolid'=>$instance1->id, 'userid'=>$user3->id)));
        $this->assertFalse($DB->record_exists('user_enrolments', array('enrolid'=>$instance2->id, 'userid'=>$user2->id)));
        $this->assertFalse($DB->record_exists('user_enrolments', array('enrolid'=>$instance3->id, 'userid'=>$user1->id)));
        $this->assertEquals(5, $DB->count_records('role_assignments'));
        $this->assertEquals(4, $DB->count_records('role_assignments', array('roleid'=>$studentrole->id)));
        $this->assertEquals(1, $DB->count_records('role_assignments', array('roleid'=>$teacherrole->id)));
    }

    /**
     * COMPAT-004: the expiry scheduled task runs the same sync as cron did.
     */
    public function test_process_expirations_task(): void {
        global $DB;
        $this->resetAfterTest();
        $this->enable_plugin();
        $plugin = enrol_get_plugin('zibal');
        $studentrole = $DB->get_record('role', array('shortname' => 'student'));
        $user = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $instance = $DB->get_record('enrol', array('id' => $plugin->add_instance($course,
            array('roleid' => $studentrole->id))));
        $plugin->enrol_user($instance, $user->id, $studentrole->id, 0, time() - 60);
        $plugin->set_config('expiredaction', ENROL_EXT_REMOVED_UNENROL);

        $task = new \enrol_zibal\task\process_expirations();
        $this->assertNotEmpty($task->get_name());
        ob_start();
        $task->execute();
        ob_end_clean();
        $this->assertFalse($DB->record_exists('user_enrolments', array('enrolid' => $instance->id, 'userid' => $user->id)));
    }

    /**
     * L6: the log cleanup task deletes only rows older than the retention setting, and nothing when it is 0.
     */
    public function test_cleanup_logs_task(): void {
        global $DB;
        $this->resetAfterTest();
        $old = (object) array('timecreated' => time() - 40 * DAYSECS, 'action' => 'request', 'userid' => 0,
            'courseid' => 0, 'instanceid' => 0, 'attemptid' => 0);
        $new = (object) array('timecreated' => time() - 5 * DAYSECS, 'action' => 'paid', 'userid' => 0,
            'courseid' => 0, 'instanceid' => 0, 'attemptid' => 0);
        $oldid = $DB->insert_record('enrol_zibal_log', $old);
        $newid = $DB->insert_record('enrol_zibal_log', $new);
        $task = new \enrol_zibal\task\cleanup_logs();

        set_config('logretention', 0, 'enrol_zibal');
        ob_start();
        $task->execute();
        ob_end_clean();
        $this->assertTrue($DB->record_exists('enrol_zibal_log', array('id' => $oldid)));

        set_config('logretention', 30, 'enrol_zibal');
        ob_start();
        $task->execute();
        ob_end_clean();
        $this->assertFalse($DB->record_exists('enrol_zibal_log', array('id' => $oldid)));
        $this->assertTrue($DB->record_exists('enrol_zibal_log', array('id' => $newid)));
    }
}
