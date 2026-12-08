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
 * Keeps track of all DB(-structure) changes and other upgrade steps for mod_openbook
 *
 * @package       mod_openbook
 * @author        University of Geneva, E-Learning Team
 * @author        Academic Moodle Cooperation {@link http://www.academic-moodle-cooperation.org}
 * @copyright     2025 University of Geneva {@link http://www.unige.ch}
 * @license       http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Handles all the upgrade steps for mod_openbook
 *
 * @param int $oldversion the currently installed openbook version
 * @return bool true if everythings allright
 */
function xmldb_openbook_upgrade($oldversion) {
    global $DB;

    if ($oldversion < 2026120100) {
        // Backups made by older versions restored openbook_file rows which still referenced the files
        // of the source activity (or no file at all). Remove every row which is not linked to a file
        // of its own activity, the files themselves are left untouched.
        $sql = "SELECT ofile.id
                  FROM {openbook_file} ofile
                  JOIN {course_modules} cm ON cm.instance = ofile.openbook
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :contextlevel
             LEFT JOIN {files} f ON f.id = ofile.fileid AND f.contextid = ctx.id AND f.component = :component
                 WHERE f.id IS NULL";
        $params = ['modname' => 'openbook', 'contextlevel' => CONTEXT_MODULE, 'component' => 'mod_openbook'];
        $ids = $DB->get_fieldset_sql($sql, $params);
        foreach (array_chunk($ids, 1000) as $chunk) {
            $DB->delete_records_list('openbook_file', 'id', $chunk);
        }

        upgrade_mod_savepoint(true, 2026120100, 'openbook');
    }

    return true;
}
