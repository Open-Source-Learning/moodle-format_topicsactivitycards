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
 * Main library for the activity cards course format.
 *
 * @package format_topicsactivitycards
 * @author Andrew Hancox <andrewdchancox@googlemail.com>
 * @author Open Source Learning <enquiries@opensourcelearning.co.uk>
 * @link https://opensourcelearning.co.uk
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @copyright 2021, Andrew Hancox
 */

use core\output\icon_system;
use core\output\inplace_editable;
use format_topicsactivitycards\coursehomeheader;
use format_topicsactivitycards\metadata;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->dirroot . '/course/format/topics/lib.php');

/**
 * Main class for the activity cards course format.
 *
 * @package    format_topicsactivitycards
 * @copyright  2021, Andrew Hancox
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class format_topicsactivitycards extends format_topics {
    /**
     * Section layout: use the course default.
     */
    public const SECTIONLAYOUT_COURSEDEFAULT = 0;
    /**
     * Section layout: cards.
     */
    public const SECTIONLAYOUT_CARDS = 10;
    /**
     * Section layout: list.
     */
    public const SECTIONLAYOUT_LIST = 20;
    /**
     * Collapsible section: use the course default.
     */
    public const SECTIONCOLLAPSIBLE_COURSEDEFAULT = 0;
    /**
     * Collapsible section: yes.
     */
    public const SECTIONCOLLAPSIBLE_YES = 1;
    /**
     * Collapsible section: no.
     */
    public const SECTIONCOLLAPSIBLE_NO = 10;

    /**
     * Section heading: use the course default.
     */
    public const SECTIONHEADING_COURSEDEFAULT = 0;
    /**
     * Section heading: header.
     */
    public const SECTIONHEADING_HEADER = 10;
    /**
     * Section heading: linked card.
     */
    public const SECTIONHEADING_LINKEDCARD = 20;

    /**
     * View button: use the course default.
     */
    public const VIEWBUTTON_COURSEDEFAULT = 0;
    /**
     * View button: show the activity name.
     */
    public const VIEWBUTTON_ACTIVITYNAME = 10;
    /**
     * View button: show a view button.
     */
    public const VIEWBUTTON_BUTTON = 20;
    /**
     * Section heading: card with contents.
     */
    public const SECTIONHEADING_CARD_WITHCONTENTS = 30;

    /**
     * Page layout: fixed width.
     */
    public const PAGELAYOUT_FIXEDWIDTH = 10;
    /**
     * Page layout: full width.
     */
    public const PAGELAYOUT_FULLWIDTH = 20;

    /**
     * Add the full width body class to the page when required.
     *
     * @param moodle_page $page
     */
    public function page_set_course(moodle_page $page) {
        global $PAGE;

        $formatoptions = $this->get_format_options();

        if ($formatoptions['overridefixedwidthcoursepage'] == self::PAGELAYOUT_FULLWIDTH) {
            $PAGE->add_body_class('overridefixedwidthcoursepage');
        }
    }

    /**
     * Course header, with the heading card, completion state and full-screen controls as configured.
     *
     * @return renderable|null
     */
    public function course_header() {
        global $PAGE, $OUTPUT;
        $course = $this->get_course();
        $formatoptions = $this->get_format_options();

        if (strpos($PAGE->pagetype, 'course-view') === 0) {
            $formatoptions = $this->get_format_options();

            if (!empty($formatoptions['showhomepageheadingascard'])) {
                return new coursehomeheader($course, $formatoptions);
            } else if (!empty($formatoptions['showcompletionstate']) && $course->enablecompletion) {
                $PAGE->add_header_action($OUTPUT->render_from_template('format_topicsactivitycards/progress_doughnut', [
                    'showstatuspercentage' => true,
                    'statuspercentage' => number_format(\core_completion\progress::get_course_progress_percentage($course) ?? 0),
                    ]));
            }
        }

        if (!empty($formatoptions['showfullscreen'])) {
            $PAGE->requires->js_call_amd('format_topicsactivitycards/fullscreen', 'init');
            $PAGE->add_header_action($OUTPUT->render_from_template('format_topicsactivitycards/fullscreentoggle', []));
        }

        if (!empty($formatoptions['autofullscreenscorm']) && $PAGE->pagetype === 'mod-scorm-player') {
            $PAGE->requires->js_call_amd('format_topicsactivitycards/fullscreen', 'initAuto');
        }
    }

    /**
     * Definitions of the additional options that this course format uses for the course.
     *
     * @param bool $foreditform
     * @return array of options
     */
    public function course_format_options($foreditform = false) {
        static $courseformatoptionsforedit = false;
        static $courseformatoptions = false;

        if ($foreditform) {
            if ($courseformatoptionsforedit === false) {
                $courseformatoptionsforedit = parent::course_format_options(true);
                unset($courseformatoptionsforedit['coursedisplay']);

                $courseformatoptionsforedit['overridefixedwidthcoursepage'] = [
                    'label' => new lang_string('overridefixedwidthcoursepage', 'format_topicsactivitycards'),
                    'element_type' => 'select',
                    'element_attributes' => [
                        [
                            self::PAGELAYOUT_FIXEDWIDTH => new lang_string('fixedwidth', 'format_topicsactivitycards'),
                            self::PAGELAYOUT_FULLWIDTH => new lang_string('fullwidth', 'format_topicsactivitycards'),
                        ],
                    ],
                ];

                $courseformatoptionsforedit['showhomepageheadingascard'] = [
                    'label' => new lang_string('showhomepageheadingascard', 'format_topicsactivitycards'),
                    'element_type' => 'advcheckbox',
                    'default' => false,
                    'type' => PARAM_BOOL,
                ];

                $courseformatoptionsforedit['showcompletionstate'] = [
                    'label' => new lang_string('showcompletionstate', 'format_topicsactivitycards'),
                    'element_type' => 'advcheckbox',
                    'default' => false,
                    'type' => PARAM_BOOL,
                ];

                $courseformatoptionsforedit['showfullscreen'] = [
                    'label' => new lang_string('showfullscreen', 'format_topicsactivitycards'),
                    'element_type' => 'advcheckbox',
                    'default' => false,
                    'type' => PARAM_BOOL,
                ];

                $courseformatoptionsforedit['autofullscreenscorm'] = [
                    'label' => new lang_string('autofullscreenscorm', 'format_topicsactivitycards'),
                    'help' => 'autofullscreenscorm',
                    'help_component' => 'format_topicsactivitycards',
                    'element_type' => 'advcheckbox',
                    'default' => false,
                    'type' => PARAM_BOOL,
                ];

                $courseformatoptionsforedit['sectionheading'] = [
                    'default' => self::SECTIONHEADING_HEADER,
                    'type' => PARAM_TEXT,
                    'label' => get_string('defaultsectionheading', 'format_topicsactivitycards'),
                    'element_type' => 'select',
                    'element_attributes' => [
                        [
                            self::SECTIONHEADING_HEADER => get_string('sectionheading_header', 'format_topicsactivitycards'),
                            self::SECTIONHEADING_LINKEDCARD =>
                                get_string('sectionheading_linkedcard', 'format_topicsactivitycards'),
                            self::SECTIONHEADING_CARD_WITHCONTENTS =>
                                get_string('sectionheading_card_withcontents', 'format_topicsactivitycards'),
                        ],
                    ],
                ];

                $courseformatoptionsforedit['sectionlayout'] = [
                    'default' => self::SECTIONLAYOUT_CARDS,
                    'type' => PARAM_TEXT,
                    'label' => get_string('defaultsectionlayout', 'format_topicsactivitycards'),
                    'element_type' => 'select',
                    'element_attributes' => [
                        [
                            self::SECTIONLAYOUT_CARDS => get_string('sectionlayout_cards', 'format_topicsactivitycards'),
                            self::SECTIONLAYOUT_LIST => get_string('sectionlayout_list', 'format_topicsactivitycards'),
                        ],
                    ],
                ];

                $courseformatoptionsforedit['sectioncollapsible'] = [
                    'default' => true,
                    'type' => PARAM_BOOL,
                    'label' => get_string('sectioncollapsible', 'format_topicsactivitycards'),
                    'element_type' => 'advcheckbox',
                ];

                $courseformatoptionsforedit['activityviewbutton'] = [
                    'default' => false,
                    'type' => PARAM_BOOL,
                    'label' => get_string('defaultactivityviewbutton', 'format_topicsactivitycards'),
                    'element_type' => 'advcheckbox',
                ];

                $courseformatoptionsforedit['section0_onsectionpages'] = [
                    'label' => get_string('section0_onsectionpageslabel', 'format_topicsactivitycards'),
                    'element_type' => 'advcheckbox',
                    'default' => false,
                    'type' => PARAM_BOOL,
                ];

                $courseformatoptionsforedit['tactagsheader_editor'] = [
                    'default' => '',
                    'type' => PARAM_RAW,
                    'label' => get_string('tactagsheader', 'format_topicsactivitycards'),
                    'element_type' => 'editor',
                    'element_attributes' => [
                        '',
                        $this->texteditoroptions(),
                    ],
                ];
            }

            return $courseformatoptionsforedit;
        } else {
            if ($courseformatoptions === false) {
                $courseformatoptions = parent::course_format_options();
                unset($courseformatoptions['coursedisplay']);

                $courseformatoptions['overridefixedwidthcoursepage'] = [
                    'default' => self::PAGELAYOUT_FULLWIDTH,
                    'type' => PARAM_INT,
                ];

                $courseformatoptions['sectionheading'] = [
                    'default' => self::SECTIONHEADING_HEADER,
                    'type' => PARAM_INT,
                ];

                $courseformatoptions['sectionlayout'] = [
                    'default' => self::SECTIONLAYOUT_LIST,
                    'type' => PARAM_INT,
                ];

                $courseformatoptions['sectioncollapsible'] = [
                    'default' => true,
                    'type' => PARAM_INT,
                ];

                $courseformatoptions['section0_onsectionpages'] = [
                    'default' => false,
                    'type' => PARAM_BOOL,
                ];

                $courseformatoptions['activityviewbutton'] = [
                    'default' => false,
                    'type' => PARAM_BOOL,
                ];

                $courseformatoptions['showhomepageheadingascard'] = [
                    'default' => false,
                    'type' => PARAM_BOOL,
                ];

                $courseformatoptions['showcompletionstate'] = [
                    'default' => false,
                    'type' => PARAM_BOOL,
                ];

                $courseformatoptions['showfullscreen'] = [
                    'default' => false,
                    'type' => PARAM_BOOL,
                ];

                $courseformatoptions['autofullscreenscorm'] = [
                    'default' => false,
                    'type' => PARAM_BOOL,
                ];

                $courseformatoptions['tactagsheader'] = [
                    'default' => '',
                    'type' => PARAM_RAW,
                ];

                $courseformatoptions['tactagsheaderformat'] = [
                    'default' => FORMAT_HTML,
                    'type' => PARAM_INT,
                ];
            }

            return $courseformatoptions;
        }
    }

    /**
     * Definitions of the additional options that this course format uses for sections.
     *
     * @param bool $foreditform
     * @return array of options
     */
    public function section_format_options($foreditform = false): array {
        $retval = parent::section_format_options($foreditform);

        $retval['sectionheading'] = [
            'default' => self::SECTIONHEADING_COURSEDEFAULT,
            'type' => PARAM_INT,
            'label' => get_string('sectionheading', 'format_topicsactivitycards'),
            'element_type' => 'select',
            'element_attributes' => [
                [
                    self::SECTIONHEADING_COURSEDEFAULT => get_string('coursedefault', 'format_topicsactivitycards'),
                    self::SECTIONHEADING_HEADER => get_string('sectionheading_header', 'format_topicsactivitycards'),
                    self::SECTIONHEADING_LINKEDCARD => get_string('sectionheading_linkedcard', 'format_topicsactivitycards'),
                    self::SECTIONHEADING_CARD_WITHCONTENTS =>
                        get_string('sectionheading_card_withcontents', 'format_topicsactivitycards'),
                ],
            ],
        ];

        $retval['sectionlayout'] = [
            'default' => self::SECTIONLAYOUT_COURSEDEFAULT,
            'type' => PARAM_INT,
            'label' => get_string('sectionlayout', 'format_topicsactivitycards'),
            'element_type' => 'select',
            'element_attributes' => [
                [
                    self::SECTIONLAYOUT_COURSEDEFAULT => get_string('coursedefault', 'format_topicsactivitycards'),
                    self::SECTIONLAYOUT_CARDS => get_string('sectionlayout_cards', 'format_topicsactivitycards'),
                    self::SECTIONLAYOUT_LIST => get_string('sectionlayout_list', 'format_topicsactivitycards'),
                ],
            ],
        ];

        $retval['tactags'] = [
            'label' => get_string('tactags', 'format_topicsactivitycards'),
            'element_type' => 'textarea',
            'type' => PARAM_NOTAGS,
            'element_attributes' => [
                ['rows' => 5, 'cols' => 20],
            ],
        ];

        $options = range(1, 12);
        $options = array_combine($options, $options);
        $retval['renderwidth'] = [
            'default' => 4,
            'type' => PARAM_INT,
            'label' => get_string('renderwidth', 'format_topicsactivitycards'),
            'element_type' => 'select',
            'element_attributes' => [
                $options,
            ],
        ];

        $retval['hidetitle'] = [
            'default' => false,
            'type' => PARAM_BOOL,
            'label' => new lang_string('hidetitle', 'format_topicsactivitycards'),
            'element_type' => 'advcheckbox',
        ];

        $retval['collapsible'] = [
            'default' => self::SECTIONCOLLAPSIBLE_COURSEDEFAULT,
            'type' => PARAM_INT,
            'label' => new lang_string('collapsible', 'format_topicsactivitycards'),
            'element_type' => 'select',
            'element_attributes' => [
                [
                    self::SECTIONCOLLAPSIBLE_COURSEDEFAULT => get_string('coursedefault', 'format_topicsactivitycards'),
                    self::SECTIONCOLLAPSIBLE_YES => get_string('yes'),
                    self::SECTIONCOLLAPSIBLE_NO => get_string('no'),
                ],
            ],
        ];

        $retval['collapsedefault'] = [
            'default' => false,
            'type' => PARAM_BOOL,
            'label' => new lang_string('collapsedefault', 'format_topicsactivitycards'),
            'element_type' => 'advcheckbox',
        ];

        $retval['sectioncardbackgroundimage_filemanager'] = [
            'label' => get_string('cardimage', 'format_topicsactivitycards'),
            'element_type' => 'filemanager',
            'element_attributes' => [
                format_topicsactivitycards_cardbackgroundimage_filemanageroptions(),
            ],
        ];

        $retval['sectioncardbackgroundvideo'] = [
            'label' => get_string('cardvideo', 'format_topicsactivitycards'),
            'element_type' => 'text',
            'type' => PARAM_URL,
        ];

        $retval['additionalcssclasses'] = [
            'default' => '',
            'type' => PARAM_TEXT,
            'label' => get_string('additionalcssclasses', 'format_topicsactivitycards'),
            'element_type' => 'text',
        ];

        $retval['cleanandtruncatedescription'] = [
            'default' => false,
            'type' => PARAM_BOOL,
            'label' => new lang_string('cleanandtruncatedescription', 'format_topicsactivitycards'),
            'element_type' => 'advcheckbox',
        ];

        if ($foreditform) {
            $retval['overridesectionsummary_editor'] = [
                'default' => '',
                'type' => PARAM_RAW,
                'label' => get_string('overridesectionsummary', 'format_topicsactivitycards'),
                'element_type' => 'editor',
                'element_attributes' => [
                    '',
                    $this->texteditoroptions(),
                ],
            ];

            $retval['fontawesomeicon'] = [
                'default' => '',
                'type' => PARAM_TEXT,
                'label' => get_string('icon', 'format_topicsactivitycards'),
                'element_type' => 'autocomplete',
                'element_attributes' => [
                    self::get_fontawesome_icon_options(),
                ],
            ];
        } else {
            $retval['overridesectionsummaryformat'] = [
                'default' => FORMAT_HTML,
                'type' => PARAM_BOOL,
            ];
            $retval['overridesectionsummary'] = [
                'default' => '',
                'type' => PARAM_RAW,
            ];
            $retval['fontawesomeicon'] = [
                'default' => '',
                'type' => PARAM_TEXT,
            ];
        }

        return $retval;
    }

    /**
     * Adds format options elements to the course or section edit form.
     *
     * @param MoodleQuickForm $mform form the elements are added to
     * @param bool $forsection 'true' if this is a section edit form, 'false' if this is the course edit form
     * @return array array of references to the added form elements
     */
    public function create_edit_form_elements(&$mform, $forsection = false): array {
        global $DB;

        $elements = parent::create_edit_form_elements($mform, $forsection);
        $coursecontext = $this->get_best_editing_context();

        if ($forsection) {
            $sectionid = required_param('id', PARAM_INT);
            $formatoptions = $this->get_format_options((int)$DB->get_field('course_sections', 'section', ['id' => $sectionid]));

            $values = new stdClass();
            $values = file_prepare_standard_filemanager(
                $values,
                'sectioncardbackgroundimage',
                format_topicsactivitycards_cardbackgroundimage_filemanageroptions(),
                $coursecontext,
                'format_topicsactivitycards',
                'sectioncardbackgroundimage',
                $sectionid
            );

            $values->overridesectionsummary = $formatoptions['overridesectionsummary'] ?? '';
            $values->overridesectionsummaryformat = $formatoptions['overridesectionsummaryformat'] ?? FORMAT_HTML;
            $values = file_prepare_standard_editor(
                $values,
                'overridesectionsummary',
                $this->texteditoroptions(),
                $coursecontext,
                'format_topicsactivitycards',
                'overridesectionsummary',
                $sectionid
            );

            unset($values->overridesectionsummary);
            unset($values->overridesectionsummaryformat);

            $mform->setDefaults((array)$values);
        } else {
            $values = new stdClass();
            $formatoptions = $this->get_format_options();
            $values->tactagsheader = $formatoptions['tactagsheader'] ?? '';
            $values->tactagsheaderformat = $formatoptions['tactagsheaderformat'] ?? FORMAT_HTML;
            $values = file_prepare_standard_editor(
                $values,
                'tactagsheader',
                $this->texteditoroptions(),
                $coursecontext,
                'format_topicsactivitycards',
                'tactagsheader',
                0
            );

            unset($values->tactagsheader);
            unset($values->tactagsheaderformat);

            $mform->setDefaults((array)$values);
        }

        return $elements;
    }

    /**
     * Updates format options for a course.
     *
     * @param stdClass|array $data return value from moodleform::get_data() or array with data
     * @param stdClass $oldcourse if this function is called from update_course() this object contains
     *     the course data before the update
     * @return bool whether there were any changes to the options values
     */
    public function update_course_format_options($data, $oldcourse = null) {
        $coursecontext = context_course::instance($this->get_courseid());

        if (isset($data->tactagsheader_editor)) {
            $data = file_postupdate_standard_editor(
                $data,
                'tactagsheader',
                $this->texteditoroptions(),
                $coursecontext,
                'format_topicsactivitycards',
                'tactagsheader',
                0
            );
            $data->tactagsheader_editor = $data->tactagsheader;
            unset($data->tactagsheader);
        }

        return parent::update_course_format_options($data, $oldcourse);
    }

    /**
     * Updates format options for a section, saving the card image and editor files.
     *
     * @param stdClass|array $data return value from moodleform::get_data() or array with data
     * @return bool whether there were any changes to the options values
     */
    public function update_section_format_options($data): bool {
        $context = context_course::instance($this->courseid);
        $data = (object)$data;

        if (isset($data->sectioncardbackgroundimage_filemanager)) {
            file_postupdate_standard_filemanager(
                $data,
                'sectioncardbackgroundimage',
                format_topicsactivitycards_cardbackgroundimage_filemanageroptions(),
                $context,
                'format_topicsactivitycards',
                'sectioncardbackgroundimage',
                $data->id
            );
            unset($data->sectioncardbackgroundimage_filemanager);
        }

        if (isset($data->overridesectionsummary_editor)) {
            $data = file_postupdate_standard_editor(
                $data,
                'overridesectionsummary',
                $this->texteditoroptions(),
                $context,
                'format_topicsactivitycards',
                'overridesectionsummary',
                $data->id
            );
            $data->overridesectionsummary_editor = $data->overridesectionsummary;
            unset($data->overridesectionsummary);
        }

        return parent::update_section_format_options($data);
    }

    /**
     * The URL to use for the specified course (with section).
     *
     * @param int|stdClass $section section number or null
     * @param array $options options for view URL
     * @return null|moodle_url
     */
    public function get_view_url($section, $options = []) {
        if (array_key_exists('sr', $options) && !is_null($options['sr'])) {
            $sectionnum = $options['sr'];
        } else if (is_object($section)) {
            $sectionnum = $section->section;
        } else {
            $sectionnum = $section;
        }

        $formatoptions = $this->get_format_options($sectionnum);
        $forcelink = isset($formatoptions['sectionheading']) && $formatoptions['sectionheading'] == self::SECTIONHEADING_LINKEDCARD;

        if ($forcelink) {
            $options['navigation'] = false;
        }

        $url = parent::get_view_url($sectionnum, $options);

        if (isset($url)) {
            if ($forcelink) {
                $url->param('section', $sectionnum);
                $url->set_anchor(null);
            }
        }

        return $url;
    }

    /**
     * Whether this format uses sections.
     *
     * @return bool
     */
    public function uses_sections() {
        return true;
    }

    /**
     * Get the context to use for editors: the course, or the page context for a new course.
     *
     * @return context
     */
    private function get_best_editing_context() {
        global $PAGE;

        if (empty($this->courseid)) {
            return $PAGE->context;
        } else {
            return context_course::instance($this->courseid);
        }
    }

    /**
     * Options for the editors used by this format.
     *
     * @return array
     */
    public function texteditoroptions(): array {
        global $SITE, $CFG;

        require_once("$CFG->dirroot/lib/formslib.php");

        return ['maxfiles' => EDITOR_UNLIMITED_FILES,
            'maxbytes' => $SITE->maxbytes,
            'context' => $this->get_best_editing_context(), ];
    }

    /**
     * Whether this format allows activities to be indented.
     *
     * @return bool
     */
    public function uses_indentation(): bool {
        return false;
    }

    /**
     * Returns the information about the ajax support in the given source format.
     *
     * The returned object's property (boolean)capable indicates that
     * the course format supports Moodle course ajax features.
     *
     * @return stdClass
     */
    public function supports_ajax() {
        $ajaxsupport = new stdClass();
        $ajaxsupport->capable = true;
        return $ajaxsupport;
    }

    /**
     * @var metadata[]|null Card settings of the course modules, indexed by course module id.
     */
    private $cmmetadatas = null;

    /**
     * Get the card settings of the course modules in the course.
     *
     * @return metadata[] indexed by course module id
     */
    public function get_cm_metadatas() {
        global $DB;

        if (isset($this->cmmetadatas)) {
            return $this->cmmetadatas;
        }

        $relevantsections = [];
        $sectionnumber = $this->get_sectionnum();
        if (!empty($sectionnumber)) {
            $relevantsections[] = $sectionnumber;
        } else {
            foreach ($this->get_sections() as $section) {
                $formatoptions = $this->get_format_options($section->section);
                if ($formatoptions['sectionheading'] != self::SECTIONHEADING_LINKEDCARD) {
                    $relevantsections[] = $section->section;
                }
            }
        }

        $this->cmmetadatas = [];
        $cminfos = get_fast_modinfo($this->course)->get_cms();
        if (!empty($cminfos)) {
            [$insql, $params] = $DB->get_in_or_equal(array_keys($cminfos), SQL_PARAMS_NAMED);
            $sql = "cmid $insql";
            foreach (metadata::get_records_select($sql, $params) as $metadata) {
                if (in_array($cminfos[$metadata->get('cmid')]->sectionnum, $relevantsections)) {
                    $this->cmmetadatas[$metadata->get('cmid')] = $metadata;
                }
            }
        }

        return $this->cmmetadatas;
    }

    /**
     * @var array|null Card image URLs of the course modules, indexed by course module id.
     */
    private $cmcardimages = null;

    /**
     * Get the card image URLs of the course modules in the course.
     *
     * @return moodle_url[] indexed by course module id
     */
    public function get_cm_cardimages() {
        if (isset($this->cmcardimages)) {
            return $this->cmcardimages;
        }

        $this->cmcardimages = [];
        $contexts = context_course::instance($this->course->id)->get_child_contexts();
        $contextids = array_keys($contexts);
        $filerecords = $this->get_area_files($contextids, 'format_topicsactivitycards', 'cardbackgroundimage');

        foreach ($filerecords as $file) {
            if ($file->get_filesize() == 0) {
                continue;
            }
            $imageurl = moodle_url::make_pluginfile_url(
                $file->get_contextid(),
                $file->get_component(),
                $file->get_filearea(),
                $file->get_itemid(),
                $file->get_filepath(),
                $file->get_filename()
            );
            $imageurl = $imageurl->out();

            $this->cmcardimages[$contexts[$file->get_contextid()]->instanceid] = $imageurl;
        }

        return $this->cmcardimages;
    }

    /**
     * @var array|null Card image URLs of the sections, indexed by section id.
     */
    private $sectioncardimages = null;

    /**
     * Get the card image URLs of the sections in the course.
     *
     * @return moodle_url[] indexed by section id
     */
    public function get_section_cardimages() {
        if (isset($this->sectioncardimages)) {
            return $this->sectioncardimages;
        }

        $this->sectioncardimages = [];

        $fs = get_file_storage();
        $filerecords = $fs->get_area_files(
            context_course::instance($this->course->id)->id,
            'format_topicsactivitycards',
            'sectioncardbackgroundimage',
            false,
            'itemid',
            false
        );

        foreach ($filerecords as $file) {
            if ($file->get_filesize() == 0) {
                continue;
            }
            $imageurl = moodle_url::make_pluginfile_url(
                $file->get_contextid(),
                $file->get_component(),
                $file->get_filearea(),
                $file->get_itemid(),
                $file->get_filepath(),
                $file->get_filename()
            );
            $imageurl = $imageurl->out();

            $this->sectioncardimages[$file->get_itemid()] = $imageurl;
        }

        return $this->sectioncardimages;
    }


    /**
     * Get the files in a file area of several contexts in one query.
     *
     * @param int[] $contextids
     * @param string $component
     * @param string $filearea
     * @return stored_file[] indexed by path name hash
     */
    public function get_area_files($contextids, $component, $filearea) {
        global $DB;
        $result = [];

        if (empty($contextids)) {
            return $result;
        }

        $fs = get_file_storage();

        [$contextidsql, $params] = $DB->get_in_or_equal($contextids, SQL_PARAMS_NAMED);
        $params['filearea'] = $filearea;
        $params['component'] = $component;

        $sql = "SELECT " . self::instance_sql_fields('f', 'r') . "
                  FROM {files} f
             LEFT JOIN {files_reference} r
                       ON f.referencefileid = r.id
                 WHERE f.contextid $contextidsql
                       AND f.component = :component
                       AND f.filearea  = :filearea";

        $filerecords = $DB->get_records_sql($sql, $params);
        foreach ($filerecords as $filerecord) {
            $result[$filerecord->pathnamehash] = $fs->get_file_instance($filerecord);
        }
        return $result;
    }

    /**
     * Get the SQL fields needed to create stored_file instances.
     *
     * @param string $filesprefix table prefix for the files table
     * @param string $filesreferenceprefix table prefix for the files_reference table
     * @return string
     */
    private static function instance_sql_fields($filesprefix, $filesreferenceprefix) {
        // Note, these fieldnames MUST NOT overlap between the two tables,
        // else problems like MDL-33172 occur.
        $filefields = ['contenthash', 'pathnamehash', 'contextid', 'component', 'filearea',
            'itemid', 'filepath', 'filename', 'userid', 'filesize', 'mimetype', 'status', 'source',
            'author', 'license', 'timecreated', 'timemodified', 'sortorder', 'referencefileid', ];

        $referencefields = ['repositoryid' => 'repositoryid',
            'reference'    => 'reference',
            'lastsync'     => 'referencelastsync', ];

        // The id is specifically named to prevent overlaping between the two tables.
        $fields = [];
        $fields[] = $filesprefix . '.id AS id';
        foreach ($filefields as $field) {
            $fields[] = "{$filesprefix}.{$field}";
        }

        foreach ($referencefields as $field => $alias) {
            $fields[] = "{$filesreferenceprefix}.{$field} AS {$alias}";
        }

        return implode(', ', $fields);
    }

    /**
     * Get the column classes for a card of the given width at each breakpoint.
     *
     * @param int|null $renderwidth width in columns on medium screens and up
     * @return string CSS classes
     */
    public function normalise_render_width($renderwidth) {
        $renderwidth = $renderwidth ?? 4;
        $renderwidthsm = $renderwidth * 2 > 12 ? 12 : $renderwidth * 2;
        $renderwidthxs = $renderwidth * 4 > 12 ? 12 : $renderwidth * 4;
        return "col-$renderwidthxs col-sm-$renderwidthsm col-md-$renderwidth";
    }

    /**
     * Get the format options, with section options set to the course default resolved.
     *
     * @param int|section_info|stdClass|null $section
     * @return array
     */
    public function get_format_options($section = null) {
        $options = parent::get_format_options($section);

        if ($section !== null) {
            $courseformatoptions = $this->get_format_options();

            if ($options['sectionheading'] == self::SECTIONHEADING_COURSEDEFAULT) {
                $options['sectionheading'] = $courseformatoptions['sectionheading'];
            }

            if ($options['sectionlayout'] == self::SECTIONLAYOUT_COURSEDEFAULT) {
                $options['sectionlayout'] = $courseformatoptions['sectionlayout'];
            }
        }

        return $options;
    }

    /**
     * @var array|null The tags used for sorting on the course home page.
     */
    private $tactags = null;

    /**
     * Get the tags used for sorting on the course home page.
     *
     * @return array
     */
    public function get_tactags() {
        global $PAGE;

        if (isset($this->tactags)) {
            return $this->tactags;
        }

        $indexedtags = [];
        $id = 0;

        if (empty($this->get_sectionnum())) {
            foreach ($this->get_sections() as $section) {
                if (!$this->is_section_visible($section)) {
                    continue;
                }
                $tactags = $this->get_format_options($section);

                if (empty($tactags['tactags'])) {
                    continue;
                }

                $tactags = explode("\n", $tactags['tactags']);
                foreach ($tactags as $tactag) {
                    $tactag = trim($tactag);
                    if (empty($tactag)) {
                        continue;
                    }
                    if (!isset($indexedtags[$tactag])) {
                        $id++;
                        $indexedtags[$tactag] = (object)['id' => $id, 'label' => $tactag, 'sections' => [], 'cms' => []];
                    }
                    $indexedtags[$tactag]->sections[] = $section->section;
                }
            }
        }

        $modinfo = $this->get_modinfo();
        foreach ($this->get_cm_metadatas() as $metadata) {
            if (empty($metadata->get('tactags'))) {
                continue;
            }
            $cm = $modinfo->cms[$metadata->get('cmid')] ?? null;
            if (!$cm || !$cm->is_visible_on_course_page()) {
                continue;
            }

            $tactags = explode("\n", $metadata->get('tactags'));
            foreach ($tactags as $tactag) {
                $tactag = trim($tactag);
                if (empty($tactag)) {
                    continue;
                }
                if (!isset($indexedtags[$tactag])) {
                    $id++;
                    $indexedtags[$tactag] = (object)['id' => $id, 'label' => $tactag, 'sections' => [], 'cms' => []];
                }
                $indexedtags[$tactag]->cms[] = $metadata->get('cmid');
            }
        }

        $selected = optional_param('lozenge', null, PARAM_RAW);

        foreach ($indexedtags as $tactag) {
            $tactag->selected = $selected == $tactag->label;
            $link = $PAGE->url;
            $link->param('lozenge', $tactag->label);
            $tactag->link = $link->out();
        }

        ksort($indexedtags);

        $this->tactags = array_values($indexedtags);

        return $this->tactags;
    }

    /**
     * Options for choosing a Font Awesome icon.
     *
     * @return array
     * @throws coding_exception
     */
    public static function get_fontawesome_icon_options(): array {
        $fa = icon_system::instance();
        $iconmap = $fa->get_icon_name_map();
        $options[0] = '';
        foreach ($iconmap as $key => $value) {
            $options[$key] = "$key ($value)";
        }
        return $options;
    }
}

