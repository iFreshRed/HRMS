# PeopleSphere HRMS

Group 5 project for IT Elective 1 - Web Programming (PHP, Laravel, and MySQL).

## Current application scope

The Laravel application currently supports role-based sign-in, admin-created employee accounts, profile updates, leave-request drafts and submissions, leave review, shift scheduling, attendance, departments, and payroll. Department staff can assign an employee a task across a chosen date range, repeating Monday–Friday, with separate morning and afternoon work periods. The example schedule is 7:00–11:30 AM and 1:00–4:30 PM; the periods and dates are staff-configurable. Each scheduled day has one time-in/time-out session, and the midday break is excluded from worked hours. Employees can save attendance only for shifts scheduled that day; time-in after the scheduled start is marked Late. Department staff can monitor schedule-linked attendance in their workspace. Reports are generated from persisted records. Holiday and coworker-birthday information is shown in the employee workspace.

Admins assign one employee account as staff for each department from the department form. The selected account is promoted to the `staff` role, and the previous staff member is returned to the `employee` role when replaced. Each staff member lands on a department-specific Dashboard, with Department employees, Leave requests, Shift Management, and Attendance available as separate pages. Accounting staff also have a Transactions page; other departments do not have access to it. Employees record their own attendance, and department staff see those records alongside the assigned shift.

Profile, leave, shift, attendance, department, payroll, finance transaction, and employee-account records are stored in the application database. The MySQL schema backup is in `04_DATABASE/database_backup.sql`; Laravel migrations are the runtime schema source and should be applied with `php artisan migrate`. Existing departments without staff assignments must be assigned an employee by an admin before their department staff workspace is available. Reports are read-only views over the persisted records rather than separately stored report files.

## Repository layout

- `01_PROJECT_PROPOSAL/` - project proposal
- `02_SYSTEM_DOCUMENTATION/` - technical, configuration, and troubleshooting documentation
- `03_LARAVEL_SOURCE_CODE/laravel_project/` - Laravel application
- `04_DATABASE/` - MySQL schema backup and ERD
- `05_SOFTWARE_TESTING/` - test plan, cases, defect log, and automation
- `06_USER_MANUAL/` - employee, admin, and installation guides
- `07_SCREENSHOTS/` - application screenshots
- `08_FINAL_PRESENTATION/` - presentation deck

## Local setup

Requirements: PHP 8.3+, Composer, and MySQL. The checked-in `.env.example` is configured for MySQL; keep database credentials in your local, ignored `.env` file.

1. Create a MySQL database named `peoplesphere` (or update `DB_DATABASE` in `.env`).
2. From the Laravel project directory:

   ```bash
   cd 03_LARAVEL_SOURCE_CODE/laravel_project
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

3. Set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`.
4. Run migrations and the development seeder:

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

   The seeder creates a development admin account. Do not reuse its credentials in a public deployment; replace the demo seeding approach and credentials before production use.
   `04_DATABASE/database_backup.sql` is a full schema snapshot containing `DROP TABLE` statements; use migrations for normal setup and never import that snapshot over a database containing data.

5. To create database accounts for the 32 sample employees, set `DEMO_EMPLOYEE_PASSWORD` in the local `.env` and run:

   ```bash
   php artisan db:seed --class=DemoEmployeeAccountsSeeder
   ```

   Their demo email addresses use surname-based `@gmail.com` names. Verify and replace those addresses before using real email features or deploying; the shared password is for local demonstration only.

6. Start the app:

   ```bash
   php artisan serve --host=127.0.0.1 --port=8000
   ```

Then open `http://127.0.0.1:8000`.

## Testing

Run Laravel tests from `03_LARAVEL_SOURCE_CODE/laravel_project`:

```bash
php artisan test
```

Selenium tests are in `05_SOFTWARE_TESTING/selenium_tests`. They require a disposable test database, Chrome, ChromeDriver/Selenium Manager, and explicit admin/employee test credentials. See that directory's README before enabling browser tests; do not point mutation tests at production data.

## Submission safety

- Do not include `.env`, passwords, or other secrets in the submission archive.
- Exclude `vendor/`, `node_modules/`, and `.pytest_cache/`; install dependencies from the manifests.
- Replace the group-member, school, instructor, and submission-date placeholders in the proposal and presentation.
- The project guidelines also require a free-hosted deployment URL; add the verified URL after deployment.
