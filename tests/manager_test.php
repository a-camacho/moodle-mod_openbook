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

namespace mod_openbook;

/**
 * Unit tests for the mod_openbook manager class.
 *
 * @package       mod_openbook
 * @author        University of Geneva, E-Learning Team
 * @copyright     2026 University of Geneva {@link http://www.unige.ch}
 * @license       http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class manager_test extends \advanced_testcase {
    /**
     * Tests the count of users who uploaded files, with and without group filtering.
     *
     * @covers \mod_openbook\manager::count_all_users_answered
     * @return void
     */
    public function test_count_all_users_answered(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();

        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $openbook = $generator->create_module('openbook', ['course' => $course->id]);

        $student1 = $generator->create_and_enrol($course, 'student');
        $student2 = $generator->create_and_enrol($course, 'student');
        $student3 = $generator->create_and_enrol($course, 'student');

        $group1 = $generator->create_group(['courseid' => $course->id]);
        $group2 = $generator->create_group(['courseid' => $course->id]);
        $generator->create_group_member(['groupid' => $group1->id, 'userid' => $student1->id]);
        $generator->create_group_member(['groupid' => $group2->id, 'userid' => $student2->id]);
        $generator->create_group_member(['groupid' => $group2->id, 'userid' => $student3->id]);

        // Student 1 uploaded two files, student 2 one file, student 3 none.
        foreach ([[$student1, 'a.pdf'], [$student1, 'b.pdf'], [$student2, 'c.pdf']] as $index => [$student, $filename]) {
            $DB->insert_record('openbook_file', [
                'openbook' => $openbook->id,
                'userid' => $student->id,
                'timecreated' => time(),
                'fileid' => $index + 1,
                'filename' => $filename,
            ]);
        }

        $manager = manager::create_from_instance($openbook);

        $this->assertEquals(2, $manager->count_all_users_answered());
        $this->assertEquals(1, $manager->count_all_users_answered([$group1->id]));
        $this->assertEquals(1, $manager->count_all_users_answered([$group2->id]));
        $this->assertEquals(2, $manager->count_all_users_answered([$group1->id, $group2->id]));
    }
}
