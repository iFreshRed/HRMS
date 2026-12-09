# PeopleSphere HRMS

Group 5 project for IT Elective 1 - Web Programming (PHP, Laravel, and MySQL).

## Current application scope

The Laravel application currently supports role-based sign-in, admin-created employee accounts, profile updates, leave-request drafts and submissions, admin leave review, and employee shift scheduling with a roster calendar that supports month, week, day, and list views. Holiday and coworker-birthday information is shown in the employee workspace.

The dashboard also contains prototype sections for attendance, departments, payroll, and reports. Those sections are not backed by dedicated database tables or complete CRUD/report workflows yet. Department values are currently stored on the user record and selected from configuration. Treat these areas as incomplete when testing or presenting the system.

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

5. To create database accounts for the 32 sample employees, set `DEMO_EMPLOYEE_PASSWORD` in the local `.env` and run:

   ```bash
   php artisan db:seed --class=DemoEmployeeAccountsSeeder
   ```

   Their demo email addresses use surname-based `@gmail.com` names. Verify and replace those addresses before using real email features or deploying; the shared password is for local demonstration only.

5. Start the app:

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
