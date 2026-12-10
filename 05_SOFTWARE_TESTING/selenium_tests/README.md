# Selenium and pytest tests

These browser tests are intentionally disabled unless `HRMS_E2E_ENABLED=1` is set. Run them only against a disposable database with dedicated test accounts; several scenarios sign in and exercise protected pages.

## Setup

1. Start PeopleSphere at the URL configured by `HRMS_BASE_URL` (defaults to `http://127.0.0.1:8000`).
2. Create dedicated admin and employee accounts in a disposable test database.
3. Install test dependencies and provide credentials through the environment:

   ```bash
   python3 -m pip install -r requirements.txt
   export HRMS_E2E_ENABLED=1
   export HRMS_ADMIN_EMAIL='admin-test@example.test'
   export HRMS_ADMIN_PASSWORD='use-a-test-only-password'
   export HRMS_EMPLOYEE_EMAIL='employee-test@example.test'
   export HRMS_EMPLOYEE_PASSWORD='use-a-test-only-password'
   pytest
   ```

4. To run Chrome visibly, set `HRMS_HEADLESS=0`. The default is headless.

The test runner writes `report.html` in this directory. Do not commit credentials or run the suite against production data.

## Coverage and limitations

The browser tests cover successful and invalid login, logout, role restrictions, employee account creation, update and deletion, required-field validation, employee search and status filtering, profile controls, roster navigation, and report preview, printing, and CSV export.

Laravel feature tests also exercise database-backed attendance, leave, shifts, departments, payroll, finance transactions, profile-photo uploads, and role permissions. They verify that three consecutive scheduled absences mark an active employee inactive, while a present day or approved leave breaks the streak. The reports are generated from saved application records; there is no separate report table. The Selenium photo test currently checks the PNG upload control, while the Laravel profile test verifies an actual upload.

Run the browser suite only against a disposable database. Use the Laravel feature suite for isolated backend verification:

```bash
cd 03_LARAVEL_SOURCE_CODE/laravel_project
php artisan test
```