/**
 * Implements callback inplace_editable() allowing to edit values in-place.
 *
 * @param string $itemtype
 * @param int $itemid
 * @param mixed $newvalue
 * @return inplace_editable
 */
function format_topicsactivitycards_inplace_editable($itemtype, $itemid, $newvalue) {
    global $DB, $CFG;
    require_once($CFG->dirroot . '/course/lib.php');
    if ($itemtype === 'sectionname' || $itemtype === 'sectionnamenl') {
        $section = $DB->get_record_sql(
            'SELECT s.* FROM {course_sections} s JOIN {course} c ON s.course = c.id WHERE s.id = ? AND c.format = ?',
            [$itemid, 'topicsactivitycards'],
            MUST_EXIST
        );
        return course_get_format($section->course)->inplace_editable_update_section_name($section, $itemtype, $newvalue);
    }
}

/**
 * File manager options for card images.
 *
 * @return array
 */
function format_topicsactivitycards_cardbackgroundimage_filemanageroptions() {
    global $COURSE;
    return [
        'maxbytes' => $COURSE->maxbytes,
        'subdirs' => 1,
        'accepted_types' => 'image',
        'maxfiles' => 1,
    ];
}

/**
 * Whether the card settings should be shown on the edit form of an activity in the given section.
 *
 * @param stdClass $course
 * @param int|stdClass $section
 * @return bool
 */
