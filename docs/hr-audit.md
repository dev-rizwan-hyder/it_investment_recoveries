# HR Module Audit Report

> **Audit date:** 2026-12-19, on commit `dff9740` (`master`). This is a snapshot: file and line references are to that commit.
>
> **Since then, on branch `fix/hr-critical`:** F1–F4 and F9–F11 are fixed. F12 is partly fixed: corrections accept only Present or Absent, and check-out needs a check-in. F19 is fixed. F25 is fixed.
>
> **Corrections to the audit:**
> - Permanent deletion is in `TrashController` (single, bulk and empty trash), not `EmployeesController`.
> - The two attendance rows of a trashed employee are not orphans for a foreign key, because the trashed employee row still exists.
> - Missed by the audit, now fixed: on the 29th–31st, opening a shorter month on the attendance sheet showed the following month; and total stay left out breaks.

**The HR module is an admin-only record-keeping tool, not yet an HR management system.** Employee records, daily attendance and manual payslips exist. Leave, performance and recruitment do not. It is at about 25% of the full HR scope, and about 50% for the parts that were attempted.

Most urgent:
1. **Evening attendance is saved under the wrong day.**
2. **Correcting an attendance time produces negative hours**, which then appear in payroll.
3. **Permanently deleting an employee erases their paid payroll history.**

**How it was checked:** by reading the code and running read-only queries on the local database, then testing the HR pages and actions in a separate copy with a throwaway database. The production server and mobile layouts were not checked.

## A. Overview

- **Architecture:** Laravel 13, with controllers, Eloquent models and Blade views. There are no HR services, Form Requests or policy classes.
- **Access:** 54 HR-related routes, all behind `auth` and `admin`.
- **Main controllers:**
  - [EmployeesController](../app/Http/Controllers/Admin/EmployeesController.php), [AttendanceController](../app/Http/Controllers/Admin/AttendanceController.php), [PayrollController](../app/Http/Controllers/Admin/PayrollController.php)
  - [DepartmentController](../app/Http/Controllers/Admin/DepartmentController.php), [PolicyController](../app/Http/Controllers/Admin/PolicyController.php), [TimeTrackingController](../app/Http/Controllers/Admin/TimeTrackingController.php)
  - [ReportController](../app/Http/Controllers/Admin/ReportController.php), for the employee report
- **Local data:** 3 employees (2 in trash), 3 attendance rows (each under a minute long), 5 departments, 3 policies, 0 payrolls and 0 locations. The module has barely been used.
- **Links to other modules:** intake and repair forms list active employees but store the name as text, with no link to the employee record.

## B. Feature Inventory

| Area | Feature | Status | Evidence |
|---|---|---|---|
| Employees | Add, with 4-step form and signatures | PARTIAL | Works, but has no department, job title, salary or bank field |
| | Edit | BROKEN | Saving without changes deletes employment type, the signed name and the policy signing time |
| | View, list, filter, move to trash | COMPLETE | Pages load and filters work |
| | Status | PARTIAL | Only a "resigned" checkbox, with no date or reason |
| | Automatic ID (EMP-001) | PARTIAL | Ignores trashed employees (see F7) |
| | Emergency contact, education, references | COMPLETE | Stored as JSON, not searchable |
| | Employee history, reporting manager | MISSING | |
| Organization | Departments | PARTIAL | List, add, edit and delete work, but no form assigns an employee to one |
| | Job titles | BROKEN | The `Designation` model and table don't exist |
| | Organization chart | MISSING | |
| Attendance | Check in, break, resume, check out | PARTIAL | Wrong day in the evening |
| | Corrections | BROKEN | Negative hours |
| | Mark absent, with reason | COMPLETE | |
| | Bulk "Select All / Mark Present" | BROKEN | The checkbox has no JavaScript |
| | Monthly PDF | PARTIAL | Status only, no hours; "ADCC" branding; logo file missing |
| | Working hours report | UNUSED | No route, and its view is missing |
| | Late, early departure, overtime, shifts, holidays, approvals | MISSING | |
| | GPS locations | UNUSED | Locations can be assigned, but attendance never checks them |
| Leave | Everything | MISSING | Four unused columns; no model, table, route or form |
| Payroll | Manual payslip | PARTIAL | Arithmetic is correct; every amount is typed in |
| | Mark paid, filter, print slip | COMPLETE | |
| | Salary records and history, batch payroll, editing | MISSING | |
| Recruitment | Vacancies, candidates, interviews | MISSING | The "application" form creates an employee directly |
| Performance | Everything | MISSING | |
| Training | Programs, courses, schedules | MISSING | Only skills and certifications as text |
| Documents | Photo and signatures | PARTIAL | Publicly reachable |
| | CNIC scans, contracts, certificates, expiry, verification | MISSING | CNIC is a text field only |
| Policies | Add, edit, sign at hiring | COMPLETE | |
| Reports | Employee report, print, CSV | PARTIAL | Filters by date, but department is always blank |
| Notifications | HR emails, alerts, activity log | MISSING | |
| Tests | HR tests | MISSING | None |

