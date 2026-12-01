<?php
// This file is part of mod_openbook for Moodle - http://moodle.org/
//
// It is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// It is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Unit tests for backup, restore, duplication and course copy of mod_openbook
 *
 * @package       mod_openbook
 * @author        University of Geneva, E-Learning Team
 * @copyright     2026 University of Geneva {@link http://www.unige.ch}
 * @license       http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_openbook;

use backup;
use backup_controller;
use context_module;
use restore_controller;
use restore_dbops;
use stdClass;
use stored_file;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/mod/openbook/lib.php');

/**
 * Tests that copies of an openbook activity get their own files.
 *
 * @package       mod_openbook
 * @author        University of Geneva, E-Learning Team
 * @copyright     2026 University of Geneva {@link http://www.unige.ch}
 * @license       http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class backup_restore_test extends \advanced_testcase {
    /** @var stdClass course containing the source activity */
    private $course;
    /** @var stdClass source activity */
    private $openbook;
    /** @var stdClass */
    private $teacher;
    /** @var stdClass */
    private $student;
    /** @var stored_file teacher file of the source activity */
    private $teacherfile;
    /** @var stored_file student file of the source activity */
    private $studentfile;

    /**
     * Creates a course with an openbook activity containing one teacher file and one student file.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();

        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->teacher = $generator->create_and_enrol($this->course, 'editingteacher');
        $this->student = $generator->create_and_enrol($this->course, 'student');
        $this->openbook = $generator->create_module('openbook', ['course' => $this->course->id]);

        // Same item ids as upload_teacher.php (openbook id) and upload.php (user id).
        $this->teacherfile = $this->create_file('commonteacherfiles', $this->openbook->id, 'teacher.pdf', $this->teacher->id, 1);
        $this->studentfile = $this->create_file('attachment', $this->student->id, 'student.pdf', $this->student->id, 0);
    }

    /**
     * Stores a file in the source activity, together with its openbook_file row.
     *
     * @param string $filearea
     * @param int $itemid
     * @param string $filename
     * @param int $userid
     * @param int $common 1 for a teacher file, 0 for a student upload
     * @return stored_file
     */
    private function create_file(string $filearea, int $itemid, string $filename, int $userid, int $common): stored_file {
        global $DB;

        $file = get_file_storage()->create_file_from_string([
            'contextid' => context_module::instance($this->openbook->cmid)->id,
            'component' => 'mod_openbook',
            'filearea' => $filearea,
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => $filename,
            'userid' => $userid,
        ], 'Content of ' . $filename);

        $DB->insert_record('openbook_file', [
            'openbook' => $this->openbook->id,
            'userid' => $userid,
            'timecreated' => time(),
            'fileid' => $file->get_id(),
            'filename' => $filename,
            'teacherapproval' => 1,
            'studentapproval' => 1,
            'commonteacherfile' => $common,
        ]);

        return $file;
    }

    /**
     * Backs the course up and restores it into a new course.
     *
     * @param bool $userdata whether user data is included
     * @return stdClass the openbook record of the copy
     */
    private function copy_course(bool $userdata): stdClass {
        global $DB, $USER;

        $bc = new backup_controller(
            backup::TYPE_1COURSE,
            $this->course->id,
            backup::FORMAT_MOODLE,
            backup::INTERACTIVE_NO,
            backup::MODE_GENERAL,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_value($userdata);
        $bc->execute_plan();
        $backupfile = $bc->get_results()['backup_destination'];
        $bc->destroy();

        $backupdir = 'openbook' . random_string(8);
        $backupfile->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), make_backup_temp_directory($backupdir));

        $newcourseid = restore_dbops::create_new_course('Copy', 'copy' . random_string(8), $this->course->category);
        $rc = new restore_controller(
            $backupdir,
            $newcourseid,
            backup::INTERACTIVE_NO,
            backup::MODE_GENERAL,
            $USER->id,
            backup::TARGET_NEW_COURSE
        );
        $rc->get_plan()->get_setting('users')->set_value($userdata);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        return $DB->get_record('openbook', ['course' => $newcourseid], '*', MUST_EXIST);
    }

    /**
     * Returns the files of one file area of an openbook activity.
     *
     * @param int $openbookid
     * @param string $filearea
     * @return stored_file[]
     */
    private function get_files(int $openbookid, string $filearea): array {
        $cm = get_coursemodule_from_instance('openbook', $openbookid, 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);

        return array_values(get_file_storage()->get_area_files($context->id, 'mod_openbook', $filearea, false, 'id', false));
    }

    /**
     * Asserts that every openbook_file row of an activity is linked to a file of that same activity.
     *
     * @param int $openbookid
     */
    private function assert_rows_link_own_files(int $openbookid): void {
        global $DB;

        $cm = get_coursemodule_from_instance('openbook', $openbookid, 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        $fs = get_file_storage();

        foreach ($DB->get_records('openbook_file', ['openbook' => $openbookid]) as $row) {
            $file = $fs->get_file_by_id($row->fileid);
            $this->assertNotFalse($file, "Row {$row->filename} references a missing file");
            $this->assertEquals($context->id, $file->get_contextid(), "Row {$row->filename} references a file of another activity");
            $this->assertEquals($row->filename, $file->get_filename());
            $this->assertEquals($row->commonteacherfile ? 'commonteacherfiles' : 'attachment', $file->get_filearea());
        }
    }

    /**
     * Asserts that an activity contains its own copy of the teacher file, and nothing but that.
     *
     * @param int $openbookid
     */
    private function assert_only_teacher_file(int $openbookid): void {
        global $DB;

        $teacherfiles = $this->get_files($openbookid, 'commonteacherfiles');
        $this->assertCount(1, $teacherfiles);
        $this->assertEquals('teacher.pdf', $teacherfiles[0]->get_filename());
        $this->assertEquals('Content of teacher.pdf', $teacherfiles[0]->get_content());
        // The item id of the teacher files is the id of the (new) openbook instance.
        $this->assertEquals($openbookid, $teacherfiles[0]->get_itemid());
        $this->assertNotEquals($this->teacherfile->get_id(), $teacherfiles[0]->get_id());

        $this->assertCount(0, $this->get_files($openbookid, 'attachment'));

        $rows = $DB->get_records('openbook_file', ['openbook' => $openbookid]);
        $this->assertCount(1, $rows);
        $this->assertEquals(1, reset($rows)->commonteacherfile);
        $this->assert_rows_link_own_files($openbookid);
    }

    /**
     * Duplicating the activity copies the teacher files, but no student uploads.
     *
     * @covers \backup_openbook_activity_structure_step
     * @covers \restore_openbook_activity_structure_step
     */
    public function test_duplicate_activity(): void {
        $cm = get_fast_modinfo($this->course)->get_cm($this->openbook->cmid);
        $newcm = duplicate_module($this->course, $cm);

        $this->assert_only_teacher_file($newcm->instance);
    }

    /**
     * Copying a course without user data copies the teacher files, but no student uploads.
     *
     * @covers \backup_openbook_activity_structure_step
     * @covers \restore_openbook_activity_structure_step
     */
    public function test_course_copy_without_userdata(): void {
        $copy = $this->copy_course(false);

        $this->assert_only_teacher_file($copy->id);
    }

    /**
     * Copying a course with user data copies the teacher files and the student uploads into the new activity.
     *
     * @covers \backup_openbook_activity_structure_step
     * @covers \restore_openbook_activity_structure_step
     */
    public function test_course_copy_with_userdata(): void {
        global $DB;

        $copy = $this->copy_course(true);

        $teacherfiles = $this->get_files($copy->id, 'commonteacherfiles');
        $this->assertCount(1, $teacherfiles);
        $this->assertEquals($copy->id, $teacherfiles[0]->get_itemid());

        $studentfiles = $this->get_files($copy->id, 'attachment');
        $this->assertCount(1, $studentfiles);
        $this->assertEquals('student.pdf', $studentfiles[0]->get_filename());
        $this->assertEquals($this->student->id, $studentfiles[0]->get_itemid());
        $this->assertNotEquals($this->studentfile->get_id(), $studentfiles[0]->get_id());

        $this->assertEquals(2, $DB->count_records('openbook_file', ['openbook' => $copy->id]));
        $this->assert_rows_link_own_files($copy->id);

        // The approvals of the student upload are kept, and it is not turned into a teacher file.
        $row = $DB->get_record('openbook_file', ['openbook' => $copy->id, 'userid' => $this->student->id], '*', MUST_EXIST);
        $this->assertEquals($studentfiles[0]->get_id(), $row->fileid);
        $this->assertEquals(0, $row->commonteacherfile);
        $this->assertEquals(1, $row->teacherapproval);
        $this->assertEquals(1, $row->studentapproval);

        // The source activity is untouched.
        $this->assertEquals(2, $DB->count_records('openbook_file', ['openbook' => $this->openbook->id]));
        $this->assert_rows_link_own_files($this->openbook->id);
    }

    /**
     * Resetting a copied course must not touch the files of the source course.
     *
     * @covers ::openbook_reset_userdata
     */
    public function test_reset_of_copy_keeps_source_files(): void {
        global $DB;

        $copy = $this->copy_course(true);

        openbook_reset_userdata((object)['courseid' => $copy->course, 'reset_openbook_userdata' => 1]);

        $this->assertEquals(0, $DB->count_records('openbook_file', ['openbook' => $copy->id]));
        $this->assertCount(0, $this->get_files($copy->id, 'attachment'));
        $this->assertCount(0, $this->get_files($copy->id, 'commonteacherfiles'));

        $this->assertCount(1, $this->get_files($this->openbook->id, 'attachment'));
        $this->assertCount(1, $this->get_files($this->openbook->id, 'commonteacherfiles'));
        $this->assertEquals(2, $DB->count_records('openbook_file', ['openbook' => $this->openbook->id]));
        $this->assert_rows_link_own_files($this->openbook->id);
    }

    /**
     * A row referencing a file of another activity (as created by older versions) must not get that file deleted on reset.
     *
     * @covers ::openbook_reset_userdata
     */
    public function test_reset_ignores_files_of_other_activities(): void {
        global $DB;

        $othercourse = $this->getDataGenerator()->create_course();
        $other = $this->getDataGenerator()->create_module('openbook', ['course' => $othercourse->id]);
        $DB->insert_record('openbook_file', [
            'openbook' => $other->id,
            'userid' => $this->teacher->id,
            'timecreated' => time(),
            'fileid' => $this->teacherfile->get_id(),
            'filename' => 'teacher.pdf',
        ]);

        openbook_reset_userdata((object)['courseid' => $othercourse->id, 'reset_openbook_userdata' => 1]);

        $this->assertEquals(0, $DB->count_records('openbook_file', ['openbook' => $other->id]));
        $this->assertNotFalse(get_file_storage()->get_file_by_id($this->teacherfile->get_id()));
    }
}
