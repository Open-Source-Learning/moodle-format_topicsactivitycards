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
 * Section header output for the activity cards course format.
 *
 * @package format_topicsactivitycards
 * @author Andrew Hancox <andrewdchancox@googlemail.com>
 * @author Open Source Learning <enquiries@opensourcelearning.co.uk>
 * @link https://opensourcelearning.co.uk
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @copyright 2021, Andrew Hancox
 */

namespace format_topicsactivitycards\output\courseformat\content\section;


use core_courseformat\output\local\content\section\header as header_base;
use format_topicsactivitycards;

/**
 * Section header output for the activity cards course format.
 *
 * @package    format_topicsactivitycards
 * @copyright  2021, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class header extends header_base {
    /**
     * Export this data so it can be used as the context for a mustache template.
     *
     * @param \renderer_base $output typically, the renderer that's calling this function
     * @return \stdClass data context for a mustache template
     */
    public function export_for_template(\renderer_base $output): \stdClass {
        $model = parent::export_for_template($output);

        $sectionoptions = $this->format->get_format_options($this->section);
        $courseoptions = $this->format->get_format_options();

        $format = $this->format;
        $section = $this->section;
        $course = $format->get_course();

        $model->headerdisplaymultipage = true;

        if (
            $sectionoptions['collapsible'] == format_topicsactivitycards::SECTIONCOLLAPSIBLE_YES
        ) {
            $model->headerdisplaymultipage = false;
        } else if (
            $sectionoptions['collapsible'] == format_topicsactivitycards::SECTIONCOLLAPSIBLE_COURSEDEFAULT
            &&
            $courseoptions['sectioncollapsible'] == true
        ) {
            $model->headerdisplaymultipage = false;
        }

        $model->contentcollapsed = !empty($sectionoptions['collapsedefault']);

        $model->title = $output->section_title($section, $course);

        return $model;
    }
}
