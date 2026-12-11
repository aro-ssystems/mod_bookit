@mod @mod_bookit
Feature: Default room shortname
  In order to tell the default room apart from other rooms
  As an administrator
  I need the default room to have the shortname DFLT after installation

  Scenario: The default room shows the shortname DFLT in the room list, the room form and on a resource
    Given the following config values are set as admin:
      | resourcesenabled | 1 | mod_bookit |
    And the following "mod_bookit > rooms" exist:
      | name       | shortname |
      | Other room | OTHER     |
    And the following "mod_bookit > resource_categories" exist:
      | name    |
      | Default |
    And the following "mod_bookit > resources" exist:
      | name             | category_name | rooms        |
      | Default resource | Default       | Default room |
    When I log in as "admin"
    And I visit "/mod/bookit/admin/rooms.php"
    Then "DFLT" "text" should exist in the "Default room" "table_row"
    And I click on "Default room" "link"
    And I click on "Edit room data" "link"
    And the field "Shortname" matches value "DFLT"
    And I navigate to "Plugins > Activity modules > BookIt" in site administration
    And I click on "Resources" "link"
    And "DFLT" "link" should exist in the "Default resource" "table_row"
