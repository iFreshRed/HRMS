# HRMS Database Design Outline (starter)

Suggested tables for the core modules. Adjust to your own design.

| Table | Key columns | Relationships |
|-------|-------------|---------------|
| users | id, name, email, password, role (admin/hr/employee) | has one employee |
| departments | id, name, description | has many employees |
| employees | id, user_id, department_id, employee_no, first_name, last_name, position, hire_date, status, photo | belongs to user, department |
| attendances | id, employee_id, date, time_in, time_out, status | belongs to employee |
| leave_types | id, name, days_allowed | has many leave_requests |
| leave_requests | id, employee_id, leave_type_id, start_date, end_date, reason, status, approved_by | belongs to employee, leave_type |
| payrolls | id, employee_id, period_start, period_end, basic_pay, deductions, allowances, net_pay | belongs to employee |

Use foreign keys with constraints and run payroll generation inside DB::transaction().
