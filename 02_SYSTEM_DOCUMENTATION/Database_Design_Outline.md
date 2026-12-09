# PeopleSphere database design (as built)

This outline reflects the Laravel migrations in `03_LARAVEL_SOURCE_CODE/laravel_project/database/migrations`. It documents the current schema, not the unimplemented modules shown in parts of the dashboard.

## Application tables

| Table | Important columns | Relationships and constraints |
|---|---|---|
| `users` | `id`, `name`, `email`, `email_verified_at`, `password`, `role`, `employee_number`, `date_of_birth`, `department`, `profile_photo_path`, timestamps | `email` and non-null `employee_number` are unique. One user has many leave requests and shifts. Department is a nullable string, not a separate department record. |
| `leave_requests` | `id`, `user_id`, `leave_type`, `start_date`, `end_date`, `days_requested`, `reason`, `status`, `reviewed_by`, `reviewed_at`, timestamps | `user_id` references `users.id` and cascades on delete. Nullable `reviewed_by` references `users.id` and becomes null if the reviewer is deleted. Drafts may have incomplete leave details. |
| `employee_shifts` | `id`, `user_id`, `shift_date`, `start_time`, `end_time`, `notes`, timestamps | `user_id` references `users.id` and cascades on delete. Indexed by employee and shift date. |

## Laravel support tables

Migrations also create `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, and `failed_jobs`. Laravel creates the `migrations` table when migrations are run. These support authentication, sessions, cache, queues, and migration tracking; they are not HR domain entities.

## Relationship summary

- `users.id` 1-to-many `leave_requests.user_id`
- `users.id` 1-to-many `leave_requests.reviewed_by` (optional reviewer)
- `users.id` 1-to-many `employee_shifts.user_id`

## Current limits

- There is no `departments` table; permitted department labels are defined in application configuration and stored on `users`.
- Attendance, payroll, and reports do not currently have persistent domain tables or complete database-backed workflows.
- The database backup is schema-only and contains no employee records or credentials. Create the database first, then import the SQL file or run Laravel migrations.