**Attendance is entered manually** by an admin. There is no employee self check-in or device integration.

**Payroll is salary-slip record-keeping, not payroll processing.** Attendance is shown on the form but never changes the pay.

## C. Database Structure

All tables use an auto-increment `id` primary key and nullable `created_at` / `updated_at`. All except `locations`, `employee_location` and `users` also have `deleted_at`.

| Table | Purpose and main columns | Keys and indexes | Problems |
|---|---|---|---|
| `employees` | Personal data, plus `application_data` (JSON). `is_resigned` and `sort_order` default to 0 | Indexes on department, designation and project; **no foreign keys** | Every other data column is nullable; no unique rule on ID, email or CNIC |
| `attendances` | `employee_id` and `attendance_date` required; times, hours, `entries` (JSON) | `policy_id` foreign key (set null) | **No foreign key to employees**; no unique employee + date |
| `payrolls` | Pay period, earnings, deductions, net, status. Amounts default to 0, status to Pending | Unique `payroll_number`; employee foreign key (**cascade delete**); indexes on month and status | No unique employee + period; `created_by` has no foreign key |
| `departments` | `department` (required) | Unique name | |
| `policies` | Policy text, `sections` (JSON) | Unique `policy_id` | Department stored as text |
| `locations` | Name, coordinates, `radius` (default 200) | None | Empty |
| `employee_location` | Links employees to locations | Two foreign keys (cascade) | No unique pair |
| `users` | Login, `role` (default `user`) | Unique email | No link to `employees` |

**Employee fields:**
- **Set by the forms:** ID, name, father's name, email, CNIC, mobile, date of birth, joining date, photo, comment, resigned flag and the application JSON.
- **Never set by any form:** department, designation, project, bank account, age, education column, tenure, deployment area and site, `employee_status`, all leave columns and `sort_order`. Several still appear on the profile report as blanks.

**Integrity problems:**
- [Employee.php](../app/Models/Employee.php) points to five models that don't exist: `Designation`, `Project`, `Leave`, `EmployeeSalary` and `CompanyBank`. Using any of them crashes.
- One trashed employee (id 21) has department ID 565, which doesn't exist.
- Two attendance rows belong to trashed employees.
- The repo has no migration that creates `employees`, `attendances`, `departments` or `policies`. A fresh install can't be built from the code.

## D. Workflows

- **Hiring:** admin fills in the form → policy and applicant signatures → employee is active immediately. There is no approval or login account.
- **Attendance:** admin opens the sheet → clicks today's cell → checks in, takes breaks, checks out → hours are calculated at checkout.
- **Leave:** no workflow. An admin can only mark someone absent.
- **Payroll:** choose employee and dates → attendance summary loads → admin types all amounts → slip is created → mark paid. Non-cancelled payroll also feeds the Profit & Loss report.
- **Leaving:** tick "resigned". The employee disappears from attendance but still appears in payroll.
- **Deletion:** trash → restore or permanently delete. Deleted payroll and attendance records can't be restored on screen.

## E. Roles and Permissions

Only two roles exist:

| Role | Accounts | HR access |
|---|---|---|
| `admin` | 1 | Everything, including salaries and permanent deletion |
| `user` (customers) | 31 | None |

There is no Super Admin, HR Admin, HR Manager, Department Manager or Employee role. The [backend enforces access](../app/Http/Middleware/AdminMiddleware.php): guests and customers were blocked on every HR route tested.

## F. Issues and Bugs

**Critical**
1. **Wrong attendance day.** The sheet uses UTC while times use Denver. From 5 pm (6 pm in summer), the clickable cell is tomorrow. On the last evening of the month, no cell is clickable. `resources/views/admin/attendance/index.blade.php:91`
2. **Negative hours.** Correcting a record to 09:00–17:00 stored −8 hours. Payroll showed −8 when the record had no earlier hours. `AttendanceController.php:447`
3. **Payroll history lost.** Permanently deleting an employee removed their paid payroll and left attendance rows orphaned. `2026_12_11_000001_create_payrolls_table.php:14`

**High**

4. **Corrections ignored.** Existing working hours and check-in entries aren't updated, so payroll and the log keep the old values. `AttendanceController.php:437`
5. **Editing loses data.** The application JSON is replaced, not merged. `EmployeesController.php:350`
6. **Duplicate payroll accepted** for the same employee and period. `PayrollController.php:173`
7. **New employees can be blocked.** If the highest-numbered employee is in trash, the form reuses their ID, rejects it as taken, and the field is read-only. Found by reading the code, not by running it. `EmployeesController.php:64`
8. **Rehiring blocked.** A trashed employee's email and CNIC stay reserved. Deleted department names do too. `EmployeesController.php:84`

**Medium**

