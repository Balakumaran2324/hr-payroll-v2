# HR Payroll System — Project and Technical Guide

## 1. Purpose

This application manages core HR and payroll operations for an organization:

- Role-based sign-in for Admin, HR, Accounts, and Employee users
- Employee profiles, departments, and companies
- Daily attendance and spreadsheet imports
- Leave requests and approval
- Monthly payroll calculation and payslips
- Employee document uploads
- Payroll, attendance, and leave reports
- Google OAuth sign-in
- Razorpay test-mode order collection

The project is built with Laravel 12 and PHP 8.2+. The UI uses server-rendered Blade templates.

## 2. Roles and permissions

| Role | Main capabilities |
| --- | --- |
| Admin | Manage user access and roles; access all HR and payroll features |
| HR | Manage employee, department, and company records; attendance; leave decisions; payroll; HR reports; employee documents |
| Accounts | Payroll, payslips, payroll reports, and Razorpay demo payments |
| Employee | View personal payslips and documents; submit personal leave requests |

Authorization is enforced by route middleware and request/controller checks. Hiding a link in the navigation is not the security boundary.

### User provisioning

- Admin/HR/Accounts users are created or assigned roles from **User access** by an administrator.
- Employees are created in the **Employees** module. Saving an employee creates or updates the associated user login.
- Google sign-in authenticates an existing user with a verified email address. It does not create accounts or assign roles.

## 3. User workflows

### 3.1 Admin setup

1. Sign in with the administrator account configured by `ADMIN_EMAIL` and `ADMIN_PASSWORD`.
2. Open **User access** to create HR and Accounts logins or change staff roles.
3. Configure departments and companies, then give HR the employee-management work.
4. Review payroll and reports with Accounts.

Use the Employees module—not User access—to provision an employee, because an employee login must be linked to an employee profile.

### 3.2 HR onboarding

1. Create a department and, if applicable, a company.
2. Create an employee with a unique email and employee code.
3. Enter designation, joining date, salary components, and active status.
4. The system creates the linked employee login.
5. Upload supporting PDF/JPG/PNG documents on the employee profile when needed.

### 3.3 Attendance

- Select a date and mark each active employee as present, absent, half-day, or not marked.
- Save the attendance. Re-saving a date updates the employee/date record rather than creating a duplicate.
- To import a sheet, use columns `code`, `date` (`YYYY-MM-DD`), and `status` (`present`, `absent`, `half`). The first row is treated as a header.
- Import accepts `.xlsx`, `.csv`, and `.txt` files up to 2 MB. Invalid rows are skipped and their row numbers are reported.

### 3.4 Leave

1. An employee requests leave with a future start/end date, leave type, and reason.
2. The system validates the range and rejects overlaps with pending or approved leave.
3. HR reviews pending requests and approves or rejects them.
4. Payroll uses approved unpaid leave as loss-of-pay input.

### 3.5 Payroll and payslips

1. HR or Accounts selects a month and generates payroll.
2. Payroll uses active employees who joined on or before that month’s end.
3. It combines attendance, approved unpaid leave, and days before the joining date to calculate loss-of-pay (LOP) days.
4. A payslip is created or updated for each employee/month. Re-running payroll updates the existing payslip for that month.
5. Accounts/HR can review payroll, export a CSV, and open a payslip. Employees can view only their own payslips.
6. Payslips can be printed or saved to PDF from the browser.

### 3.6 Reports

Monthly reports are available for:

- Payroll
- Attendance
- Leaves

Reports are paginated in the UI and can be downloaded as CSV. Accounts can access payroll reports; HR/Admin can access all three report types.

### 3.7 Employee documents

- Employees can upload and download their own documents.
- HR/Admin can upload, download, and delete employee documents from the employee profile.
- Accepted formats: PDF, JPG, JPEG, PNG. Maximum size: 5 MB.
- Files are stored on the private local disk and downloaded through an authenticated, ownership-checked route.

### 3.8 Razorpay demo payments

The Payments page creates a Razorpay order using server-side credentials. When checkout returns, the application:

1. Verifies the checkout HMAC signature.
2. Confirms the payment belongs to the stored order and matches its amount/currency.
3. Captures an authorized payment when necessary.
4. Marks the local order paid only after successful provider confirmation.

Use Razorpay **test-mode** keys only for demo testing. These payments collect money; they are not salary transfers.

## 4. Technical architecture

### Request flow

`Browser/API → Route middleware → Form Request validation → Controller → Service → Eloquent model/database → Blade/JSON response`

- **Routes:** `routes/web.php` and `routes/api.php`
- **Middleware:** `app/Http/Middleware/RoleMiddleware.php`, `HrOnly.php`, and `ApiToken.php`
- **Form Requests:** reusable validation and authorization in `app/Http/Requests/`
- **Controllers:** translate HTTP requests into service calls and responses
- **Services:** business operations in `app/Services/`
- **Models:** Eloquent entities and relationships in `app/Models/`
- **Migrations/seeders:** schema changes and local/demo data in `database/`
- **Views:** server-rendered pages in `resources/views/`

