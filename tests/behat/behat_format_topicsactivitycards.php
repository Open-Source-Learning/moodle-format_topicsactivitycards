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
 * Behat steps for format_topicsactivitycards.
 *
 * @package    format_topicsactivitycards
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../lib/behat/behat_base.php');

use Behat\Gherkin\Node\TableNode;
use Facebook\WebDriver\Chrome\ChromeDevToolsDriver;
use Facebook\WebDriver\WebDriverBy;
use format_topicsactivitycards\metadata;

/**
 * Behat steps for format_topicsactivitycards.
 *
 * The screenshot steps produce the images used in the plugin's documentation. They only do anything when the
 * FORMAT_TOPICSACTIVITYCARDS_SCREENSHOT_DIR environment variable is set and the browser is Chrome, so they are
 * harmless in normal test runs.
 *
 * @package    format_topicsactivitycards
 * @copyright  2026, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_format_topicsactivitycards extends behat_base {
    /** @var int Width of the screen used for activity cards screenshots, in CSS pixels. */
    const VIEWPORT_WIDTH = 1280;

    /** @var int Height of the screen used for activity cards screenshots, in CSS pixels. */
    const VIEWPORT_HEIGHT = 900;

    /**
     * @var array Readable names for the values of select options, by option name.
     *
     * These match the format_topicsactivitycards constants, which are not autoloaded.
     */
    const OPTION_VALUES = [
        'sectionlayout' => [
            'course default' => 0,
            'cards' => 10,
            'list' => 20,
        ],
        'sectionheading' => [
            'course default' => 0,
            'header' => 10,
            'linked card' => 20,
            'card with contents' => 30,
        ],
        'viewbutton' => [
            'course default' => 0,
            'activity name' => 10,
            'button' => 20,
        ],
    ];

    /**
     * Convert a value given in a Behat table to the value stored by the plugin.
     *
     * Select options accept their readable names, and tags are separated by commas because table cells can't hold
     * line breaks.
     *
     * @param string $name The option name.
     * @param string $value The value from the table.
     * @return string|int
     */
    protected function option_value(string $name, string $value) {
        if (isset(self::OPTION_VALUES[$name][strtolower($value)])) {
            return self::OPTION_VALUES[$name][strtolower($value)];
        }
        if ($name === 'tactags') {
            return implode("\n", array_map('trim', explode(',', $value)));
        }
        return $value;
    }

    /**
     * Get a course module by its idnumber.
     *
     * @param string $idnumber The idnumber.
     * @return stdClass The course_modules record.
     */
    protected function get_cm(string $idnumber): stdClass {
        global $DB;

        return $DB->get_record('course_modules', ['idnumber' => $idnumber], '*', MUST_EXIST);
    }

    /**
     * Store one of the plugin's fixture images as a card image.
     *
     * @param int $contextid The context to store the image in.
     * @param string $filearea The file area.
     * @param int $itemid The item id.
     * @param string $image The name of an image in tests/fixtures/cards, without extension.
     */
    protected function store_card_image(int $contextid, string $filearea, int $itemid, string $image): void {
        $path = __DIR__ . "/../fixtures/cards/{$image}.jpg";
        if (!is_readable($path)) {
            throw new coding_exception("There is no card image fixture called '{$image}'.");
        }

        $fs = get_file_storage();
        $fs->delete_area_files($contextid, 'format_topicsactivitycards', $filearea, $itemid);
        $fs->create_file_from_pathname([
            'contextid' => $contextid,
            'component' => 'format_topicsactivitycards',
            'filearea' => $filearea,
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => "{$image}.jpg",
        ], $path);
    }

    /**
     * Set the card settings of activities.
     *
     * The activity column holds the activity's idnumber. The other columns are the card settings to set: duration (in
     * seconds), renderwidth, tactags, activitydescription, cardfooter, overlaycardimage, cleanandtruncatedescription,
     * additionalcssclasses, fontawesomeicon, viewbutton and image (the name of an image in tests/fixtures/cards).
     *
     * @Given /^the following activity cards exist:$/
     * @param TableNode $data The card settings.
     */
    public function the_following_activity_cards_exist(TableNode $data): void {
        foreach ($data->getHash() as $row) {
            $cm = $this->get_cm($row['activity']);
            unset($row['activity']);

            $metadata = metadata::get_record(['cmid' => $cm->id]);
            if (!$metadata) {
                // Start from the values the activity edit form saves when nothing is entered.
                $metadata = new metadata(0, (object) [
                    'cmid' => $cm->id,
                    'duration' => 0,
                    'activitydescription' => '',
                    'activitydescriptionformat' => FORMAT_HTML,
                    'cardfooter' => '',
                    'cardfooterformat' => FORMAT_HTML,
                    'additionalcssclasses' => '',
                    'tactags' => '',
                    'fontawesomeicon' => '',
                ]);
            }
            foreach ($row as $name => $value) {
                if ($name === 'image') {
                    if ($value !== '') {
                        $this->store_card_image(context_module::instance($cm->id)->id, 'cardbackgroundimage', 0, $value);
                    }
                } else if ($name === 'activitydescription' || $name === 'cardfooter') {
                    $metadata->set($name, $value);
                    $metadata->set("{$name}format", FORMAT_HTML);
                } else {
                    $metadata->set($name, $this->option_value($name, $value));
                }
            }
            $metadata->save();
        }
        purge_all_caches();
    }

    /**
     * Set the card format options of sections.
     *
     * The course column holds the course's short name and the section column the section number. The other columns are
     * the section's name and summary, and its format options, such as sectionlayout, sectionheading, renderwidth,
     * tactags, sectioncardbackgroundvideo and image (the name of an image in tests/fixtures/cards).
     *
     * @Given /^the following activity cards section options exist:$/
     * @param TableNode $data The section options.
     */
    public function the_following_activity_cards_section_options_exist(TableNode $data): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');

        foreach ($data->getHash() as $row) {
            $course = $DB->get_record('course', ['shortname' => $row['course']], '*', MUST_EXIST);
            $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => $row['section']], '*', MUST_EXIST);
            unset($row['course'], $row['section']);

            $options = ['id' => $section->id];
            foreach ($row as $name => $value) {
                if ($name === 'name' || $name === 'summary') {
                    $DB->set_field('course_sections', $name, $value, ['id' => $section->id]);
                    rebuild_course_cache($course->id, true);
                } else if ($name === 'image' && $value === '') {
                    continue;
                } else if ($name === 'image') {
                    $this->store_card_image(
                        context_course::instance($course->id)->id,
                        'sectioncardbackgroundimage',
                        $section->id,
                        $value
                    );
                } else {
                    $options[$name] = $this->option_value($name, $value);
                }
            }
            course_get_format($course)->update_section_format_options($options);
        }
        purge_all_caches();
    }

    /**
     * Visit the URL of an activity's card image.
     *
     * @Given /^I visit the card image of the activity "(?P<idnumber_string>[^"]*)"$/
     * @param string $idnumber The activity's idnumber.
     */
    public function i_visit_the_card_image_of_the_activity(string $idnumber): void {
        $cm = $this->get_cm($idnumber);
        $context = context_module::instance($cm->id);
        $files = get_file_storage()->get_area_files(
            $context->id,
            'format_topicsactivitycards',
            'cardbackgroundimage',
            0,
            'id',
            false
        );
        if (!$files) {
            throw new coding_exception("The activity '{$idnumber}' has no card image.");
        }
        $file = reset($files);
        $this->visit_card_image($file);
    }

    /**
     * Visit the URL of a section's card image.
     *
     * @Given /^I visit the card image of section "(?P<section_number>\d+)" of "(?P<course_string>[^"]*)"$/
     * @param int $sectionnum The section number.
     * @param string $shortname The course's short name.
     */
    public function i_visit_the_card_image_of_section(int $sectionnum, string $shortname): void {
        global $DB;

        $course = $DB->get_record('course', ['shortname' => $shortname], '*', MUST_EXIST);
        $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => $sectionnum], '*', MUST_EXIST);
        $files = get_file_storage()->get_area_files(
            context_course::instance($course->id)->id,
            'format_topicsactivitycards',
            'sectioncardbackgroundimage',
            $section->id,
            'id',
            false
        );
        if (!$files) {
            throw new coding_exception("Section {$sectionnum} of '{$shortname}' has no card image.");
        }
        $file = reset($files);
        $this->visit_card_image($file);
    }

    /**
     * Visit the pluginfile URL of a file.
     *
     * @param stored_file $file The file.
     */
    protected function visit_card_image(stored_file $file): void {
        $url = moodle_url::make_pluginfile_url(
            $file->get_contextid(),
            $file->get_component(),
            $file->get_filearea(),
            $file->get_itemid(),
            $file->get_filepath(),
            $file->get_filename(),
            false
        );
        $this->execute('behat_general::i_visit', [$url->out_as_local_url(false)]);
    }

    /**
     * Check that the last page visited was a card image.
     *
     * Only for scenarios without JavaScript, where the response headers can be read.
     *
     * @Then /^I should be sent the card image$/
     */
    public function i_should_be_sent_the_card_image(): void {
        $type = $this->getSession()->getResponseHeader('Content-Type');
        if (strpos((string) $type, 'image/') !== 0) {
            throw new \Behat\Mink\Exception\ExpectationException("Expected a card image, got '{$type}'.", $this->getSession());
        }
    }

    /**
     * Check that the last page visited was not a card image.
     *
     * Only for scenarios without JavaScript, where the response headers can be read.
     *
     * @Then /^I should not be sent the card image$/
     */
    public function i_should_not_be_sent_the_card_image(): void {
        $type = $this->getSession()->getResponseHeader('Content-Type');
        if (strpos((string) $type, 'image/') === 0) {
            throw new \Behat\Mink\Exception\ExpectationException('Expected not to be sent the card image.', $this->getSession());
        }
    }

    /**
     * Get the Chrome DevTools driver, or null if screenshots are not wanted or not possible.
     *
     * @return ChromeDevToolsDriver|null
     */
    protected function get_devtools(): ?ChromeDevToolsDriver {
        if (!getenv('FORMAT_TOPICSACTIVITYCARDS_SCREENSHOT_DIR') || !$this->running_javascript()) {
            return null;
        }

        $driver = $this->getSession()->getDriver();
        if (!method_exists($driver, 'getWebDriver')) {
            return null;
        }

        $webdriver = $driver->getWebDriver();
        if ($webdriver->getCapabilities()->getBrowserName() !== 'chrome') {
            return null;
        }

        return new ChromeDevToolsDriver($webdriver);
    }

    /**
     * Give the browser a fixed, high resolution viewport so documentation screenshots are consistent and sharp.
     *
     * @Given /^I prepare the browser for activity cards screenshots$/
     */
    public function i_prepare_the_browser_for_activity_cards_screenshots(): void {
        $devtools = $this->get_devtools();
        if (!$devtools) {
            return;
        }

        $this->set_viewport($devtools, self::VIEWPORT_HEIGHT);
    }

    /**
     * Save the structure of part of the page, for comparing the markup between Moodle versions.
     *
     * Each element is written on its own line, indented by its depth, as its tag name followed by its classes in
     * alphabetical order. Text, ids and other attributes are left out, as they change from one run to the next. Like
     * the screenshot step, this only does anything when FORMAT_TOPICSACTIVITYCARDS_SCREENSHOT_DIR is set.
     *
     * @Then /^I save the activity cards markup "(?P<name>[^"]*)" of "(?P<element>(?:[^"]|\\")*)" "(?P<selectortype>[^"]*)"$/
     * @param string $name The file name, without its extension.
     * @param string $element The element to save.
     * @param string $selectortype The type of selector the element is given as.
     */
    public function i_save_the_activity_cards_markup_of(string $name, string $element, string $selectortype): void {
        if (!getenv('FORMAT_TOPICSACTIVITYCARDS_SCREENSHOT_DIR') || !$this->running_javascript()) {
            return;
        }

        $node = $this->get_selected_node($selectortype, $element);
        $this->wait_for_pending_js();

        $webdriver = $this->getSession()->getDriver()->getWebDriver();
        $skeleton = $webdriver->executeScript(
            'const lines = [];
            const walk = (el, depth) => {
                if (["SCRIPT", "STYLE", "SVG", "svg", "TEMPLATE"].includes(el.tagName)) {
                    return;
                }
                const classes = [...el.classList].sort().map(c => "." + c).join("");
                lines.push("  ".repeat(depth) + el.tagName.toLowerCase() + classes);
                [...el.children].forEach(child => walk(child, depth + 1));
            };
            walk(arguments[0], 0);
            return lines.join("\n") + "\n";',
            [$webdriver->findElement(WebDriverBy::xpath($node->getXpath()))]
        );

        $dir = rtrim(getenv('FORMAT_TOPICSACTIVITYCARDS_SCREENSHOT_DIR'), '/');
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        file_put_contents("{$dir}/{$name}.txt", $skeleton);
    }

    /**
     * Set the size of the emulated screen.
     *
     * @param ChromeDevToolsDriver $devtools The DevTools driver.
     * @param int $height The height in CSS pixels.
     */
    protected function set_viewport(ChromeDevToolsDriver $devtools, int $height): void {
        $devtools->execute('Emulation.setDeviceMetricsOverride', [
            'width' => self::VIEWPORT_WIDTH,
            'height' => $height,
            'deviceScaleFactor' => 2,
            'mobile' => false,
        ]);
    }

    /**
     * Give the site a realistic name for activity cards screenshots.
     *
     * @Given /^the site is named "(?P<name_string>[^"]*)" for activity cards screenshots$/
     * @param string $name The site name.
     */
    public function the_site_is_named_for_activity_cards_screenshots(string $name): void {
        global $DB;

        $DB->update_record('course', (object) ['id' => SITEID, 'fullname' => $name, 'shortname' => $name]);
        purge_all_caches();
    }

    /**
     * Save a screenshot of one element of the page for the documentation.
     *
     * @Given /^I save an activity cards screenshot "(?P<name>[^"]*)" of "(?P<element>(?:[^"]|\\")*)" "(?P<selectortype>[^"]*)"$/
     * @param string $name The file name, without extension.
     * @param string $element The element locator.
     * @param string $selectortype The selector type.
     */
    public function i_save_an_activity_cards_screenshot_of(string $name, string $element, string $selectortype): void {
        $devtools = $this->get_devtools();
        if (!$devtools) {
            return;
        }

        $node = $this->get_selected_node($selectortype, $element);
        $this->wait_for_pending_js();

        // Hide things that would only be distracting in the documentation.
        $this->getSession()->executeScript("
            document.querySelectorAll('.toast-wrapper, #page-footer, .btn-footer-popover, .footer-popover')
                .forEach(el => el.style.setProperty('display', 'none', 'important'));
            document.activeElement && document.activeElement.blur && document.activeElement.blur();
        ");

        // Make the viewport tall enough to show the whole page, so nothing moves when the screenshot is taken.
        $height = (int) $this->getSession()->evaluateScript('return document.documentElement.scrollHeight;');
        $this->set_viewport($devtools, max(self::VIEWPORT_HEIGHT, $height));
        $this->getSession()->wait(500);

        $webdriver = $this->getSession()->getDriver()->getWebDriver();
        $rect = $webdriver->executeScript(
            'const r = arguments[0].getBoundingClientRect();
            return {x: r.left + window.scrollX, y: r.top + window.scrollY, width: r.width, height: r.height};',
            [$webdriver->findElement(WebDriverBy::xpath($node->getXpath()))]
        );

        $padding = 8;
        $result = $devtools->execute('Page.captureScreenshot', [
            'format' => 'png',
            'clip' => [
                'x' => max(0, $rect['x'] - $padding),
                'y' => max(0, $rect['y'] - $padding),
                'width' => $rect['width'] + 2 * $padding,
                'height' => $rect['height'] + 2 * $padding,
                'scale' => 1,
            ],
        ]);
        $this->set_viewport($devtools, self::VIEWPORT_HEIGHT);

        $dir = rtrim(getenv('FORMAT_TOPICSACTIVITYCARDS_SCREENSHOT_DIR'), '/');
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        file_put_contents("{$dir}/{$name}.png", base64_decode($result['data']));
    }
}
