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

namespace format_topicsactivitycards\fixtures;

use testing_data_generator;

defined('MOODLE_INTERNAL') || die();

require_once("$CFG->dirroot/lib/testing/generator/data_generator.php");

/**
 * Data generator that creates courses in this format where core tests ask for topics.
 *
 * @package    format_topicsactivitycards
 * @copyright  2021, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class overridde_testing_data_generator extends testing_data_generator {
    /**
     * Create a test course, using this format where the topics format is requested.
     *
     * @param array|stdClass $record
     * @param array|null $options
     * @return stdClass course record
     */
    public function create_course($record = null, ?array $options = null) {

        $record = (array)$record;

        if (isset($record['format']) && $record['format'] == 'topics') {
            $record['format'] = 'topicsactivitycards';
        }
        return parent::create_course($record, $options);
    }
}
