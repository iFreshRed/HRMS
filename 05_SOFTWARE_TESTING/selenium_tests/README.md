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

The tests cover sign-in/out, access control, account-creation form validation, profile controls, roster pages, and the dashboard's reports presentation section. The reports section is currently a prototype; these checks do not prove report generation. The app does not yet provide database-backed attendance, payroll, report generation, department CRUD, or full employee CRUD. Those flows are recorded as open scope gaps in the project documentation rather than treated as passing tests.
