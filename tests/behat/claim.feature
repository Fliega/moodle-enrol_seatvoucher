@enrol @enrol_seatvoucher
Feature: Claim a seat
  In order to start the training my organisation has paid for
  As a learner
  I need to claim a seat

  Background:
    Given the following "courses" exist:
      | fullname     | shortname |
      | Hand hygiene | HAND      |
    And the following "users" exist:
      | username | firstname | lastname | email           |
      | ann      | Ann       | Weber    | ann@acme.test   |
      | ben      | Ben       | Birch    | ben@other.test  |
    And the following config values are set as admin:
      | emailchangeconfirmation | 1 |
    And the following "enrol_seatvoucher > orgs" exist:
      | name | code | allowed_domains |
      | Acme | ACME | acme.test       |
    And the following "enrol_seatvoucher > pools" exist:
      | name   | org  | course | total_seats |
      | Safety | ACME | HAND   | 1           |

  @javascript @accessibility
  Scenario: Redeem a code
    Given the following "enrol_seatvoucher > codes" exist:
      | pool   | code           | max_uses |
      | Safety | ACME-K7QH-9MXT | 2        |
    And I am on the "enrol_seatvoucher > Redeem" page logged in as "ann"
    And the page should meet accessibility standards with "best-practice" extra tests
    When I set the field "Voucher code" to "ACME-WRONG"
    And I press "Redeem"
    Then I should see "This code is not valid. Please check the characters."
    And the page should meet accessibility standards with "best-practice" extra tests
    When I set the field "Voucher code" to " acme-k7qh-9mxt "
    And I press "Redeem"
    Then I should see "You have a seat. These are your courses."
    And I should see "Hand hygiene"
    And I log out

    When I am on the "enrol_seatvoucher > Redeem" page logged in as "ben"
    And I set the field "Voucher code" to "ACME-K7QH-9MXT"
    And I press "Redeem"
    Then I should see "All seats are in use. Please ask your training manager."

  Scenario: Redeem a code on the enrolment page of the course
    Given the following "enrol_seatvoucher > codes" exist:
      | pool   | code           |
      | Safety | ACME-K7QH-9MXT |
    And I am on the "HAND" "course" page logged in as "ann"
    When I set the field "Voucher code" to "ACME-K7QH-9MXT"
    And I press "Redeem"
    Then I should see "You have a seat. These are your courses."
    When I am on the "HAND" "course" page
    Then I should not see "Redeem voucher code"

  Scenario: Accept an invitation link once
    Given I log in as "ann"
    When I open a seat invitation link of the pool "Safety"
    Then I should see "Acme has reserved a seat for you."
    And I should see "Hand hygiene"
    When I press "Accept and start"
    Then I should see "You have a seat. These are your courses."
    When I open a seat invitation link of the pool "Safety"
    Then I should see "You already have a seat for these courses."

  Scenario: A visitor with an invitation logs in on the way
    Given I log in as "guest"
    When I open a seat invitation link of the pool "Safety"
    And I set the following fields to these values:
      | Username | ann |
      | Password | ann |
    And I press "Log in"
    Then I should see "Acme has reserved a seat for you."

  Scenario: The email domain gives a seat at login
    Given the following "enrol_seatvoucher > pools" exist:
      | name  | org  | course | autoclaim |
      | Hands | ACME | HAND   | 1         |
    When I log in as "ann"
    And I am on the "HAND" "course" page
    Then I should not see "Redeem voucher code"
    And I log out
    When I am on the "HAND" "course" page logged in as "ben"
    Then I should see "Redeem voucher code"

  Scenario: The login ends before the code is sent
    Given the following "enrol_seatvoucher > codes" exist:
      | pool   | code           |
      | Safety | ACME-K7QH-9MXT |
    And I am on the "enrol_seatvoucher > Redeem" page logged in as "ann"
    And I set the field "Voucher code" to "acme-k7qh-9mxt"
    And the session of "ann" has ended beside the voucher page
    When I press "Redeem"
    And I set the following fields to these values:
      | Username | ann |
      | Password | ann |
    And I press "Log in"
    Then the field "Voucher code" matches value "acme-k7qh-9mxt"
    And I press "Redeem"
    And I should see "You have a seat. These are your courses."

  @javascript
  Scenario: An impatient double click takes one seat and one use of the code
    Given the following "enrol_seatvoucher > pools" exist:
      | name    | org  | course | total_seats |
      | Refresh | ACME | HAND   | 3           |
    And the following "enrol_seatvoucher > codes" exist:
      | pool    | code           | max_uses | name  |
      | Refresh | ACME-2222-3333 | 2        | March |
    And I am on the "enrol_seatvoucher > Redeem" page logged in as "ann"
    And I set the field "Voucher code" to "ACME-2222-3333"
    When I redeem the voucher code with an impatient double click
    And I should see "seat"
    And I am on the "HAND" "course" page
    Then I should not see "Redeem voucher code"
    And I am on the "Refresh" "enrol_seatvoucher > Pool" page logged in as "admin"
    And I should see "1 of 3 seats in use"
    And I follow "Codes"
    And I follow "March"
    And I should see "1 / 2" in the "ACME-2222-3333" "table_row"

  Scenario: The link of an invitation is opened again later
    Given I log in as "ann"
    And I open a seat invitation link of the pool "Safety"
    And I press "Accept and start"
    When I open the same seat invitation link again
    Then I should see "You already have a seat for these courses."
    And I log out
    And I log in as "ben"
    And I open the same seat invitation link again
    And I should see "This invitation has already been used."
