@format @format_topicsactivitycards
Feature: Sections and activities are laid out as cards
  In order to present a course attractively
  As a teacher
  I need to choose how each section and its activities are laid out

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
      | student1 | Student   | 1        | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname | format              | numsections | initsections | sectionheading | sectionlayout |
      | Course 1 | C1        | topicsactivitycards | 3           | 1            | 20             | 10            |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity | course | section | name           | idnumber | intro                    |
      | page     | C1     | 0       | Announcement   | page0    | In the general section   |
      | page     | C1     | 1       | First page     | page1    | The first page's intro   |
      | page     | C1     | 1       | Second page    | page2    | The second page's intro  |
      | page     | C1     | 2       | Third page     | page3    | The third page's intro   |
      | page     | C1     | 3       | Fourth page    | page4    | The fourth page's intro  |

  Scenario: A section shown as a linked card opens on its own page
    Given I am on the "Course 1" course page logged in as student1
    Then "#section-1.sectionheadinglinkedcard" "css_element" should exist
    And I should see "Activities: 2" in the "#section-1" "css_element"
    And I should not see "First page" in the "region-main" "region"
    When I click on "Section 1" "link" in the "region-main" "region"
    Then I should see "First page" in the "region-main" "region"
    And I should see "Second page" in the "region-main" "region"
    And I should not see "Third page" in the "region-main" "region"
    And "Back to course" "link" should exist

  Scenario: A section shown as a card with its activities lists them on the course page
    Given the following activity cards section options exist:
      | course | section | sectionheading     |
      | C1     | 1       | card with contents |
    When I am on the "Course 1" course page logged in as student1
    Then "#section-1.sectionheadinglinkedcard" "css_element" should not exist
    And "#section-1.tac-container" "css_element" should exist
    And I should see "First page" in the "#section-1" "css_element"
    And I should not see "Third page" in the "region-main" "region"

  Scenario: A section shown as a heading lists its activities across the page
    Given the following activity cards section options exist:
      | course | section | sectionheading |
      | C1     | 1       | header         |
    When I am on the "Course 1" course page logged in as student1
    Then "#section-1.tac-container" "css_element" should not exist
    And I should see "First page" in the "#section-1" "css_element"

  Scenario: Activities can be shown as cards or as a list
    Given the following activity cards section options exist:
      | course | section | sectionheading     | sectionlayout |
      | C1     | 1       | card with contents | cards         |
      | C1     | 2       | card with contents | list          |
    When I am on the "Course 1" course page logged in as student1
    Then "#section-1 .activity-inner-wrapper" "css_element" should exist
    And "#section-1.layoutcards" "css_element" should exist
    And "#section-2 .activity-inner-wrapper" "css_element" should not exist
    And "#section-2.layoutcards" "css_element" should not exist
    And I should see "Third page" in the "#section-2" "css_element"

  Scenario: A section card's width, classes, title and description can be set
    Given the following activity cards section options exist:
      | course | section | name          | summary                     | renderwidth | additionalcssclasses | hidetitle |
      | C1     | 1       | Introduction  | <p>Start here.</p>          | 6           | intro-card           | 0         |
      | C1     | 2       | Hidden title  | <p>No title on this one.</p> | 3           |                      | 1         |
    When I am on the "Course 1" course page logged in as student1
    Then "#section-1.col-md-6.col-sm-12.col-12.intro-card" "css_element" should exist
    And I should see "Start here." in the "#section-1" "css_element"
    And "#section-2.col-md-3.col-sm-6.col-12" "css_element" should exist
    And I should see "No title on this one." in the "#section-2" "css_element"

  @javascript
  Scenario: A section's title can be hidden from learners
    Given the following activity cards section options exist:
      | course | section | name         | summary                      | hidetitle |
      | C1     | 1       | Shown title  | <p>This one has a title.</p> | 0         |
      | C1     | 2       | Hidden title | <p>No title on this one.</p> | 1         |
    When I am on the "Course 1" course page logged in as student1
    Then I should see "Shown title" in the "#section-1" "css_element"
    And I should see "No title on this one." in the "#section-2" "css_element"
    And I should not see "Hidden title" in the "#section-2" "css_element"

  Scenario: A section card can show a different description
    Given the following activity cards section options exist:
      | course | section | summary                               |
      | C1     | 1       | <p>The section's own description.</p> |
    And I log in as "teacher1"
    And I am on "Course 1" course homepage with editing mode on
    And I edit the section "1"
    And I set the field "Override section summary" to "<p>Shown on the card instead.</p>"
    And I press "Save changes"
    When I am on the "Course 1" course page logged in as student1
    Then I should see "Shown on the card instead." in the "#section-1" "css_element"
    And I should not see "The section's own description." in the "#section-1" "css_element"

  Scenario: A section card can show a shortened description
    Given the following activity cards section options exist:
      | course | section | summary                                                                                                                                                                                                                                                                                                         | cleanandtruncatedescription |
      | C1     | 1       | <p><strong>Long</strong> description that goes on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and on and the end.</p> | 1                           |
    When I am on the "Course 1" course page logged in as student1
    Then I should see "Long description that goes on" in the "#section-1" "css_element"
    And I should not see "and the end." in the "#section-1" "css_element"
    And "#section-1 strong" "css_element" should not exist

  Scenario: An activity card shows its duration, footer, width, classes and description
    Given the following activity cards section options exist:
      | course | section | sectionheading     |
      | C1     | 1       | card with contents |
    And the following activity cards exist:
      | activity | duration | renderwidth | additionalcssclasses | cardfooter           | activitydescription           | fontawesomeicon |
      | page1    | 5400     | 6           | featured-card        | <p>A short read</p>  | <p>Shown on the card.</p>     | core:i/report   |
    When I am on the "Course 1" course page logged in as student1
    Then ".featured-card.col-md-6" "css_element" should exist
    And I should see "1 hour 30 mins" in the ".featured-card" "css_element"
    And I should see "A short read" in the ".featured-card" "css_element"
    And I should see "Shown on the card." in the ".featured-card" "css_element"
    And I should not see "The first page's intro" in the ".featured-card" "css_element"

  Scenario: Activity cards can show a view button in place of the activity's name
    Given the following activity cards section options exist:
      | course | section | sectionheading     |
      | C1     | 1       | card with contents |
    And the following activity cards exist:
      | activity | viewbutton    |
      | page1    | button        |
      | page2    | activity name |
    When I am on the "Course 1" course page logged in as student1
    Then "View" "link" should exist in the "First page" "activity"
    And "View" "link" should not exist in the "Second page" "activity"

  Scenario: The course home page can show the course as a card with the learner's progress
    Given the following "courses" exist:
      | fullname | shortname | format              | summary                  | enablecompletion | showhomepageheadingascard | showcompletionstate |
      | Course 2 | C2        | topicsactivitycards | About this course.       | 1                | 1                         | 1                   |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C2     | student |
    When I am on the "Course 2" course page logged in as student1
    Then I should see "Course 2" in the "#page-header .shadow h1" "css_element"
    And "#course-info" "css_element" should exist
    And I should see "About this course." in the "#course-info" "css_element"
    And I should see "0%" in the "#page-header" "css_element"

  Scenario: The full-screen toggle can be added to the course page
    Given the following "courses" exist:
      | fullname | shortname | format              | showfullscreen |
      | Course 2 | C2        | topicsactivitycards | 1              |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C2     | student |
    When I am on the "Course 2" course page logged in as student1
    Then "Toggle full-screen" "button" should exist
    And I am on the "Course 1" course page
    And "Toggle full-screen" "button" should not exist
