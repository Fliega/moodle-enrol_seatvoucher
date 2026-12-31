@enrol @enrol_seatvoucher
Feature: Client portal
  In order to manage the training of my organisation without the administrators of the site
  As a training manager
  I need to hand out seats and follow the progress

  Background:
    Given the following "courses" exist:
      | fullname     | shortname |
      | Hand hygiene | HAND      |
    And the following "users" exist:
      | username | firstname | lastname | email           |
      | rosa     | Rosa      | Keller   | rosa@acme.test  |
      | ann      | Ann       | Weber    | ann@acme.test   |
      | ben      | Ben       | Birch    | ben@acme.test   |
    And the following "enrol_seatvoucher > orgs" exist:
      | name    | code   |
      | Acme    | ACME   |
      | Foreign | OTHERS |
    And the following "enrol_seatvoucher > pools" exist:
      | name   | org    | course | total_seats |
      | Safety | ACME   | HAND   | 5           |
      | Secret | OTHERS | HAND   | 5           |
    And the following "enrol_seatvoucher > seats" exist:
      | pool   | user |
      | Safety | ann  |

  @javascript @accessibility
  Scenario: Hand out codes and invitations, and take a seat back
    Given the following "enrol_seatvoucher > managers" exist:
      | org  | user | issue | revoke |
      | ACME | rosa | 1     | 1      |
    And I log in as "rosa"
    When I click on "Client portal" "link" in the ".primary-navigation" "css_element"
    Then I should see "Acme"
    And I should not see "Secret"
    And I should see "Need automated seat provisioning from Stripe, WooCommerce, Shopify"
    And the page should meet accessibility standards with "best-practice" extra tests
    When I follow "Safety"
    Then I should see "Ann Weber"
    And I should not see "Edit pool"
    And the page should meet accessibility standards with "best-practice" extra tests

    When I follow "Create codes"
    And I set the field "Number of codes" to "9"
    And I press "Create codes"
    Then I should see "You can create codes for 4 more seats."
    And the page should meet accessibility standards with "best-practice" extra tests
    When I set the field "Number of codes" to "2"
    And I press "Create codes"
    Then I should see "Codes created: 2"
    When I follow "Create codes"
    And I set the field "Number of codes" to "3"
    And I press "Create codes"
    Then I should see "You can create codes for 2 more seats."
    And I press "Cancel"

    When I follow "Invite learners"
    And I set the field "Email addresses" to "ben@acme.test, new@acme.test"
    And I press "Invite learners"
    Then I should see "Invitations being sent: 2"
    And I should see "Being sent" in the "ben@acme.test" "table_row"
    When I follow "Invite learners"
    And I set the field "Kind of invitation" to "Shared link"
    And I press "Invite learners"
    Then I should see "The link is ready. Copy it now."

    When I am on the "Safety" "enrol_seatvoucher > Portal pool" page
    And I click on "Take back seat" "link" in the "Ann Weber" "table_row"
    And I press "Take back seat"
    Then I should see "The seats are free again."

  Scenario: Search and download learners
    Given the following "enrol_seatvoucher > managers" exist:
      | org  | user | issue | revoke |
      | ACME | rosa | 0     | 0      |
    And the following "enrol_seatvoucher > seats" exist:
      | pool   | user |
      | Safety | ben  |
    When I am on the "Safety" "enrol_seatvoucher > Portal pool" page logged in as "rosa"
    Then I should see "Ann Weber"
    And I should see "Not started" in the "Ann Weber" "table_row"
    And I should not see "Take back"
    And I should not see "Create codes"
    And following "Download learners" should download between "100" and "2000" bytes
    When I set the field "Search by name or email address" to "birch"
    And I press "Search"
    Then I should see "Ben Birch"
    And I should not see "Ann Weber"

  Scenario: The portal is only for training managers
    Given the following "enrol_seatvoucher > managers" exist:
      | org  | user |
      | ACME | rosa |
    When I log in as "ann"
    Then "Client portal" "link" should not exist
    And I log out
    When I log in as "rosa"
    Then "Client portal" "link" should exist
    And I am on the "enrol_seatvoucher > Portal" page
    And I should see "Safety"
    And I should not see "Secret"

  Scenario: Send the same list again with one more name
    Given the following "enrol_seatvoucher > managers" exist:
      | org  | user | issue |
      | ACME | rosa | 1     |
    And I am on the "Safety" "enrol_seatvoucher > Portal pool" page logged in as "rosa"
    And I follow "Invite learners"
    And I set the field "Email addresses" to "ann@acme.test, ben@acme.test, cleo@acme.test, dan@acme.test"
    And I press "Invite learners"
    And I should see "Invitations being sent: 3. Skipped because an invitation is already open or the person has a seat: 1"
    When I follow "Invite learners"
    And I set the field "Email addresses" to "ann@acme.test, ben@acme.test, cleo@acme.test, dan@acme.test, eva@acme.test"
    And I press "Invite learners"
    Then I should see "Invitations being sent: 1."
    And I should see "Being sent" in the "eva@acme.test" "table_row"
    When I follow "Invite learners"
    And I set the field "Email addresses" to "finn@acme.test"
    And I press "Invite learners"
    Then I should see "You can invite 0 more people."

  Scenario Outline: After a long break a training manager logs in and is back at the form
    Given the following "enrol_seatvoucher > managers" exist:
      | org  | user | issue | revoke |
      | ACME | rosa | 1     | 1      |
    And I am on the "Safety" "enrol_seatvoucher > Portal pool" page logged in as "rosa"
    And I follow "<page>"
    When the session of "rosa" has ended beside the voucher page
    And I press "<page>"
    And I set the field "Username" to "rosa"
    And I set the field "Password" to "rosa"
    And I press "Log in"
    Then the field "<field>" matches value ""
    And I press "<page>"
    And I should see "<answer>"

    Examples:
      | page            | field           | answer   |
      | Create codes    | Name of the batch | codes    |
      | Invite learners | Email addresses | Required |

  Scenario: After a long break the form for a pool still belongs to this pool
    Given I am on the "Safety" "enrol_seatvoucher > Pool" page logged in as "admin"
    And I follow "Edit pool"
    And I set the field "Seats" to "77"
    When the session of "admin" has ended beside the voucher page
    And I press "Save changes"
    And I set the field "Username" to "admin"
    And I set the field "Password" to "admin"
    And I press "Log in"
    Then the field "Name of the pool" matches value "Safety"
    And the field "Seats" does not match value "77"
