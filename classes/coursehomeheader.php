<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace format_topicsactivitycards;

/**
 * Renderable for the course home page heading card.
 *
 * @package    format_topicsactivitycards
 * @copyright  2021, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class coursehomeheader implements \renderable {
    /**
     * @var \stdClass The course.
     */
    public $course;
    /**
     * @var array The course format options.
     */
    public $formatoptions;

    /**
     * Constructor.
     *
     * @param \stdClass $course The course.
     * @param array $formatoptions The course format options.
     */
    public function __construct(\stdClass $course, $formatoptions) {
        $this->course = $course;
        $this->formatoptions = $formatoptions;
    }
}
