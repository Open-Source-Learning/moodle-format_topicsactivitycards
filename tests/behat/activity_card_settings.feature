@format @format_topicsactivitycards
Feature: Teachers set up an activity's card in its settings
  In order to present an activity as a card
  As a teacher
  I need to save its card settings with the activity

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname | format              | numsections | initsections | sectionheading | sectionlayout |
      | Course 1 | C1        | topicsactivitycards | 1           | 1            | 30             | 10            |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity | course | section | name       | intro             |
      | page     | C1     | 1       | First page | The page's intro. |

  Scenario: Card settings saved with an activity are shown on its card
    Given I am on the "First page" "page activity editing" page logged in as teacher1
    When I set the following fields to these values:
      | Tags for sorting on course home (one per line) | Reading                    |
      | id_tacduration_number                          | 20                         |
      | id_tacduration_timeunit                        | minutes                    |
      | Width (out of 12)                              | 6                          |
      | Additional CSS classes                         | special-card               |
      | Override activity description                  | <p>Just for the card.</p>  |
      | Card footer                                    | <p>Takes a coffee break</p> |
    And I press "Save and return to course"
    Then ".special-card.col-md-6" "css_element" should exist
    And I should see "20 mins" in the ".special-card" "css_element"
    And I should see "Just for the card." in the ".special-card" "css_element"
    And I should see "Takes a coffee break" in the ".special-card" "css_element"
    And I should not see "The page's intro." in the ".special-card" "css_element"
    And "Reading" "link" should exist in the ".tag_tag_lozenges" "css_element"
    And I am on the "First page" "page activity editing" page
    And the following fields match these values:
      | Tags for sorting on course home (one per line) | Reading      |
      | Width (out of 12)                              | 6            |
      | Additional CSS classes                         | special-card |

  Scenario: Card settings are kept when an activity is saved without changing them
    Given I am on the "First page" "page activity editing" page logged in as teacher1
    And I set the field "Width (out of 12)" to "3"
    And I press "Save and return to course"
    When I am on the "First page" "page activity editing" page
    And I set the field "Name" to "Renamed page"
    And I press "Save and return to course"
    Then I should see "Renamed page"
    And I am on the "Renamed page" "page activity editing" page
    And the field "Width (out of 12)" matches value "3"
