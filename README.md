# Group 5 - Human Resource Management System (HRMS)

IT Elective 1 - Web Programming (PHP - Laravel Framework + MySQL)

Core modules: Employee Management, Attendance, Leave Requests, Departments, Payroll Records, Reports.

## Group Members
| Member | Role |
|--------|------|
| Member 1 | Project Manager / System Analyst / Documentation |
| Member 2 | Laravel Backend Developer / Database Designer |
| Member 3 | Frontend Developer / UI Designer |
| Member 4 | Software Tester / Documentation |

## Folder Guide
- 01_PROJECT_PROPOSAL - Project_Proposal.pdf
- 02_SYSTEM_DOCUMENTATION - technical documentation, system configuration guide, troubleshooting guide
- 03_LARAVEL_SOURCE_CODE/laravel_project - the Laravel app (no vendor/ or node_modules/ in the ZIP)
- 04_DATABASE - database_backup.sql, database_erd.png
- 05_SOFTWARE_TESTING - test plan, manual test cases, bug report, Selenium + Pytest tests
- 06_USER_MANUAL - User, Admin manual, Installation Guide
- 07_SCREENSHOTS - Login, Dashboard, CRUD, Reports
- 08_FINAL_PRESENTATION - Project_Presentation.pptx

## Setting up the Laravel project
Run inside 03_LARAVEL_SOURCE_CODE (this fills the placeholder folders with the real Laravel skeleton):

```bash
cd 03_LARAVEL_SOURCE_CODE
composer create-project laravel/laravel laravel_project
cd laravel_project
composer require laravel/breeze --dev
php artisan breeze:install blade
php artisan migrate
```

Note: composer create-project needs an empty target folder, so delete the placeholder
laravel_project/ folder first (or create into a temp folder and move the files in).

## Submission reminders
- Exclude vendor/ and node_modules/ from the ZIP.
- Never include real passwords or secrets in .env (submit .env.example).
- App must be published online on free hosting.
