@mod @mod_bookit
Feature: Work with the checklist of a booking
  In order to prepare a booking together
  As a booking person, on-site support or service team
  I need a reliable progress, a mark on overdue entries and only my own entries to tick

  Background:
    Given the Bookit default roles are imported
    And the following "users" exist:
      | username    | firstname | lastname |
      | bookinguser | Bella     | Booker   |
      | supportuser | Sam       | Support  |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user        | course | role                 |
      | bookinguser | C1     | bookit_bookingperson |
      | supportuser | C1     | bookit_supportonsite |
    And the following "activities" exist:
      | activity | name               | course | idnumber |
      | bookit   | My BookIt Activity | C1     | 1        |
    And the following "mod_bookit > institutions" exist:
      | name                 |
      | Standard-Institution |
    And the following "mod_bookit > rooms" exist:
      | name         | shortname | seats |
      | Default room | DEF       | 0     |
    And the following config values are set as admin:
      | checklistenabled | 1 | mod_bookit |
    And the following "mod_bookit > events" exist:
      | name                | username    | personincharge_username | supportperson_usernames | startdate                            | enddate                               | bookingstatus | institution |
      | Exam with checklist | bookinguser | bookinguser             | supportuser             | ##tomorrow noon##%Y-%m-%dT%H:%M:%S## | ##tomorrow 14:00##%Y-%m-%dT%H:%M:%S## | 2             | 1           |
    And the following "mod_bookit > checklist_categories" exist:
      | name     |
      | Exam day |
    And the following "mod_bookit > checklist_items" exist:
      | title            | category | roles                                     | duedaysoffset | duedaysrelation | active |
      | Book the room    | Exam day | bookit_bookingperson                      | 5             | before          | 1      |
      | Set up the room  | Exam day | bookit_supportonsite                      |               | none            | 1      |
      | Check the seats  | Exam day | bookit_bookingperson,bookit_supportonsite | 5             | after           | 1      |
      | Retired task     | Exam day | bookit_bookingperson                      |               | none            | 0      |
      | Retired but done | Exam day | bookit_bookingperson                      |               | none            | 0      |

  Scenario: The progress in all bookings is the same as in the checklist of the booking
    Given the following "mod_bookit > event_checklist_states" exist:
      | event               | item             | username    | done |
      | Exam with checklist | Check the seats  | bookinguser | 1    |
      | Exam with checklist | Check the seats  | supportuser | 1    |
      | Exam with checklist | Retired but done | bookinguser | 1    |
    When I log in as "admin"
    And I open the Bookit overview "allrequests" for "My BookIt Activity"
    Then I should see "Checklist: 50%" in the "Exam with checklist" "table_row"
    When I click on "Checklist" "link" in the "Exam with checklist" "table_row"
    Then I should see "Checklist for Event: Exam with checklist"
    And I should see "2 / 4 done" in the "[data-region='event-checklist-progress-container']" "css_element"
    And the "aria-valuenow" attribute of "[data-region='event-checklist-progressbar']" "css_element" should contain "50"
    And I should see "Retired but done"
    And I should not see "Retired task"

  Scenario: An overdue entry shows a warning sign in front of its text
    When I log in as "bookinguser"
    And I open the Bookit overview "myevents" for "My BookIt Activity"
    And I click on "Checklist" "link" in the "Exam with checklist" "table_row"
    Then I should see "⚠️ Book the room" in the "[data-region='event-checklist-item-row'][data-itemoverdue='1']" "css_element"
    And I should not see "⚠️ Check the seats"
    And I should not see "⚠️ Set up the room"

  Scenario: On-site support can only tick the entries assigned to them, like the booking person
    When I log in as "supportuser"
    And I open the Bookit overview "allrequests" for "My BookIt Activity"
    And I click on "Checklist" "link" in the "Exam with checklist" "table_row"
    Then I should see "Checklist for Event: Exam with checklist"
    And the "Book the room" "checkbox" should be disabled
    And the "Set up the room" "checkbox" should be enabled
    And the "Check the seats" "checkbox" should be enabled
    And I log out
    When I log in as "bookinguser"
    And I open the Bookit overview "myevents" for "My BookIt Activity"
    And I click on "Checklist" "link" in the "Exam with checklist" "table_row"
    Then the "Set up the room" "checkbox" should be disabled
    And the "Book the room" "checkbox" should be enabled
    And the "Check the seats" "checkbox" should be enabled