function format_topicsactivitycards_showcoursemoduleelements($course, $section) {
    if ($course->format !== 'topicsactivitycards') {
        return false;
    }

    $courseformat = course_get_format($course);
    $sectionoptions = $courseformat->get_format_options((int)$section);
    if ($sectionoptions['sectionlayout'] != format_topicsactivitycards::SECTIONLAYOUT_CARDS) {
        return false;
    }

    return true;
}

/**
 * Inject the competencies elements into all moodle module settings forms.
 *
 * @param moodleform $formwrapper The moodle quickforms wrapper object.
 * @param MoodleQuickForm $form The actual form object (required to modify the form).
 */
function format_topicsactivitycards_coursemodule_standard_elements($formwrapper, $form) {
    global $SITE;

    if (!format_topicsactivitycards_showcoursemoduleelements($formwrapper->get_course(), $formwrapper->get_section())) {
        return;
    }

    if ($cm = $formwrapper->get_coursemodule()) {
        $cmid = $cm->id;
        $metadata = metadata::get_record(['cmid' => $cmid]);
    }

    if (empty($metadata)) {
        $metadata = new metadata();
    }

    $form->addElement('header', 'format_topicsactivitycards', get_string('pluginname', 'format_topicsactivitycards'));

    $form->addElement('textarea', 'tactags', get_string('tactags', 'format_topicsactivitycards'), ['rows' => 5, 'cols' => 20]);
    $form->setType('tactags', PARAM_NOTAGS);

    $form->addElement('duration', 'tacduration', get_string('duration', 'format_topicsactivitycards'));
    $form->setDefault('tacduration', 0);
    $form->setType('tacduration', PARAM_INT);

    $options = range(1, 12);
    $options = array_combine($options, $options);
    $form->addElement('select', 'renderwidth', get_string('renderwidth', 'format_topicsactivitycards'), $options);
    $form->setType('renderwidth', PARAM_INT);
    $form->setDefault('renderwidth', 4);

    $form->addElement('text', 'additionalcssclasses', get_string('additionalcssclasses', 'format_topicsactivitycards'));
    $form->setType('additionalcssclasses', PARAM_TEXT);

    $form->addElement('advcheckbox', 'overlaycardimage', '', get_string('overlaycardimage', 'format_topicsactivitycards'));

    $form->addElement(
        'advcheckbox',
        'cleanandtruncatedescription',
        '',
        get_string('cleanandtruncatedescription', 'format_topicsactivitycards')
    );

    $form->addElement(
        'filemanager',
        'cardbackgroundimage_filemanager',
        get_string('cardimage', 'format_topicsactivitycards'),
        '',
        format_topicsactivitycards_cardbackgroundimage_filemanageroptions()
    );

    $form->addElement(
        'autocomplete',
        'fontawesomeicon',
        get_string('icon', 'format_topicsactivitycards'),
        format_topicsactivitycards::get_fontawesome_icon_options()
    );

    $form->addElement('select', 'viewbutton', get_string('viewbutton', 'format_topicsactivitycards'), [
        \format_topicsactivitycards::VIEWBUTTON_COURSEDEFAULT =>
            get_string('viewbutton_coursedefault', 'format_topicsactivitycards'),
        \format_topicsactivitycards::VIEWBUTTON_ACTIVITYNAME => get_string('viewbutton_activityname', 'format_topicsactivitycards'),
        \format_topicsactivitycards::VIEWBUTTON_BUTTON => get_string('viewbutton_button', 'format_topicsactivitycards'),
    ]);
    $form->setType('viewbutton', PARAM_INT);
    $form->setDefault('viewbutton', \format_topicsactivitycards::VIEWBUTTON_COURSEDEFAULT);

    $values = $metadata->to_record();
    $values = file_prepare_standard_filemanager(
        $values,
        'cardbackgroundimage',
        format_topicsactivitycards_cardbackgroundimage_filemanageroptions(),
        $formwrapper->get_context(),
        'format_topicsactivitycards',
        'cardbackgroundimage',
        0
    );

    $editoroptions = ['maxfiles' => EDITOR_UNLIMITED_FILES,
        'maxbytes' => $SITE->maxbytes, 'context' => $formwrapper->get_context(), ];
    $form->addElement(
        'editor',
        'activitydescription_editor',
        get_string('activitydescription', 'format_topicsactivitycards'),
        null,
        $editoroptions
    );
    $form->setType('activitydescription_editor', PARAM_CLEANHTML);

    $values = file_prepare_standard_editor(
        $values,
        'activitydescription',
        $editoroptions,
        $formwrapper->get_context(),
        'format_topicsactivitycards',
        'activitydescription',
        0
    );

    $form->addElement('editor', 'cardfooter_editor', get_string('cardfooter', 'format_topicsactivitycards'), null, $editoroptions);
    $form->setType('cardfooter_editor', PARAM_CLEANHTML);

    $values = file_prepare_standard_editor(
        $values,
        'cardfooter',
        $editoroptions,
        $formwrapper->get_context(),
        'format_topicsactivitycards',
        'cardfooter',
        0
    );

    $values->tacduration = $values->duration;
    unset($values->duration);

    $form->setDefaults((array)$values);
}

