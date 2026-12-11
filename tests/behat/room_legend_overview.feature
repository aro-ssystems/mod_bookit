@mod @mod_bookit @javascript
Feature: Room legend and overview
  In order to compare bookable rooms
  As a booking person
  I need shortname buttons and a room overview button in the calendar toolbar

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname | email              |
      | booker   | Bea       | Booker   | booker@example.com |
    And the following "course enrolments" exist:
      | user   | course | role    |
      | booker | C1     | student |
    And the following "activities" exist:
      | activity | name               | course | idnumber |
      | bookit   | My BookIt Activity | C1     | bookit1  |
    And the following config values are set as admin:
      | resourcesenabled | 1 | mod_bookit |
    And the following "mod_bookit > rooms" exist:
      | name    | shortname | description | seats | active |
      | Alpha   | AA        | Beamer      | 20    | 1      |
      | Beta    | BB        | Window      | 12    | 1      |
      | Closed  | CC        | Stored      | 8     | 0      |
    And the following "mod_bookit > resource_categories" exist:
      | name    |
      | Legend  |
    And the following "mod_bookit > resources" exist:
      | name | category_name | rooms |
      | Mic  | Legend        | Alpha |

  Scenario: Shortname buttons and the room overview button show when they fit
    Given I log in as "admin"
    And I change window size to "medium"
    And I am on the "My BookIt Activity" "bookit activity" page
    Then I should see "AA"
    And I should see "BB"
    And I should not see "CC"
    And "[data-region='room-legend-buttons']" "css_element" should be visible
    And "Room overview" "button" should be visible
    And "Request booking" "button" should be visible
    When I hover "//button[contains(., 'AA')]" "xpath_element"
    Then I should see "Beamer"
    And I should see "Seats: 20"
    When I click on "Room overview" "button"
    Then I should see "Short name"
    And I should see "Alpha"
    And I should see "Mic"
    And I should not see "Closed"

  Scenario: Without an active room there is no legend and no room overview button
    Given I log in as "admin"
    And I navigate to "Plugins > Activity modules > BookIt" in site administration
    And I click on "Rooms" "link"
    And I click on "//tr[contains(., 'Alpha')]//input[@data-action='toggle-room-active']" "xpath_element"
    And I click on "//tr[contains(., 'Beta')]//input[@data-action='toggle-room-active']" "xpath_element"
    And I click on "//tr[contains(., 'Default room')]//input[@data-action='toggle-room-active']" "xpath_element"
    When I am on the "My BookIt Activity" "bookit activity" page
    Then "[data-region='room-legend']" "css_element" should not exist
    And "Room overview" "button" should not exist

  Scenario: Without the right to book the room overview button is still offered
    Given the following "users" exist:
      | username | firstname | lastname | email              |
      | viewer   | Vera      | Viewer   | viewer@example.com |
    And the following "roles" exist:
      | shortname    | name          | archetype |
      | bookitviewer | BookIt viewer | student   |
    And the following "role capability" exists:
      | role            | bookitviewer |
      | mod/bookit:view | allow        |
    And the following "course enrolments" exist:
      | user   | course | role         |
      | viewer | C1     | bookitviewer |
    And I log in as "viewer"
    And I change window size to "medium"
    When I am on the "My BookIt Activity" "bookit activity" page
    Then "Room overview" "button" should be visible
    And "Request booking" "button" should not exist
    When I click on "Room overview" "button"
    Then I should see "Short name"
    And I should see "Alpha"

  Scenario: The shortname preview of the room overview button survives a change of the calendar view
    Given I log in as "admin"
    And I change window size to "medium"
    And I am on the "My BookIt Activity" "bookit activity" page
    When I click on "Month" "button"
    And I hover ".ec-roomOverviewButton" "css_element"
    Then I should see "AA, BB"
    When I click on "Day" "button"
    And I hover ".ec-roomOverviewButton" "css_element"
    Then I should see "AA, BB"

  Scenario: A narrow window hides the shortnames and keeps the room overview button
    Given the following "mod_bookit > rooms" exist:
      | name   | shortname | description | seats | active |
      | Room 1 | RM0001    | Extra       | 1     | 1      |
      | Room 2 | RM0002    | Extra       | 1     | 1      |
      | Room 3 | RM0003    | Extra       | 1     | 1      |
      | Room 4 | RM0004    | Extra       | 1     | 1      |
      | Room 5 | RM0005    | Extra       | 1     | 1      |
      | Room 6 | RM0006    | Extra       | 1     | 1      |
      | Room 7 | RM0007    | Extra       | 1     | 1      |
      | Room 8 | RM0008    | Extra       | 1     | 1      |
    And I log in as "admin"
    And I change viewport size to "320x700"
    And I am on the "My BookIt Activity" "bookit activity" page
    Then "[data-region='room-legend-buttons']" "css_element" should not be visible
    And "Room overview" "button" should be visible
    When I click on "Room overview" "button"
    Then I should see "Short name"
    And I should see "Description"
    And I should see "Seats"
    And I should see "Resources"
    And I should see "Alpha"
    And I should see "Beamer"
    And I should see "Mic"
    And I should not see "Closed"
    When I set the field "Filter rooms" to "AA — Alpha"
    Then "//tr[contains(., 'Beta')]" "xpath_element" should not be visible
    And "//tr[contains(., 'Alpha')]" "xpath_element" should be visible
    When I set the field "Filter rooms" to ""
    Then I should see "Beta"

  Scenario: Room names with special characters show correctly in the room overview
    Given the following "mod_bookit > rooms" exist:
      | name    | shortname | description | seats | active |
      | R&D Lab | RD        | Prototypes  | 6     | 1      |
      | Room 1  | RM0001    | Extra       | 1     | 1      |
      | Room 2  | RM0002    | Extra       | 1     | 1      |
      | Room 3  | RM0003    | Extra       | 1     | 1      |
      | Room 4  | RM0004    | Extra       | 1     | 1      |
      | Room 5  | RM0005    | Extra       | 1     | 1      |
      | Room 6  | RM0006    | Extra       | 1     | 1      |
      | Room 7  | RM0007    | Extra       | 1     | 1      |
      | Room 8  | RM0008    | Extra       | 1     | 1      |
    And I log in as "admin"
    And I change viewport size to "320x700"
    And I am on the "My BookIt Activity" "bookit activity" page
    When I click on "Room overview" "button"
    Then I should see "R&D Lab"
    And I should not see "R&amp;D Lab"
    When I set the field "Filter rooms" to "RD — R&D Lab"
    Then "//tr[contains(., 'R&D Lab')]" "xpath_element" should be visible
    And "//tr[contains(., 'Alpha')]" "xpath_element" should not be visible
