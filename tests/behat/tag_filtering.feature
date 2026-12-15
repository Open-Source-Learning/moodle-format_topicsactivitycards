@format @format_topicsactivitycards @javascript
Feature: Learners can filter a course by tag
  In order to find what I need in a course
  As a learner
  I need to filter its sections and activities by tag

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | 1        | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname | format              | numsections | initsections | sectionheading | sectionlayout |
      | Course 1 | C1        | topicsactivitycards | 3           | 1            | 30             | 10            |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |
    And the following "activities" exist:
      | activity | course | section | name        | idnumber |
      | page     | C1     | 1       | Red page    | red      |
      | page     | C1     | 1       | Blue page   | blue     |
      | page     | C1     | 2       | Plain page  | plain    |
      | page     | C1     | 3       | Green page  | green    |
    And the following activity cards exist:
      | activity | tactags |
      | red      | Red     |
      | blue     | Blue    |
    And the following activity cards section options exist:
      | course | section | name          | tactags |
      | C1     | 1       | Colours       |         |
      | C1     | 2       | Plain things  |         |
      | C1     | 3       | Green section | Green   |

  Scenario: Choosing a tag shows only what has it, and choosing it again shows everything
    Given I am on the "Course 1" course page logged in as student1
    When I click on "Red" "link" in the ".tag_tag_lozenges" "css_element"
    Then I should see "Red page" in the "region-main" "region"
    And I should not see "Blue page" in the "region-main" "region"
    And I should not see "Plain page" in the "region-main" "region"
    And I should not see "Green page" in the "region-main" "region"
    When I click on "Red" "link" in the ".tag_tag_lozenges" "css_element"
    Then I should see "Red page" in the "region-main" "region"
    And I should see "Blue page" in the "region-main" "region"
    And I should see "Plain page" in the "region-main" "region"
    And I should see "Green page" in the "region-main" "region"

  Scenario: Choosing more tags adds what has them, and a section's tag shows all its activities
    Given I am on the "Course 1" course page logged in as student1
    When I click on "Red" "link" in the ".tag_tag_lozenges" "css_element"
    And I click on "Green" "link" in the ".tag_tag_lozenges" "css_element"
    Then I should see "Red page" in the "region-main" "region"
    And I should see "Green page" in the "region-main" "region"
    And I should not see "Blue page" in the "region-main" "region"
    And I should not see "Plain page" in the "region-main" "region"

  Scenario: Learners only see tags from activities they can see
    Given the following "activities" exist:
      | activity | course | section | name        | idnumber | visible |
      | page     | C1     | 1       | Secret page | secret   | 0       |
    And the following activity cards exist:
      | activity | tactags |
      | secret   | Secret  |
    When I am on the "Course 1" course page logged in as student1
    Then "Red" "link" should exist in the ".tag_tag_lozenges" "css_element"
    And "Secret" "link" should not exist in the ".tag_tag_lozenges" "css_element"