/**
 * Save the card settings when an activity is saved.
 *
 * @param stdClass $data data from the module form
 * @param stdClass $course
 * @return stdClass
 */
function format_topicsactivitycards_coursemodule_edit_post_actions($data, $course) {
    global $SITE;

    if (!isset($data->section) || !format_topicsactivitycards_showcoursemoduleelements($course, $data->section)) {
        return $data;
    }

    // Only save the card settings when they came from the activity edit form, not when an activity is created or
    // updated some other way, such as by a web service or backup and restore.
    if (!isset($data->activitydescription_editor, $data->cardfooter_editor)) {
        return $data;
    }

    $context = context_module::instance($data->coursemodule);

    $editoroptions = ['maxfiles' => EDITOR_UNLIMITED_FILES,
        'maxbytes' => $SITE->maxbytes, 'context' => $context, ];
    $data = file_postupdate_standard_editor(
        $data,
        'activitydescription',
        $editoroptions,
        $context,
        'format_topicsactivitycards',
        'activitydescription',
        0
    );
    $data = file_postupdate_standard_editor(
        $data,
        'cardfooter',
        $editoroptions,
        $context,
        'format_topicsactivitycards',
        'cardfooter',
        0
    );

    $metadata = metadata::get_record(['cmid' => $data->coursemodule]);

    if (!$metadata) {
        $metadata = new metadata();
        $metadata->set('cmid', $data->coursemodule);
    }

    $metadata->set('duration', $data->tacduration);
    $metadata->set('renderwidth', $data->renderwidth);
    $metadata->set('cleanandtruncatedescription', $data->cleanandtruncatedescription);
    $metadata->set('overlaycardimage', $data->overlaycardimage);
    $metadata->set('activitydescription', $data->activitydescription);
    $metadata->set('activitydescriptionformat', $data->activitydescriptionformat);
    $metadata->set('cardfooter', $data->cardfooter);
    $metadata->set('cardfooterformat', $data->cardfooterformat);
    $metadata->set('additionalcssclasses', $data->additionalcssclasses);
    $metadata->set('tactags', $data->tactags);
    $metadata->set('fontawesomeicon', $data->fontawesomeicon ?? '');
    $metadata->set('viewbutton', $data->viewbutton ?? \format_topicsactivitycards::VIEWBUTTON_COURSEDEFAULT);

    if (empty($metadata->get('id'))) {
        $metadata->save();
    } else {
        $metadata->update();
    }
    file_postupdate_standard_filemanager(
        $data,
        'cardbackgroundimage',
        format_topicsactivitycards_cardbackgroundimage_filemanageroptions(),
        $context,
        'format_topicsactivitycards',
        'cardbackgroundimage',
        0
    );

    return $data;
}

