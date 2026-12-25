@paygw @paygw_sep
Feature: SEP payment gateway
  In order to sell courses in Iranian Rial
  As a manager
  I need to set up SEP in a payment account and let students choose it

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | 1        | student1@example.com |
      | manager1 | Manager   | 1        | manager1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | manager1 | C1     | manager |
    And the following "core_payment > payment accounts" exist:
      | name     | gateways |
      | Account1 | sep      |
    And I enable "sep" "paygw" plugin
    And I enable "fee" "enrol" plugin
    And I log in as "admin"

  Scenario: Gateway cannot be enabled without merchant details
    When I navigate to "Payments > Payment accounts" in site administration
    And I click on "SEP (Saman Electronic Payment)" "link" in the "Account1" "table_row"
    And I set the following fields to these values:
      | Enable      | 1    |
      | Terminal ID | 12ab |
    And I press "Save changes"
    Then I should see "The terminal ID must contain digits only."
    And I should see "The payment gateway cannot be enabled because the configuration is incomplete."
    And I set the following fields to these values:
      | Terminal ID | 1234567  |
    And I press "Save changes"
    And I should not see "The terminal ID must contain digits only."
    And I should see "SEP (Saman Electronic Payment)" in the "Account1" "table_row"

  @javascript
  Scenario: Student can choose SEP for a course sold in Rial
    Given I navigate to "Payments > Payment accounts" in site administration
    And I click on "SEP (Saman Electronic Payment)" "link" in the "Account1" "table_row"
    And I set the following fields to these values:
      | Enable      | 1        |
      | Terminal ID | 1234567  |
    And I press "Save changes"
    And I log out
    And I log in as "manager1"
    And I am on the "Course 1" "enrolment methods" page
    And I select "Enrolment on payment" from the "Add method" singleselect
    And I set the following fields to these values:
      | Payment account | Account1       |
      | Enrolment fee   | 2500000        |
      | Currency        | Iranian Rial   |
    And I press "Add method"
    And I log out
    When I log in as "student1"
    And I am on course index
    And I follow "Course 1"
    And I press "Select payment type"
    Then I should see "SEP (Saman)" in the "Select payment type" "dialogue"
    And I should see "Pay with any Shetab bank card" in the "Select payment type" "dialogue"
