@format @format_topicsactivitycards @format_topicsactivitycards_comparison @javascript
Feature: The course page looks the same on every supported Moodle version
  In order to keep sites' custom CSS working when they upgrade Moodle
  As a site administrator
  I need the format's layout and markup to stay the same

  # Run with the FORMAT_TOPICSACTIVITYCARDS_SCREENSHOT_DIR environment variable set to save screenshots and the
  # structure of the markup of each layout, to compare between Moodle versions. CI does this for every version it
  # tests, and uploads the results.

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                 |
      | pshah    | Priya     | Shah     | p.shah@example.com    |
      | slearner | Sam       | Learner  | s.learner@example.com |
    And the following "courses" exist:
      | fullname         | shortname | format              | numsections | initsections | sectionheading | sectionlayout | enablecompletion | showcompletionstate | showhomepageheadingascard | showfullscreen | summary                      |
      | Layouts compared | LAYOUTS   | topicsactivitycards | 4           | 1            | 20             | 10            | 1                | 1                   | 1                         | 1              | <p>Every layout at once.</p> |
    And the following "course enrolments" exist:
      | user     | course  | role           |
      | pshah    | LAYOUTS | editingteacher |
      | slearner | LAYOUTS | student        |
    And the following activity cards section options exist:
      | course  | section | name               | summary                       | image      | renderwidth | tactags | sectionheading     | sectionlayout | additionalcssclasses |
      | LAYOUTS | 1       | Linked card        | <p>Opens on its own page.</p> | welcome    | 4           | Linked  | linked card        | cards         | custom-linked        |
      | LAYOUTS | 2       | Card with cards    | <p>Activities as cards.</p>   | hazards    | 8           | Cards   | card with contents | cards         | custom-cards         |
      | LAYOUTS | 3       | Card with a list   | <p>Activities as a list.</p>  | evacuation | 6           | List    | card with contents | list          | custom-list          |
      | LAYOUTS | 4       | Heading with cards | <p>A heading, then cards.</p> |            | 12          | Heading | header             | cards         | custom-heading       |
    And the following "activities" exist:
      | activity | course  | section | name            | idnumber | intro                       | showdescription | completion |
      | page     | LAYOUTS | 1       | Linked activity | linked   | In the linked card section. | 1               | 1          |
      | page     | LAYOUTS | 2       | Image card      | image    | A card with an image.       | 1               | 1          |
      | page     | LAYOUTS | 2       | Icon card       | icon     | A card with an icon.        | 1               | 1          |
      | page     | LAYOUTS | 3       | Listed activity | listed   | Shown in a list.            | 1               | 1          |
      | page     | LAYOUTS | 4       | Button card     | button   | A card with a view button.  | 1               | 1          |
      | page     | LAYOUTS | 4       | Footer card     | footer   | A card with a footer.       | 1               | 1          |
    And the following activity cards exist:
      | activity | image     | duration | renderwidth | tactags | cardfooter         | fontawesomeicon | viewbutton     | activitydescription       | additionalcssclasses |
      | linked   | welcome   | 300      | 6           | Linked  |                    |                 | course default |                           |                      |
      | image    | equipment | 600      | 6           | Cards   | <p>A footer</p>    |                 | course default |                           | custom-image-card    |
      | icon     |           | 900      | 6           | Cards   |                    | core:i/report   | course default |                           | custom-icon-card     |
      | listed   |           | 0        | 12          | List    |                    |                 | course default |                           |                      |
      | button   | quiz      | 1200     | 4           | Heading |                    |                 | button         | <p>Shown on the card.</p> | custom-button-card   |
      | footer   |           | 60       | 4           | Heading | <p>Footer text</p> |                 | course default |                           | custom-footer-card   |
    And the site is named "Northfield College" for activity cards screenshots
    And I prepare the browser for activity cards screenshots

  Scenario: Compare the course pages a learner sees
    Given I am on the "Layouts compared" course page logged in as slearner
    Then I should see "Linked card"
    And I save an activity cards screenshot "compare-course-home" of "#page" "css_element"
    And I save the activity cards markup "compare-course-home" of "#region-main" "css_element"
    And I save the activity cards markup "compare-page-header" of "#page-header" "css_element"
    When I click on "Linked card" "link" in the "region-main" "region"
    Then I should see "Linked activity"
    And I save an activity cards screenshot "compare-section" of "#page" "css_element"
    And I save the activity cards markup "compare-section" of "#region-main" "css_element"
    When I am on the "Layouts compared" course page
    And I click on "Cards" "link" in the ".tag_tag_lozenges" "css_element"
    Then I should see "Image card"
    And I should not see "Listed activity" in the "region-main" "region"
    And I save an activity cards screenshot "compare-tag-filter" of "#page" "css_element"

  Scenario: Compare the course page a teacher edits
    Given I am on the "Layouts compared" course page logged in as pshah
    And I turn editing mode on
    Then I should see "Linked card"
    And I save an activity cards screenshot "compare-course-home-editing" of "#page" "css_element"
