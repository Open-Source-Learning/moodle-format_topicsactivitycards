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

use backup;
use backup_controller;
use restore_controller;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/course/format/topicsactivitycards/lib.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

/**
 * Tests for the card settings of sections and activities.
 *
 * @package    format_topicsactivitycards
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \format_topicsactivitycards
 * @covers     \format_topicsactivitycards\metadata
 */
final class card_settings_test extends \advanced_testcase {
    /**
     * Durations are shown in the largest units that fit.
     */
    public function test_formatted_duration(): void {
        $this->resetAfterTest();

        $this->assertSame('', (new metadata(0, (object) ['duration' => 0]))->formattedduration());

        $duration = strip_tags((new metadata(0, (object) ['duration' => 5400]))->formattedduration());
        $this->assertSame('1 hour 30 mins', $duration);

        $html = (new metadata(0, (object) ['duration' => 60]))->formattedduration();
        $this->assertStringContainsString('<span class="tac-time-unit small">min</span>', $html);
    }

    /**
     * Card widths out of 12 are widened on smaller screens.
     */
    public function test_normalise_render_width(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course(['format' => 'topicsactivitycards']);
        $format = course_get_format($course);

        $this->assertSame('col-12 col-sm-8 col-md-4', $format->normalise_render_width(null));
        $this->assertSame('col-12 col-sm-6 col-md-3', $format->normalise_render_width(3));
        $this->assertSame('col-12 col-sm-12 col-md-6', $format->normalise_render_width(6));
        $this->assertSame('col-12 col-sm-12 col-md-12', $format->normalise_render_width(12));
    }

    /**
     * Sections set to the course default use the course's layouts.
     */
    public function test_section_layouts_default_to_the_course(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course([
            'format' => 'topicsactivitycards',
            'numsections' => 2,
            'sectionheading' => \format_topicsactivitycards::SECTIONHEADING_LINKEDCARD,
            'sectionlayout' => \format_topicsactivitycards::SECTIONLAYOUT_LIST,
        ]);
        $format = course_get_format($course);
        $sections = get_fast_modinfo($course)->get_section_info_all();
        $format->update_section_format_options([
            'id' => $sections[2]->id,
            'sectionheading' => \format_topicsactivitycards::SECTIONHEADING_HEADER,
            'sectionlayout' => \format_topicsactivitycards::SECTIONLAYOUT_CARDS,
        ]);

        $options = $format->get_format_options($sections[1]);
        $this->assertEquals(\format_topicsactivitycards::SECTIONHEADING_LINKEDCARD, $options['sectionheading']);
        $this->assertEquals(\format_topicsactivitycards::SECTIONLAYOUT_LIST, $options['sectionlayout']);

        $options = $format->get_format_options($sections[2]);
        $this->assertEquals(\format_topicsactivitycards::SECTIONHEADING_HEADER, $options['sectionheading']);
        $this->assertEquals(\format_topicsactivitycards::SECTIONLAYOUT_CARDS, $options['sectionlayout']);
    }

    /**
     * Card settings are only saved when an activity is saved from its settings form.
     */
    public function test_card_settings_saved_from_activity_form(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course([
            'format' => 'topicsactivitycards',
            'sectionlayout' => \format_topicsactivitycards::SECTIONLAYOUT_CARDS,
        ]);

        // Activities created elsewhere, such as by web services, get no card settings.
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $this->assertFalse(metadata::get_record(['cmid' => $page->cmid]));

        $data = (object) [
            'coursemodule' => $page->cmid,
            'section' => 0,
            'cardbackgroundimage_filemanager' => file_get_unused_draft_itemid(),
            'tactags' => "Reading\nShort",
            'tacduration' => 1200,
            'renderwidth' => 6,
            'additionalcssclasses' => 'special-card',
            'overlaycardimage' => 0,
            'cleanandtruncatedescription' => 1,
            'viewbutton' => \format_topicsactivitycards::VIEWBUTTON_BUTTON,
            'fontawesomeicon' => 'core:i/report',
            'activitydescription_editor' => ['text' => '<p>Just for the card.</p>', 'format' => FORMAT_HTML, 'itemid' => 0],
            'cardfooter_editor' => ['text' => '<p>A footer</p>', 'format' => FORMAT_HTML, 'itemid' => 0],
        ];
        format_topicsactivitycards_coursemodule_edit_post_actions($data, $course);

        $metadata = metadata::get_record(['cmid' => $page->cmid]);
        $this->assertSame("Reading\nShort", $metadata->get('tactags'));
        $this->assertEquals(1200, $metadata->get('duration'));
        $this->assertEquals(6, $metadata->get('renderwidth'));
        $this->assertSame('special-card', $metadata->get('additionalcssclasses'));
        $this->assertEquals(1, $metadata->get('cleanandtruncatedescription'));
        $this->assertEquals(\format_topicsactivitycards::VIEWBUTTON_BUTTON, $metadata->get('viewbutton'));
        $this->assertSame('core:i/report', $metadata->get('fontawesomeicon'));
        $this->assertSame('<p>Just for the card.</p>', $metadata->get('activitydescription'));
        $this->assertSame('<p>A footer</p>', $metadata->get('cardfooter'));
    }

