@format @format_topicsactivitycards
Feature: Card images are only served to people who can see them
  In order to keep course content private
  As a teacher
  I need card images to only be available to people who can see the activity or course

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
      | student1 | Student   | 1        | student1@example.com |
      | student2 | Student   | 2        | student2@example.com |
    And the following "courses" exist:
      | fullname | shortname | format              | sectionlayout | numsections | initsections |
      | Course 1 | C1        | topicsactivitycards | 10            | 1           | 1            |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity | course | section | name         | idnumber | visible |
      | page     | C1     | 1       | Visible page | page1    | 1       |
      | page     | C1     | 1       | Hidden page  | page2    | 0       |
    And the following activity cards exist:
      | activity | image   |
      | page1    | welcome |
      | page2    | hazards |
    And the following activity cards section options exist:
      | course | section | image      |
      | C1     | 1       | evacuation |

  Scenario: A student can get the card images of the course and activities they can see
    Given I log in as "student1"
    When I visit the card image of the activity "page1"
    Then I should be sent the card image
    And I visit the card image of section "1" of "C1"
    And I should be sent the card image

  Scenario: A student cannot get the card image of a hidden activity
    Given I log in as "student1"
    When I visit the card image of the activity "page2"
    Then I should not be sent the card image

  Scenario: A teacher can get the card image of a hidden activity
    Given I log in as "teacher1"
    When I visit the card image of the activity "page2"
    Then I should be sent the card image

  Scenario: Someone who is not enrolled cannot get the card images
    Given I log in as "student2"
    When I visit the card image of the activity "page1"
    Then I should not be sent the card image
    And I visit the card image of section "1" of "C1"
    And I should not be sent the card image

  Scenario: A visitor who is not logged in cannot get the card images
    When I visit the card image of the activity "page1"
    Then I should not be sent the card image
    And I visit the card image of section "1" of "C1"
    And I should not be sent the card image
