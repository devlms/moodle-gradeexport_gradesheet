# Grade sheet (PDF) for Moodle (gradeexport_gradesheet)

A printable class grade sheet, ready to sign. Moodle exports grades to spreadsheets, but many schools still print the term's results, sign them and file them (the exam board sheet, the "procès-verbal"). This export makes that sheet in one click from the gradebook.

![The export page: choose the columns, the title and who signs, then download the PDF.](docs/screenshots/form.png)

## What is on the sheet

- One row per student, in last-name order, with their ID number when students have one.
- The grade items you pick, each column saying what it is out of, plus the course total. Points, percentages or letters (or several at once).
- Under each column: the average, highest and lowest mark, and how many students were graded. A missing mark is a dash and does not count.
- A signature box for each person who signs (for example Teacher, Head of department, Exam board chair), with lines for name, signature and date, kept on the same page as the marks when there is room.
- The school name, title, course, group, when it was printed, and "Page 1 of 2" on every page. The header row repeats on each page.
- Landscape and a smaller size for wide sheets. Right to left when Moodle is in Arabic; Arabic names and titles print correctly.

## Use it

Gradebook > Export > **Grade sheet (PDF)**. Pick the grade items and display type, set the title and who signs, and press Download. Use the group menu for one section at a time.

Site administration > Grades > Export settings > Grade sheet (PDF): who signs by default.

## Good to know

- Nothing is stored: the sheet prints marks already in the gradebook. Downloads are logged like other exports.
- Needs the "Download grade sheets" capability (teachers and managers by default) and the core grade export capability.
- Feedback text is left out: it does not fit in a printed grid.

Moodle 4.5 to 5.3. English, French and Arabic. Built by DevLMS: https://devlms.com
