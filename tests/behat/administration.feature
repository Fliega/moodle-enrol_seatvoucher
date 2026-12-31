@enrol @enrol_seatvoucher
Feature: Sell seats to client organisations
  In order to sell training seats to organisations
  As an administrator
  I need to manage organisations, pools and voucher codes

  Background:
    Given the following "courses" exist:
      | fullname     | shortname |
      | Hand hygiene | HAND      |
      | Fire safety  | FIRE      |
    And the following "users" exist:
      | username | firstname | lastname | email            |
      | rosa     | Rosa      | Keller   | rosa@acme.test   |
      | ann      | Ann       | Weber    | ann@acme.test    |

  @javascript @accessibility
  Scenario: Set up a client from the first organisation to the first code
    Given I log in as "admin"
    And I navigate to "Plugins > Enrolments > Manage enrol plugins" in site administration
    And I click on "Enable" "link" in the "Vouchers and seat licences" "table_row"
    When I am on the "enrol_seatvoucher > Pools" page
    And I should see "Start with a client organisation"
    And I follow "Add organisation"
    And I set the following fields to these values:
      | Name       | Smith & Sons |
      | Short code | smith        |
    And I press "Save changes"
    Then I should see "Smith & Sons"
    And I should see "SMITH"
    And the page should meet accessibility standards with "best-practice" extra tests

    When I follow "Add training manager"
    And I set the field "Username or email address" to "rosa@acme.test"
    And I press "Save changes"
    Then I should see "Rosa Keller"
    When I click on "Edit" "link" in the "Rosa Keller" "table_row"
    And I set the field "May take back seats" to "1"
    And I press "Save changes"
    Then I should not see "No" in the "Rosa Keller" "table_row"

    When I follow "Add pool"
    And I set the following fields to these values:
      | Name of the pool     | Safety & health |
      | Seats                | 25              |
      | Group in the courses | Smith           |
    And I set the field "Courses" to "Hand hygiene,Fire safety"
    And I press "Save changes"
    Then I should see "0 of 25 seats in use (0%)"
    And the page should meet accessibility standards with "best-practice" extra tests

    When I follow "Create codes"
    And I set the following fields to these values:
      | Name of the batch | January    |
      | Number of codes   | 3          |
      | Prefix            | SMITH-2027 |
    And I press "Create codes"
    Then I should see "Codes created: 3"
    And I should see "January"
    When I follow "January"
    Then I should see "SMITH-2027-"
    And the page should meet accessibility standards with "best-practice" extra tests

  Scenario: Wrong entries are explained
    Given the following "enrol_seatvoucher > orgs" exist:
      | name | code |
      | Acme | ACME |
    And I am on the "enrol_seatvoucher > Orgs" page logged in as "admin"
    When I follow "Add organisation"
    And I set the following fields to these values:
      | Name          | Copy      |
      | Short code    | acme      |
      | Email domains | gmail.com |
    And I press "Save changes"
    Then I should see "Another organisation uses this short code."
    And I should see "is a public mail provider"

  @javascript @accessibility
  Scenario: Take back seats, revoke codes and archive a pool
    Given the following "enrol_seatvoucher > orgs" exist:
      | name | code |
      | Acme | ACME |
    And the following "enrol_seatvoucher > pools" exist:
      | name   | org  | course    | total_seats |
      | Safety | ACME | HAND,FIRE | 5           |
    And the following "enrol_seatvoucher > codes" exist:
      | pool   | code       | name  |
      | Safety | ACME-K7QH  | March |
    And the following "enrol_seatvoucher > seats" exist:
      | pool   | user |
      | Safety | ann  |
    And I am on the "Safety" "enrol_seatvoucher > Pool" page logged in as "admin"
    And I should see "1 of 5 seats in use (20%)"
    And I set the field "Ann Weber" to "1"
    When I press "Take back selected seats"
    Then I should see "Take back the seat of these learners: Ann Weber?"
    When I press "Take back seat"
    Then I should see "The seats are free again."
    And I should see "0 of 5 seats in use (0%)"
    And I should see "Nobody has a seat yet."

    When I follow "Codes"
    And I follow "Revoke codes"
    And I press "Revoke codes"
    Then I should see "Revoked" in the "March" "table_row"
    When I follow "Movements"
    Then I should see "Seat taken back"
    And the page should meet accessibility standards with "best-practice" extra tests
    When I follow "Archive pool"
    And I press "Archive pool"
    Then I should see "Reopen pool"
    And I should not see "Create codes"

  Scenario: Support, roadmap and custom integrations
    Given I am on the "enrol_seatvoucher > Support" page logged in as "admin"
    Then I should see "Need a custom SIS/CRM integration"
    And "Request an integration on GitHub" "link" should exist
    And "Request a feature on GitHub" "link" should exist

  Scenario: Names and notes keep the signs that people type
    Given the following "enrol_seatvoucher > orgs" exist:
      | name | code |
      | Acme | ACME |
    And the following "enrol_seatvoucher > pools" exist:
      | name   | org  | course | total_seats |
      | Safety | ACME | HAND   | 5           |
    And I am on the "enrol_seatvoucher > Orgs" page logged in as "admin"
    When I follow "Add organisation"
    And I set the following fields to these values:
      | Name       | Bio<Med AG & Sons    |
      | Short code | BIOMED               |
      | Notes      | Discount <10 %, p.a. |
    And I press "Save changes"
    Then I should see "Bio<Med AG & Sons" in the "h1" "css_element"
    And I should see "Discount <10 %, p.a."
    And I am on the "enrol_seatvoucher > Pools" page
    And I follow "Add pool"
    And the "Organisation" select box should contain "Bio<Med AG & Sons"

    When I am on the "Safety" "enrol_seatvoucher > Pool" page
    And I follow "Edit pool"
    And I set the field "Name of the pool" to "Under <30 & over 60"
    And I press "Save changes"
    Then I should see "Under <30 & over 60" in the "h1" "css_element"
    And I follow "Edit pool"
    And the field "Name of the pool" matches value "Under <30 & over 60"
    And I press "Cancel"
    When I follow "Create codes"
    And I set the following fields to these values:
      | Name of the batch | Order <17> |
      | Number of codes   | 2          |
    And I press "Create codes"
    Then I should see "Order <17>"
    And I follow "Archive pool"
    And I should see "Under <30 & over 60"
