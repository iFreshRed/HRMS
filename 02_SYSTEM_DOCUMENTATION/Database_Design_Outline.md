# PeopleSphere database design

This outline describes the current Laravel schema. The migrations in `03_LARAVEL_SOURCE_CODE/laravel_project/database/migrations` are the source of truth.

## HRMS tables

| Table | Purpose and important columns |
|---|---|
| `users` | Admin, staff, and employee accounts. Includes `role`, `employee_number`, `department`, first/middle/last name, contact and address details, gender, position, payroll group, monthly salary rate, and employment information. Email and non-null employee numbers are unique. |
| `departments` | Department name, code, description, status, color, and optional staff assignment. A staff account can be assigned to only one department. |
| `positions` | Reusable employee position names linked to `users.position_id`; the existing `job_title` is kept in sync for compatibility. |
| `payroll_groups` | Reusable employee payroll categories linked to `users.payroll_group_id`. The initial groups are Probationary, Regular, and Part-time. |
| `company_holidays` | Company-designated holiday name, date, and type, shown alongside Philippine national holidays in employee calendars. |
| `employee_shifts` | Employee work assignments by date, including start/end times, break times, task, and notes. |
| `attendance_records` | Time-in/time-out and status for an employee. It can link to one scheduled shift and records who entered it. |
| `leave_requests` | Employee leave requests and drafts, including dates, reason, status, reviewer, and review time. Draft details can be incomplete. |
| `payroll_records` | Employee pay-period records with manually entered gross pay, other deductions, PHIC, HDMF, calculated net pay, payment status, and the account that recorded them. One employee cannot have duplicate records for the same period. |
| `finance_transactions` | Department income and expense entries, including category, payee, amount, date, and the account that recorded them. |

## Main relationships

- `users.id` has many `employee_shifts.user_id`, `attendance_records.user_id`, `leave_requests.user_id`, and `payroll_records.user_id` records.
- `departments.staff_user_id` points to the staff account in `users.id`. The unique constraint allows at most one department per staff account; deleting that account clears the assignment.
- `employee_shifts.id` can be linked to one `attendance_records.employee_shift_id`.
- `positions.id` and `payroll_groups.id` can be assigned to many `users` records; deleting either master record clears the corresponding employee assignment.
- `company_holidays` are date-based calendar entries and do not replace the configured Philippine national holiday list.
- `users.id` can be the optional reviewer or recorder on leave, attendance, payroll, and finance records.
- `departments.id` has many `finance_transactions.department_id` records.
- Deleting an employee removes their shifts, attendance, leave, and payroll records. Department transactions are removed with their department.

Staff accounts use the `users` table with `role = 'staff'`; there is no separate staff-account table. Employee department names are also stored in `users.department` for use in employee workspaces.

## Payroll amounts

The employee salary rate is monthly reference data; payroll gross pay is entered manually for each pay period. Other deductions, PHIC, and HDMF are also entered manually. Net pay is calculated as gross pay minus those three amounts, and the system rejects a record when total deductions exceed gross pay.

## Attendance status rule

When an administrator or department staff member records an employee as `Absent`, the system checks the employee's latest scheduled workdays. Three scheduled days in a row marked `Absent` with no approved leave covering those dates changes an `Active` employee's status to `Inactive`. Non-scheduled calendar days do not count. The system does not automatically reactivate an employee if an attendance record is later corrected; an administrator must review and change the employment status if needed.

## Laravel support tables

The schema also includes `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, and Laravel's `migrations` table.

## Database setup

`04_DATABASE/database_backup.sql` contains the MySQL schema and no application records. It includes table drop statements, so importing it can delete existing table data. Use Laravel migrations for normal setup and schema updates; back up data before importing the SQL file.
