@format @format_topicsactivitycards @mod_scorm @javascript
Feature: SCORM packages can go full-screen automatically
  In order to give learners an immersive SCORM experience
  As a teacher
  I need the SCORM player to go full-screen when a learner first interacts with the package

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | 1        | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname | format              | autofullscreenscorm |
      | Course 1 | C1        | topicsactivitycards | 1                   |
      | Course 2 | C2        | topicsactivitycards | 0                   |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |
      | student1 | C2     | student |
    And the following "activities" exist:
      | activity | course | name     | packagefilepath                                          |
      | scorm    | C1     | SCORM C1 | mod/scorm/tests/packages/RuntimeMinimumCalls_SCORM12.zip |
      | scorm    | C2     | SCORM C2 | mod/scorm/tests/packages/RuntimeMinimumCalls_SCORM12.zip |

  Scenario: Interacting with the SCORM package makes the player full-screen when enabled
    Given I am on the "SCORM C1" "scorm activity" page logged in as student1
    And I press "Enter"
    And ".navbar" "css_element" should be visible
    When I switch to "scorm_object" iframe
    And I click on "Play of the game" "text"
    And I switch to the main frame
    Then ".navbar" "css_element" should not be visible

  Scenario: Interacting with the SCORM package does nothing when disabled
    Given I am on the "SCORM C2" "scorm activity" page logged in as student1
    And I press "Enter"
    When I switch to "scorm_object" iframe
    And I click on "Play of the game" "text"
    And I switch to the main frame
    Then ".navbar" "css_element" should be visible
