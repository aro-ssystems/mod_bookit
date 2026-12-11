@mod @mod_bookit
Feature: Room information in the calendar for observers
  In order to know which room is reserved at what time
  As an observer
  I need to see the room of a confirmed booking in the calendar like other roles do

  Background:
    Given the following "users" exist:
      | username     | firstname | lastname |
      | bookinguser  | Bella     | Booker   |
      | observeruser | Olivia    | Observer |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "roles" exist:
      | shortname         | name               | archetype |
      | bookitparticipant | Bookit Participant | student   |
      | bookitobserver    | Bookit Observer    | student   |
    And the following "role capability" exists:
      | role                                | bookitparticipant |
      | mod/bookit:view                     | allow             |
      | mod/bookit:viewownoverview          | allow             |
      | mod/bookit:viewalldetailsofownevent | allow             |
    And the following "role capability" exists:
      | role                              | bookitobserver |
      | mod/bookit:view                   | allow          |
      | mod/bookit:viewrestrictedobserver | allow          |
    And the following "course enrolments" exist:
      | user         | course | role              |
      | bookinguser  | C1     | bookitparticipant |
      | observeruser | C1     | bookitobserver    |
    And the following "activities" exist:
      | activity | name               | course | idnumber |
      | bookit   | My BookIt Activity | C1     | 1        |
    And the following "mod_bookit > institutions" exist:
      | name                 |
      | Standard-Institution |
    And the following "mod_bookit > rooms" exist:
      | name         | shortname | location   | seats |
      | Lecture Hall | LH01      | Building A | 80    |

  Scenario: Observer sees name, shortname and location of the room of a confirmed booking
    Given the following "mod_bookit > events" exist:
      | name               | username    | room         | startdate                            | enddate                               | bookingstatus | institution |
      | Observer room exam | bookinguser | Lecture Hall | ##tomorrow noon##%Y-%m-%dT%H:%M:%S## | ##tomorrow 14:00##%Y-%m-%dT%H:%M:%S## | 2             | 1           |
    Then the Bookit calendar projection for user "observeruser" in "My BookIt Activity" from "tomorrow 00:00" to "tomorrow 23:59" should contain "Reserved (Lecture Hall: LH01, Building A)"
    And the Bookit calendar projection for user "observeruser" in "My BookIt Activity" from "tomorrow 00:00" to "tomorrow 23:59" should not contain "Observer room exam"
    And the Bookit calendar projection for user "bookinguser" in "My BookIt Activity" from "tomorrow 00:00" to "tomorrow 23:59" should contain "Observer room exam (Lecture Hall: LH01, Building A)"