    /**
     * Card settings and images are kept when a course is backed up and restored.
     */
    public function test_backup_and_restore(): void {
        global $USER;

        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['format' => 'topicsactivitycards', 'numsections' => 1, 'initsections' => 1]);
        $page = $generator->create_module('page', ['course' => $course->id, 'section' => 1, 'name' => 'Card page']);

        (new metadata(0, (object) [
            'cmid' => $page->cmid,
            'duration' => 900,
            'renderwidth' => 6,
            'additionalcssclasses' => 'special-card',
            'cleanandtruncatedescription' => 1,
            'tactags' => '',
            'activitydescription' => '',
            'activitydescriptionformat' => FORMAT_HTML,
            'cardfooter' => '',
            'cardfooterformat' => FORMAT_HTML,
            'fontawesomeicon' => '',
        ]))->save();

        $format = course_get_format($course);
        $section = get_fast_modinfo($course)->get_section_info(1);
        $format->update_section_format_options([
            'id' => $section->id,
            'renderwidth' => 3,
            'tactags' => 'Section tag',
            'additionalcssclasses' => 'section-card',
        ]);

        $fs = get_file_storage();
        $fs->create_file_from_string([
            'contextid' => \context_module::instance($page->cmid)->id, 'component' => 'format_topicsactivitycards',
            'filearea' => 'cardbackgroundimage', 'itemid' => 0, 'filepath' => '/', 'filename' => 'card.jpg',
        ], 'activity card image');
        $fs->create_file_from_string([
            'contextid' => \context_course::instance($course->id)->id, 'component' => 'format_topicsactivitycards',
            'filearea' => 'sectioncardbackgroundimage', 'itemid' => $section->id, 'filepath' => '/',
            'filename' => 'section.jpg',
        ], 'section card image');

        // Back up the course and restore it as a new course.
        $bc = new backup_controller(
            backup::TYPE_1COURSE,
            $course->id,
            backup::FORMAT_MOODLE,
            backup::INTERACTIVE_NO,
            backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        $newcourseid = \restore_dbops::create_new_course('Restored', 'RESTORED', $course->category);
        $rc = new restore_controller(
            $backupid,
            $newcourseid,
            backup::INTERACTIVE_NO,
            backup::MODE_IMPORT,
            $USER->id,
            backup::TARGET_NEW_COURSE
        );
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();

        $newcourse = get_course($newcourseid);
        $this->assertSame('topicsactivitycards', $newcourse->format);
        $modinfo = get_fast_modinfo($newcourse);
        $newcm = array_values($modinfo->get_instances_of('page'))[0];

        $metadata = metadata::get_record(['cmid' => $newcm->id]);
        $this->assertNotFalse($metadata);
        $this->assertEquals(900, $metadata->get('duration'));
        $this->assertEquals(6, $metadata->get('renderwidth'));
        $this->assertSame('special-card', $metadata->get('additionalcssclasses'));
        $this->assertEquals(1, $metadata->get('cleanandtruncatedescription'));

        $newsection = $modinfo->get_section_info(1);
        $options = course_get_format($newcourse)->get_format_options($newsection);
        $this->assertEquals(3, $options['renderwidth']);
        $this->assertSame('Section tag', $options['tactags']);
        $this->assertSame('section-card', $options['additionalcssclasses']);

        $files = $fs->get_area_files(
            $newcm->context->id,
            'format_topicsactivitycards',
            'cardbackgroundimage',
            0,
            'filename',
            false
        );
        $this->assertSame(['card.jpg'], array_values(array_map(fn($f) => $f->get_filename(), $files)));

        $files = $fs->get_area_files(
            \context_course::instance($newcourseid)->id,
            'format_topicsactivitycards',
            'sectioncardbackgroundimage',
            $newsection->id,
            'filename',
            false
        );
        $this->assertSame(['section.jpg'], array_values(array_map(fn($f) => $f->get_filename(), $files)));
    }
}
