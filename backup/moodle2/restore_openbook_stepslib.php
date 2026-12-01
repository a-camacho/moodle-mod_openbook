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
 * backup/moodle2/restore_openbook_stepslib.php
 *
 * @package       mod_openbook
 * @author        University of Geneva, E-Learning Team
 * @author        Academic Moodle Cooperation {@link http://www.academic-moodle-cooperation.org}
 * @copyright     2025 University of Geneva {@link http://www.unige.ch}
 * @license       http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Class performing all restore structure steps for mod_openbook
 *
 * @package       mod_openbook
 * @author        University of Geneva, E-Learning Team
 * @author        Academic Moodle Cooperation {@link http://www.academic-moodle-cooperation.org}
 * @copyright     2025 University of Geneva {@link http://www.unige.ch}
 * @license       http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_openbook_activity_structure_step extends restore_activity_structure_step {
    /**
     * Define the structure of the restore workflow.
     *
     * @return restore_path_element $structure
     */
    protected function define_structure() {

        $paths = [];
        // To know if we are including userinfo.
        $userinfo = $this->get_setting_value('userinfo');

        // Define each element separated.
        $paths[] = new restore_path_element('openbook', '/activity/openbook');
        if ($userinfo) {
            $files = new restore_path_element(
                'openbook_file',
                '/activity/openbook/files/file'
            );
            $paths[] = $files;

            $overrides = new restore_path_element(
                'openbook_overrides',
                '/activity/openbook/overrides/override'
            );
            $paths[] = $overrides;
        }

        return $this->prepare_activity_structure($paths);
    }

    /**
     * Process an assign restore.
     *
     * @param object $data The data in object form
     * @return void
     */
    protected function process_openbook($data) {
        global $DB;

        $data = (object)$data;
        $data->course = $this->get_courseid();

        $data->allowsubmissionsfromdate = $this->apply_date_offset($data->allowsubmissionsfromdate);
        $data->duedate = $this->apply_date_offset($data->duedate);

        if ($data->approvalfromdate != 0) {
            $data->approvalfromdate = $this->apply_date_offset($data->approvalfromdate);
        }
        if ($data->approvaltodate != 0) {
            $data->approvaltodate = $this->apply_date_offset($data->approvaltodate);
        }
        if (!empty($data->securewindowfromdate)) {
            $data->securewindowfromdate = $this->apply_date_offset($data->securewindowfromdate);
        }
        if (!empty($data->securewindowtodate)) {
            $data->securewindowtodate = $this->apply_date_offset($data->securewindowtodate);
        }

        $newitemid = $DB->insert_record('openbook', $data);

        $this->apply_activity_instance($newitemid);
    }

    /**
     * Process a submission restore
     *
     * @param object $data The data in object form
     * @return void
     */
    protected function process_openbook_file($data) {
        global $DB;

        $data = (object)$data;

        $data->openbook = $this->get_new_parentid('openbook');

        $data->timecreated = $this->apply_date_offset($data->timecreated);
        if ($data->userid > 0) {
            $data->userid = $this->get_mappingid('user', $data->userid);
        }

        // Only student uploads are restored from the backup, teacher file rows are rebuilt in after_execute().
        $data->commonteacherfile = 0;

        // The fileid still is the id of the file in the source activity here, it gets replaced by the
        // id of the restored file in after_execute().
        $DB->insert_record('openbook_file', $data);
    }

    /**
     * Process a user_flags restore
     *
     * @param object $data The data in object form
     * @return void
     */
    protected function process_openbook_overrides($data) {
        global $DB;

        $data = (object)$data;

        $data->openbook = $this->get_new_parentid('openbook');

        if ($data->userid != 0) {
            $data->userid = $this->get_mappingid('user', $data->userid);
        }
        if ($data->groupid != 0) {
            $data->groupid = $this->get_mappingid('group', $data->groupid);
        }
        if ($data->allowsubmissionsfromdate) {
            $data->allowsubmissionsfromdate = $this->apply_date_offset($data->allowsubmissionsfromdate);
        }
        if ($data->duedate) {
            $data->duedate = $this->apply_date_offset($data->duedate);
        }
        if ($data->approvalfromdate) {
            $data->approvalfromdate = $this->apply_date_offset($data->approvalfromdate);
        }
        if ($data->approvaltodate) {
            $data->approvaltodate = $this->apply_date_offset($data->approvaltodate);
        }
        if (!empty($data->securewindowfromdate)) {
            $data->securewindowfromdate = $this->apply_date_offset($data->securewindowfromdate);
        }
        if (!empty($data->securewindowtodate)) {
            $data->securewindowtodate = $this->apply_date_offset($data->securewindowtodate);
        }
        // Flags mailed and locked need no translation on restore.

        $DB->insert_record('openbook_overrides', $data);
    }

    /**
     * Once the database tables have been fully restored, restore the files
     * and link the openbook_file rows to the restored files.
     *
     * @return void
     */
    protected function after_execute() {
        // Activity content, restored with or without user data.
        $this->add_related_files('mod_openbook', 'intro', null);
        // The item id of the teacher files is the id of the openbook instance.
        $this->add_related_files('mod_openbook', 'commonteacherfiles', 'openbook');

        if ($this->get_setting_value('userinfo')) {
            // The item id of the student uploads is the id of the uploading user. User mappings do not
            // store the old context id, so add_related_files() can't be used to map them.
            $results = restore_dbops::send_files_to_pool(
                $this->get_basepath(),
                $this->get_restoreid(),
                'mod_openbook',
                'attachment',
                $this->task->get_old_contextid(),
                $this->task->get_userid(),
                'user',
                null,
                null,
                true
            );
            $resultstoadd = [];
            foreach ($results as $result) {
                $this->log($result->message, $result->level);
                $resultstoadd[$result->code] = true;
            }
            $this->task->add_result($resultstoadd);
        }

        $this->relink_student_files();
        $this->rebuild_teacher_file_rows();
    }

    /**
     * Points the restored openbook_file rows to the restored files.
     *
     * The rows come from the backup with the file ids of the source activity. Every row is linked to the
     * restored file of the same user with the same name, rows without a restored file are removed, so no
     * row ever keeps a reference to a file of another activity.
     *
     * @return void
     */
    protected function relink_student_files() {
        global $DB;

        $openbookid = $this->task->get_activityid();

        $fs = get_file_storage();
        $files = $fs->get_area_files($this->task->get_contextid(), 'mod_openbook', 'attachment', false, 'id', false);

        $fileids = [];
        foreach ($files as $file) {
            $fileids[$file->get_itemid() . '/' . $file->get_filename()] = $file->get_id();
        }

        $rows = $DB->get_records('openbook_file', ['openbook' => $openbookid], 'id', 'id, userid, filename, fileid');
        foreach ($rows as $row) {
            $key = $row->userid . '/' . $row->filename;
            if (!isset($fileids[$key])) {
                // No restored file for this row (e.g. teacher file rows of backups made by older versions).
                $DB->delete_records('openbook_file', ['id' => $row->id]);
                continue;
            }
            $DB->set_field('openbook_file', 'fileid', $fileids[$key], ['id' => $row->id]);
            // Each file belongs to exactly one row.
            unset($fileids[$key]);
        }
    }

    /**
     * Creates the openbook_file rows of the restored teacher files.
     *
     * @return void
     */
    protected function rebuild_teacher_file_rows() {
        global $DB;

        $fs = get_file_storage();
        $files = $fs->get_area_files($this->task->get_contextid(), 'mod_openbook', 'commonteacherfiles', false, 'id', false);

        foreach ($files as $file) {
            $row = new stdClass();
            $row->openbook = $this->task->get_activityid();
            // The owner is the mapped uploader, or the user doing the restore if the uploader is not part of the backup.
            $row->userid = $file->get_userid() ?: $this->task->get_userid();
            $row->timecreated = $file->get_timecreated();
            $row->fileid = $file->get_id();
            $row->filename = $file->get_filename();
            $row->teacherapproval = 0;
            $row->studentapproval = 0;
            $row->commonteacherfile = 1;
            $DB->insert_record('openbook_file', $row);
        }
    }
}
