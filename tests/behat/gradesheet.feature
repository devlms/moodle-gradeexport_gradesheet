@gradeexport @gradeexport_gradesheet
Feature: Grade sheet (PDF) export
  In order to print and sign my class's marks
  As a teacher
  I need to choose what goes on the grade sheet

  Background:
    Given the following "courses" exist:
      | fullname       | shortname |
      | Linear Algebra | MATH201   |
    And the following "users" exist:
      | username | firstname | lastname |
      | teacher1 | Grace     | Hopper   |
      | student1 | Amina     | Odhiambo |
    And the following "course enrolments" exist:
      | user     | course  | role           |
      | teacher1 | MATH201 | editingteacher |
      | student1 | MATH201 | student        |
    And the following "grade items" exist:
      | itemname | grademax | course  |
      | Midterm  | 40       | MATH201 |
    And the following config values are set as admin:
      | signatures | Exam board chair | gradeexport_gradesheet |

  @javascript
  Scenario: A teacher sees the title and who signs before downloading
    When I am on the "MATH201" "grades > Grader report > View" page logged in as "teacher1"
    And I navigate to "Grade sheet (PDF)" export page in the course gradebook
    Then I should see "ready to print and sign"
    And the field "Title" matches value "Grade sheet"
    And the field "Signed by" matches value "Exam board chair"
    And I should see "Midterm"
    And I should not see "Export feedback"
    And "Download" "button" should exist

  @javascript @accessibility
  Scenario: The grade sheet page meets accessibility standards
    When I am on the "MATH201" "grades > Grader report > View" page logged in as "teacher1"
    And I navigate to "Grade sheet (PDF)" export page in the course gradebook
    Then I should see "On the printed sheet"
    And the page should meet accessibility standards
