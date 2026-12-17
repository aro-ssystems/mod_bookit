@mod @mod_bookit @javascript
Feature: Resource notification settings next to the optional modules
  In order to configure resource status messages
  As an administrator
  I need the resource notification settings next to the switches of the optional modules

  Scenario: Admin sees resource notification settings and the optional module switches
    Given I log in as "admin"
    When I navigate to "Plugins > Activity modules > BookIt" in site administration
    Then I should see "Resource status-change notifications"
    And "Enable resources module" "field" should be visible
    And "Enable checklist module" "field" should be visible
