@mod @mod_bookit @javascript
Feature: Reset the room filter of the room overview
  In order to see all rooms again after filtering
  As a booking person
  I need a button that clears the room filter

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "activities" exist:
      | activity | name               | course | idnumber |
      | bookit   | My BookIt Activity | C1     | bookit1  |
    And the following "mod_bookit > rooms" exist:
      | name  | shortname | description | seats | active |
      | Alpha | AA        | Beamer      | 20    | 1      |
      | Beta  | BB        | Window      | 12    | 1      |
      | Gamma | GG        | Stage       | 40    | 1      |
    And I log in as "admin"
    And I am on the "My BookIt Activity" "bookit activity" page
    And I click on "Room overview" "button"

  Scenario: Reset filters shows all rooms again and clears the selection
    When I set the field "Filter rooms" to "AA — Alpha"
    Then "//tr[contains(., 'Alpha')]" "xpath_element" should be visible
    And "//tr[contains(., 'Beta')]" "xpath_element" should not be visible
    And "//tr[contains(., 'Gamma')]" "xpath_element" should not be visible
    When I click on "Reset filters" "button"
    Then "//tr[contains(., 'Alpha')]" "xpath_element" should be visible
    And "//tr[contains(., 'Beta')]" "xpath_element" should be visible
    And "//tr[contains(., 'Gamma')]" "xpath_element" should be visible
    And the field "Filter rooms" matches value ""

  Scenario: Reset filters without a selection changes nothing
    When I click on "Reset filters" "button"
    Then "//tr[contains(., 'Alpha')]" "xpath_element" should be visible
    And "//tr[contains(., 'Beta')]" "xpath_element" should be visible
    And "//tr[contains(., 'Gamma')]" "xpath_element" should be visible
    And the field "Filter rooms" matches value ""

  Scenario: Reset filters works with the keyboard
    When I set the field "Filter rooms" to "BB — Beta"
    Then "//tr[contains(., 'Alpha')]" "xpath_element" should not be visible
    When I set the focus on the "Filter rooms" "field"
    And I press the tab key
    And the focused element is "Reset filters" "button"
    And I press the enter key
    Then "//tr[contains(., 'Alpha')]" "xpath_element" should be visible
    And "//tr[contains(., 'Gamma')]" "xpath_element" should be visible
    And the field "Filter rooms" matches value ""