/**
 * Validate the card settings on the activity edit form.
 *
 * @param moodleform_mod $formwrapper
 * @param array $data
 * @return array errors indexed by element name
 */
function format_topicsactivitycards_coursemodule_validation($formwrapper, $data) {
    if (!format_topicsactivitycards_showcoursemoduleelements($formwrapper->get_course(), $formwrapper->get_section())) {
        return [];
    }

    $errors = [];

    if (!empty($data['additionalcssclasses'])) {
        foreach (explode(' ', $data['additionalcssclasses']) as $class) {
            if (empty(preg_match('/^-?[_a-zA-Z]+[_a-zA-Z0-9-]*$/', $class))) {
                $errors['additionalcssclasses'] = get_string('invalidcss', 'format_topicsactivitycards');
            }
        }
    }

    return $errors;
}

/**
 * Serve the files from the format file areas.
 *
 * @param stdClass $course
 * @param stdClass|null $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @return bool false if the file was not found, does not return if found
 */
function format_topicsactivitycards_pluginfile($course, $cm, context $context, $filearea, $args, $forcedownload) {
    $courseareas = ['sectioncardbackgroundimage', 'overridesectionsummary', 'tactagsheader'];
    $moduleareas = ['cardbackgroundimage', 'activitydescription', 'cardfooter'];

    if ($context->contextlevel == CONTEXT_COURSE && in_array($filearea, $courseareas)) {
        require_course_login($course, true);
    } else if ($context->contextlevel == CONTEXT_MODULE && in_array($filearea, $moduleareas)) {
        // As for activity descriptions in core: the files of an activity that is shown on the course page, even if it
        // is restricted, can be seen by anyone who can see the course page.
        require_course_login($course, true);
        $cminfo = get_fast_modinfo($course)->get_cm($cm->id);
        if (!$cminfo->uservisible && !$cminfo->is_visible_on_course_page()) {
            require_course_login($course, true, $cminfo);
        }
    } else {
        return false;
    }

    $itemid = array_shift($args); // Ignore revision - designed to prevent caching problems only...

    $relativepath = implode('/', $args);
    $fullpath = "/{$context->id}/format_topicsactivitycards/$filearea/$itemid/$relativepath";
    $fs = get_file_storage();
    if (!($file = $fs->get_file_by_hash(sha1($fullpath))) || $file->is_directory()) {
        return false;
    }

    // Force download.
    send_stored_file($file, 0, 0, true);
}

/**
 * Map the icons used by this plugin to Font Awesome icons.
 *
 * @return array
 */
function format_topicsactivitycards_get_fontawesome_icon_map() {
    return [
        'format_topicsactivitycards:i/fullscreen' => 'fa-expand',
    ];
}