### Main services

- `EmployeeService`: creates/updates employee and linked user records inside a database transaction.
- `DepartmentService` / `CompanyService`: CRUD operations and relationship-safe deletion.
- `AttendanceService`: date-keyed attendance upserts and spreadsheet import validation.
- `LeaveService`: overlap validation and serialized employee-level leave creation/decisions.
- `PayrollService`: monthly LOP and deduction calculation; upserts one payslip per employee/month.
- `PaymentService`: Razorpay order creation, signature/provider verification, and capture.
- `ReportService`: monthly report queries.
- `UserAdministrationService`: administrator-only role/account management.

## 5. Data model overview

- `users`: credentials, role, legacy HR flag, and expiring hashed API token.
- `employees`: employee profile, department/company, joining date, active flag, and salary components.
- `departments`, `companies`: organizational records.
- `attendances`: one record per employee/date.
- `leaves`: date range, type, reason, and pending/approved/rejected status.
- `payslips`: one record per employee/month with gross, LOP, deductions, and net pay.
- `employee_documents`: private file metadata and uploader.
- `payments`: Razorpay order/payment IDs, amount, purpose, and payment status.

## 6. Payroll rules and limitations

The current implementation uses simplified payroll assumptions:

- LOP is calculated per calendar day.
- Absence, half-day attendance, unpaid leave, and pre-joining dates are combined by date so a date is not double-counted.
- PF uses 12% of earned basic with a 15,000 wage cap.
- ESI uses a 21,000 gross threshold and a 0.75% employee contribution calculation.
- Professional tax and TDS are entered per employee and applied when earnings are non-zero.

These are application rules, not a guarantee of statutory compliance. Confirm current Indian tax, PF, ESI, professional-tax, rounding, wage-base, and state-specific rules with a qualified payroll professional before using the output for real salary disbursement.

## 7. Setup and configuration

### Local SQLite

1. Copy `.env.example` to `.env`.
2. Set `ADMIN_EMAIL` and a strong `ADMIN_PASSWORD`.
3. Create `database/database.sqlite` if it does not exist.
4. Run:

       composer install
       php artisan key:generate
       php artisan migrate --seed
       php artisan serve

5. Open `http://127.0.0.1:8000/login`.

To add local demo employees, HR, and Accounts users:

    php artisan db:seed --class="Database\Seeders\DemoSeeder"

The demo HR/Accounts/employee password is `Demo@12345`. The admin password is the one configured locally in `.env`.

### Google OAuth

Configure a Google OAuth web client and authorize this callback URL:

    http://127.0.0.1:8000/auth/google/callback

Set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI` in `.env`. For a deployed HTTPS host, use that host in both Google Console and `GOOGLE_REDIRECT_URI`.

### Razorpay

Set `RAZORPAY_KEY` and `RAZORPAY_SECRET` to Razorpay test credentials in `.env`. Do not put credentials in source files or commit `.env`. Clear Laravel’s cached configuration after changing environment values:

    php artisan optimize:clear

### MySQL deployment

For MySQL/MariaDB, set `DB_CONNECTION=mysql` and the `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` values in `.env`; create the database and run `php artisan migrate --seed`.

## 8. API overview

Send `Accept: application/json`.

- `POST /api/login`: authenticate and receive a bearer token.
- Authenticated API routes use `Authorization: Bearer <token>`.
- Tokens expire after 24 hours; `POST /api/logout` revokes the current token.
- Employee, payslip, leave, company, and department routes are defined in `routes/api.php` and protected by token/role middleware.
- Leave submission requires an Employee role and a linked employee profile.

## 9. Testing and operations

Run the automated feature suite:

    composer test

The suite uses in-memory SQLite and currently covers role access, account provisioning, employee create/update, leave overlap, API leave authorization, payroll regeneration/LOP, attendance upserts/imports, private document authorization, and Razorpay order verification/capture.

Useful commands:

    php artisan migrate
    php artisan db:seed --class="Database\Seeders\DemoSeeder"
    php artisan route:list
    php artisan optimize:clear

Do not use `php artisan migrate:fresh` on a database containing data; it drops all tables.

## 10. Production checklist

- Use HTTPS and secure, least-privilege Google/Razorpay credentials.
- Keep `.env`, database backups, uploaded documents, and logs out of public/source control.
- Use MySQL/MariaDB with scheduled backups for production rather than the local SQLite demo file.
- Set `APP_DEBUG=false` and a production `APP_ENV`.
- Restrict admin account creation and periodically review role assignments.
- Configure appropriate file upload limits, storage backups, and retention/deletion policy.
- Have payroll calculations reviewed for applicable laws before processing real salaries.
- Add operational monitoring, backup-restore drills, and provider webhook reconciliation before production use.
