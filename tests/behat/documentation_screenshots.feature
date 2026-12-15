@format @format_topicsactivitycards @format_topicsactivitycards_screenshots @javascript
Feature: Walk through the activity cards course format
  In order to document how the activity cards format is used
  As a teacher
  I need to lay out a course as cards and see it as a learner does

  # This feature doubles as the source of the screenshots in the documentation. To regenerate them, run it with the
  # FORMAT_TOPICSACTIVITYCARDS_SCREENSHOT_DIR environment variable set to the folder the images should be saved in.
  # Without the variable it runs as a normal test and no images are saved.

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                 |
      | pshah    | Priya     | Shah     | p.shah@example.com    |
      | slearner | Sam       | Learner  | s.learner@example.com |
    And the following "courses" exist:
      | fullname              | shortname | format              | numsections | initsections | sectionlayout | sectionheading | enablecompletion | showcompletionstate |
      | Fire Safety Induction | FIRE      | topicsactivitycards | 4           | 1            | 10            | 20             | 1                | 1                   |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | pshah    | FIRE   | editingteacher |
      | slearner | FIRE   | student        |
    And the following activity cards section options exist:
      | course | section | name                 | summary                                                                          | image       | renderwidth | tactags    |
      | FIRE   | 0       | Welcome              | <p>Everyone at Northfield College completes this course in their first week.</p> | certificate | 4           |            |
      | FIRE   | 1       | Getting started      | <p>What the course covers and how long it takes.</p>                             | welcome     | 4           | Essential  |
      | FIRE   | 2       | Know the risks       | <p>Spot the hazards in your workplace before they become fires.</p>              | hazards     | 4           | Essential  |
      | FIRE   | 3       | In an emergency      | <p>What to do, and where to go, when the alarm sounds.</p>                       | evacuation  | 6           | Practical  |
      | FIRE   | 4       | Check your knowledge | <p>Take the quiz and download your certificate.</p>                              | quiz        | 6           | Assessment |
    And the following "activities" exist:
      | activity | course | section | name                        | idnumber   | intro                                                         | showdescription | completion | completionview |
      | page     | FIRE   | 1       | How this course works       | howitworks | Four short sections, about an hour in total.                  | 1               | 2          | 1              |
      | page     | FIRE   | 1       | Our fire safety policy      | policy     | The policy every member of staff signs.                       | 1               | 2          | 1              |
      | page     | FIRE   | 2       | Common causes of fire       | causes     | The five things that start most workplace fires.              | 1               | 2          | 1              |
      | page     | FIRE   | 2       | Spotting hazards            | hazards    | A walk round an office, a kitchen and a workshop.             | 1               | 2          | 1              |
      | page     | FIRE   | 2       | Keeping escape routes clear | routes     | Why fire doors must never be propped open.                    | 1               | 2          | 1              |
      | page     | FIRE   | 3       | Raising the alarm           | alarm      | How to raise the alarm, and who to call.                      | 1               | 2          | 1              |
      | page     | FIRE   | 3       | Evacuation routes           | evacuate   | Find your nearest exit and assembly point.                    | 1               | 2          | 1              |
      | page     | FIRE   | 3       | Using a fire extinguisher   | extinguish | Which extinguisher to use on which fire, and when not to try. | 1               | 2          | 1              |
      | quiz     | FIRE   | 4       | Fire safety quiz            | quiz       | Ten questions. You need eight to pass.                        | 1               | 2          | 1              |
      | page     | FIRE   | 4       | Your certificate            | cert       | Download your certificate once you've passed the quiz.        | 1               | 2          | 1              |
    And the following activity cards exist:
      | activity   | image       | duration | renderwidth | tactags    | cardfooter                                     | fontawesomeicon |
      | howitworks | welcome     | 300      | 6           | Essential  | <p>5 minute read</p>                           |                 |
      | policy     |             | 600      | 6           | Essential  | <p>PDF to download and keep</p>                | core:i/report   |
      | causes     | hazards     | 600      | 4           | Essential  | <p>Video and transcript</p>                    |                 |
      | hazards    | welcome     | 900      | 4           | Practical  | <p>Interactive</p>                             |                 |
      | routes     | evacuation  | 300      | 4           | Essential  | <p>Short read</p>                              |                 |
      | alarm      | equipment   | 300      | 4           | Essential  | <p>Short read</p>                              |                 |
      | evacuate   | evacuation  | 600      | 4           | Practical  | <p>Includes a map of each building</p>         |                 |
      | extinguish | equipment   | 1200     | 4           | Practical  | <p>Video, with a practical session to book</p> |                 |
      | quiz       | quiz        | 900      | 6           | Assessment | <p>Ten questions</p>                           |                 |
      | cert       | certificate | 60       | 6           | Assessment | <p>PDF</p>                                     |                 |
    And the site is named "Northfield College" for activity cards screenshots
    And I prepare the browser for activity cards screenshots

  Scenario: Lay out a course as cards and use it as a learner
    # The course home page, with each section as a card.
    Given I am on the "Fire Safety Induction" course page logged in as slearner
    Then I should see "Know the risks"
    And I should see "In an emergency"
    And I save an activity cards screenshot "course-home" of "#region-main" "css_element"

    # A section, with each activity as a card.
    When I click on "Know the risks" "link" in the "region-main" "region"
    Then I should see "Spotting hazards"
    And I should see "Interactive"
    And I save an activity cards screenshot "section" of "#region-main" "css_element"

    # Filtering by tag.
    When I click on "Practical" "link" in the ".tag_tag_lozenges" "css_element"
    And I save an activity cards screenshot "tags" of "#region-main" "css_element"
    Then I should see "Spotting hazards"
    And I should not see "Common causes of fire" in the "region-main" "region"

    # A section with a card that has an icon rather than an image.
    When I am on the "Fire Safety Induction" course page
    And I click on "Getting started" "link" in the "region-main" "region"
    Then I should see "Our fire safety policy"
    And I save an activity cards screenshot "icon-card" of "#region-main" "css_element"

  Scenario: Set up a course, its sections and its activities as cards
    # The course settings.
    Given I am on the "Fire Safety Induction" "course editing" page logged in as pshah
    And I expand all fieldsets
    Then I should see "Width of course page"
    And I save an activity cards screenshot "course-settings" of "#id_courseformathdr" "css_element"

    # A section's settings.
    When I am on "Fire Safety Induction" course homepage with editing mode on
    And I edit the section "2"
    And I expand all fieldsets
    Then I should see "Section activities layout"
    And I save an activity cards screenshot "section-settings" of "#region-main form" "css_element"

    # An activity's card settings.
    When I am on the "Spotting hazards" "page activity editing" page
    And I expand all fieldsets
    Then I should see "Width (out of 12)"
    And I save an activity cards screenshot "activity-settings" of "#id_format_topicsactivitycards" "css_element"

  Scenario: Choose other layouts for sections and their activities
    Given the following "courses" exist:
      | fullname             | shortname | format              | numsections | initsections | sectionlayout | sectionheading | enablecompletion | showcompletionstate | showhomepageheadingascard | summary                                                |
      | Fire Warden Training | WARDEN    | topicsactivitycards | 3           | 1            | 10            | 30             | 1                | 1                   | 1                         | <p>For staff who have volunteered as fire wardens.</p> |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | pshah    | WARDEN | editingteacher |
      | slearner | WARDEN | student        |
    And the following activity cards section options exist:
      | course | section | name                  | summary                                                      | image      | renderwidth | sectionheading     | sectionlayout |
      | WARDEN | 1       | Your role as a warden | <p>What wardens do, from weekly checks to the all-clear.</p> | evacuation | 12          | card with contents | cards         |
      | WARDEN | 2       | Checklists            | <p>Print these and keep them by your desk.</p>               | equipment  | 6           | card with contents | list          |
      | WARDEN | 3       | Drills                | <p>How we practise, and how often.</p>                       |            | 12          | header             | cards         |
    And the following "activities" exist:
      | activity | course | section | name              | idnumber | intro                                                   | showdescription | completion | completionview |
      | page     | WARDEN | 1       | Before a fire     | before   | Weekly checks of your area.                             | 1               | 2          | 1              |
      | page     | WARDEN | 1       | During a fire     | during   | Sweeping your area and reporting to the assembly point. | 1               | 2          | 1              |
      | page     | WARDEN | 1       | After a fire      | after    | Who to tell, and what to write down.                    | 1               | 2          | 1              |
      | page     | WARDEN | 2       | Daily checklist   | daily    | Five things to check every morning.                     | 1               | 2          | 1              |
      | page     | WARDEN | 2       | Monthly checklist | monthly  | Extinguishers, signs and fire doors.                    | 1               | 2          | 1              |
      | page     | WARDEN | 3       | Planning a drill  | plan     | Choosing a time, and telling the right people.          | 1               | 2          | 1              |
      | page     | WARDEN | 3       | Running a drill   | run      | Timing the evacuation and checking everyone is out.     | 1               | 2          | 1              |
    And the following activity cards exist:
      | activity | image       | duration | renderwidth | cardfooter                 | viewbutton    | activitydescription                                  |
      | before   | hazards     | 600      | 4           | <p>Short read</p>          | button        |                                                      |
      | during   | evacuation  | 900      | 4           | <p>Video and map</p>       | button        |                                                      |
      | after    | certificate | 300      | 4           | <p>Short read</p>          | button        |                                                      |
      | plan     | quiz        | 1200     | 6           | <p>Includes a template</p> | activity name | <p>Everything you need to plan your first drill.</p> |
      | run      | equipment   | 1800     | 6           | <p>Practical</p>           | activity name |                                                      |
    And I am on the "Fire Warden Training" course page logged in as slearner
    # The course shown as a card at the top of the page, with the learner's progress.
    Then I should see "About this course"
    And I save an activity cards screenshot "heading-card" of "#page-header" "css_element"
    # A section shown as a card with its activities, each with a view button.
    And I should see "During a fire" in the "#section-1" "css_element"
    And I save an activity cards screenshot "card-with-activities" of "#section-1" "css_element"
    # A section shown as a card with its activities in a list.
    And I should see "Daily checklist" in the "#section-2" "css_element"
    And I save an activity cards screenshot "list-layout" of "#section-2" "css_element"
    # A section shown as a heading, with its activities as cards across the page.
    And I should see "Planning a drill" in the "#section-3" "css_element"
    And I save an activity cards screenshot "heading-layout" of "#section-3" "css_element"
    # The same course being edited.
    When I am on the "Fire Warden Training" course page logged in as pshah
    And I turn editing mode on
    Then I should see "Your role as a warden"
    And I save an activity cards screenshot "editing" of "#region-main" "css_element"

  Scenario: Show SCORM packages full-screen
    Given the following "courses" exist:
      | fullname              | shortname | format              | showfullscreen | autofullscreenscorm |
      | Fire Safety Refresher | REFRESH   | topicsactivitycards | 1              | 1                   |
    And the following "course enrolments" exist:
      | user     | course  | role    |
      | slearner | REFRESH | student |
    And the following "activities" exist:
      | activity | course  | name                  | packagefilepath                                          |
      | scorm    | REFRESH | Interactive refresher | mod/scorm/tests/packages/RuntimeMinimumCalls_SCORM12.zip |
    When I am on the "Interactive refresher" "scorm activity" page logged in as slearner
    And I press "Enter"
    Then "Toggle full-screen" "button" should exist
    And I save an activity cards screenshot "scorm" of "#page" "css_element"

  Scenario: Show every layout on one course page
    Given the following "courses" exist:
      | fullname        | shortname | format              | numsections | initsections | sectionlayout | sectionheading | enablecompletion | showcompletionstate |
      | Staff induction | INDUCT    | topicsactivitycards | 4           | 1            | 10            | 20             | 1                | 1                   |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | slearner | INDUCT | student |
    And the following activity cards section options exist:
      | course | section | name              | summary                                            | image       | renderwidth | tactags   | sectionheading     | sectionlayout |
      | INDUCT | 0       | Before you start  | <p>Two things to do before your first day.</p>     | certificate | 4           |           | card with contents | list          |
      | INDUCT | 1       | Fire safety       | <p>Spot the hazards and know where to go.</p>      | hazards     | 4           | Essential | linked card        | cards         |
      | INDUCT | 2       | Health and safety | <p>Looking after yourself and your colleagues.</p> | welcome     | 4           | Essential | linked card        | cards         |
      | INDUCT | 3       | Your first week   | <p>Everything you need for your first week.</p>    |             | 12          | Practical | card with contents | cards         |
      | INDUCT | 4       | Meet the team     | <p>Who's who, and how to get in touch.</p>         |             | 12          | Practical | header             | cards         |
    And the following "activities" exist:
      | activity | course | section | name                  | idnumber | intro                                          | showdescription | completion | completionview |
      | page     | INDUCT | 0       | Sign your contract    | contract | Sign and return it to HR.                      | 1               | 2          | 1              |
      | page     | INDUCT | 0       | Set up your account   | account  | Choose a password and set up two-step login.   | 1               | 2          | 1              |
      | page     | INDUCT | 1       | Raising the alarm     | ialarm   | How to raise the alarm, and who to call.       | 1               | 2          | 1              |
      | page     | INDUCT | 2       | Working at a desk     | desk     | Setting up your chair and screen.              | 1               | 2          | 1              |
      | page     | INDUCT | 3       | Welcome from the head | welcome  | A short video from our head of college.        | 1               | 2          | 1              |
      | page     | INDUCT | 3       | Staff handbook        | handbook | Our policies, in one place.                    | 1               | 2          | 1              |
      | quiz     | INDUCT | 3       | Induction quiz        | iquiz    | Ten questions on your first week.              | 1               | 2          | 1              |
      | page     | INDUCT | 4       | Your line manager     | manager  | Book your first one-to-one.                    | 1               | 2          | 1              |
      | page     | INDUCT | 4       | IT and facilities     | it       | Where to go for help with equipment and rooms. | 1               | 2          | 1              |
    And the following activity cards exist:
      | activity | image      | duration | renderwidth | cardfooter           | viewbutton    | fontawesomeicon |
      | welcome  | welcome    | 300      | 4           | <p>Video</p>         | button        |                 |
      | handbook |            | 1200     | 4           | <p>PDF to keep</p>   | button        | core:i/report   |
      | iquiz    | quiz       | 900      | 4           | <p>Ten questions</p> | button        |                 |
      | manager  | equipment  | 600      | 6           | <p>Book online</p>   | activity name |                 |
      | it       | evacuation | 300      | 6           | <p>Short read</p>    | activity name |                 |
    When I am on the "Staff induction" course page logged in as slearner
    Then I should see "Sign your contract"
    And I should see "Staff handbook"
    And I should see "IT and facilities"
    And I save an activity cards screenshot "every-layout" of "#region-main" "css_element"
