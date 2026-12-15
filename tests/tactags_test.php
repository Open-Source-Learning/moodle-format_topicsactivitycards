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

namespace format_topicsactivitycards;

/**
 * Tests for the tags used for sorting on the course home page.
 *
 * @package    format_topicsactivitycards
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \format_topicsactivitycards::get_tactags
 */
final class tactags_test extends \advanced_testcase {
    /**
     * Give an activity card tags.
     *
     * @param int $cmid The course module id.
     * @param string $tags The tags, one per line.
     */
    private function tag_activity(int $cmid, string $tags): void {
        (new metadata(0, (object) [
            'cmid' => $cmid,
            'duration' => 0,
            'additionalcssclasses' => '',
            'tactags' => $tags,
        ]))->save();
    }

    /**
     * Get the labels of the tags shown on the course home page to the current user.
     *
     * @param \stdClass $course The course.
     * @return string[]
     */
    private function get_labels(\stdClass $course): array {
        global $PAGE;

        // The tags link to the page they are shown on.
        $PAGE = new \moodle_page();
        $PAGE->set_url(new \moodle_url('/course/view.php', ['id' => $course->id]));

        // The format caches the tags, so get a new instance for each user.
        \core_courseformat\base::reset_course_cache($course->id);
        return array_column(course_get_format($course->id)->get_tactags(), 'label');
    }

    /**
     * Tags are only shown when there is something the current user can see that has them.
     */
    public function test_tags_of_hidden_content_are_not_shown(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();

        $course = $generator->create_course(['format' => 'topicsactivitycards', 'numsections' => 2, 'initsections' => 1]);
        $student = $generator->create_and_enrol($course, 'student');
        $teacher = $generator->create_and_enrol($course, 'editingteacher');

        $visible = $generator->create_module('page', ['course' => $course->id, 'section' => 1]);
        $hidden = $generator->create_module('page', ['course' => $course->id, 'section' => 1, 'visible' => 0]);
        $this->tag_activity($visible->cmid, "Visible activity tag");
        $this->tag_activity($hidden->cmid, "Hidden activity tag");

        $format = course_get_format($course->id);
        $sections = get_fast_modinfo($course)->get_section_info_all();
        $format->update_section_format_options(['id' => $sections[1]->id, 'tactags' => 'Visible section tag']);
        $format->update_section_format_options(['id' => $sections[2]->id, 'tactags' => 'Hidden section tag']);
        set_section_visible($course->id, 2, 0);

        $this->setUser($student);
        $this->assertEqualsCanonicalizing(['Visible activity tag', 'Visible section tag'], $this->get_labels($course));

        $this->setUser($teacher);
        $this->assertEqualsCanonicalizing(
            ['Visible activity tag', 'Hidden activity tag', 'Visible section tag', 'Hidden section tag'],
            $this->get_labels($course)
        );
    }

    /**
     * Tag labels are escaped when shown.
     */
    public function test_tag_labels_are_escaped(): void {
        global $OUTPUT;

        $html = $OUTPUT->render_from_template('format_topicsactivitycards/lozenges', [
            'lozenges' => [(object) ['id' => 1, 'label' => '<img src=x onerror=alert(1)>', 'link' => '#']],
        ]);

        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
    }
}