9. Break totals keep only the last break: 1.5 hours was stored as 1.0. `AttendanceController.php:148`
10. Overnight shifts record no hours.
11. Marking someone absent keeps their earlier hours, which still count in payroll. `AttendanceController.php:210`
12. The backend accepts any status text, future dates, resigned employees and checkout without check-in.
13. Global search never finds employees, because the missing `Designation` model causes a hidden error. `GlobalSearchController.php:182`
14. Cancelled payrolls can be marked paid. They also count in the payroll "total net" card and the employee report.
15. Deductions above gross are silently reduced to zero net pay. `PayrollController.php:167`
16. Four routes crash with a 500 error: `/admin/attendance/create`, and create, show and edit under `/admin/departments`. `routes/web.php:616`
17. An invalid date of birth is accepted and then crashes the whole employee list.

**Low**

18. Payslips never show the department: the view reads `name`, but the column is `department`. `payrolls/slip.blade.php:82`
19. The profile report's default date range leaves out its first day. `EmployeesController.php:212`
20. The dashboard's "Active Staff" includes resigned employees. `DashboardController.php:114`
21. "Total Personnel" changes with the filters, while the cards beside it don't.
22. Employee and attendance pages never show their success messages.
23. If hiring validation fails, most application answers are lost.
24. The departments page runs an extra query per department (N+1), and the employee report has no pagination.
25. The hours calculation is duplicated in four places, with different break results.

**Tests:** of 19 existing tests, 7 passed and 12 couldn't run because the machine's PHP has no SQLite driver. None of them cover HR features.

## G. Missing Features

- Leave management
- Salary structure and history
- Employee self-service
- HR roles
- Document management
- Holidays, shifts and overtime
- Notifications and audit log
- Recruitment, performance and training

## H. Security Audit

| Severity | Finding |
|---|---|
| High | **Signatures and photos are in the public web folder**, with no login check. Signature names combine the employee ID and a timestamp. `EmployeesController.php:184` |
| High | **Script injection through a link.** A crafted `?tab=` value on the profile report ran code in a real browser, so a malicious link could act as the admin. `employees/profile-report.blade.php:24` |
| High | **Script injection through an employee name** on the attendance sheet, also confirmed. An ordinary name like O'Brien breaks the click. `attendance/index.blade.php:95` |
| High | **Default admin password in the code** (see `database/seeders/AdminUserSeeder.php`). Not tested against any live account. |
| Medium | Photo upload keeps the original extension, so an image named `.html` was saved publicly. `.php` was rejected. `EmployeesController.php:120` |
| Medium | No login attempt limit, and one admin login exposes all HR data |
| Medium | CNIC, driver's license and bank details are unencrypted, and access isn't logged |
| Low | Attendance errors return internal messages to the browser |

**No problem found:** CSRF protection is active, no SQL injection was seen in the HR queries, and the employee and payroll forms limit which fields can be saved.

## I. Completion Assessment

| Area | % | Area | % |
|---|---|---|---|
| Employee records | 60 | Recruitment | 5 |
| Departments | 50 | Performance | 0 |
| Attendance | 50 | Training | 5 |
| Leave | 0 | Documents | 15 |
| Payroll | 40 | Roles | 15 |
| Reports | 50 | Notifications and audit log | 0 |

**The average is about 24%.** These percentages are a judgment from the findings above, with every area weighted equally.

## J. Recommended Improvements

1. **Priority 1, critical bugs and security:** fix F1–F8 and the High security items. Move HR files to private storage, and change the default password if it was ever used.
2. **Priority 2, essential features:** department and job title on employee forms, salary records, leave management, HR roles, database constraints and the missing migrations.
3. **Priority 3, workflow:** employee logins linked to records, attendance-based pay, overtime and holidays, payroll approval, notifications, audit log and HR tests.
4. **Priority 4, UI:** success messages, working bulk attendance, kept form answers, correct PDF branding and accurate dashboard cards.
5. **Priority 5, optional:** recruitment, performance, training, GPS or biometric check-in and an organization chart.

## K. Final Checklist

**Working**
- [x] Employee list, profile, filters, trash and restore
- [x] Emergency contacts, education and references
- [x] Marking absences
- [x] Payslip arithmetic, printing and mark as paid
- [x] Policies with signatures
- [x] Admin-only access

**Partial**
- [ ] Adding employees, status and ID generation
- [ ] Departments
- [ ] Daily check-in and monthly PDF
- [ ] Payroll
- [ ] Employee report and CSV
- [ ] Photo and signature storage

**Broken**
- [ ] Editing employees without losing data
- [ ] Attendance corrections
- [ ] Evening attendance
- [ ] Bulk attendance
- [ ] Job titles
- [ ] Employee results in global search
- [ ] Four crashing routes

**Unused**
- [ ] GPS locations
- [ ] Working hours report
- [ ] Leave columns

**Missing**
- [ ] Leave management
- [ ] Salary history and batch payroll
- [ ] Overtime, shifts and holidays
- [ ] HR documents
- [ ] HR roles and employee self-service
- [ ] Recruitment, performance and training
- [ ] Notifications and audit log
- [ ] HR tests
