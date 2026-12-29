# HR Payroll

Laravel 12 HR/payroll application with role-based access, employee records, attendance, leave approvals, monthly payroll, payslips, private employee documents, reports, Google sign-in, and Razorpay test-mode payments.

## Requirements

- PHP 8.2+
- Composer
- PHP extensions required by Laravel, including PDO SQLite for the default local setup
- MySQL/MariaDB can be used instead of SQLite for deployment

## Local setup (SQLite)

1. Copy `.env.example` to `.env`.
2. Set `ADMIN_EMAIL` and a strong `ADMIN_PASSWORD` (at least 8 characters).
3. Configure Google and Razorpay credentials as described below, or leave them blank until needed.
4. Run:

       composer install
       php artisan key:generate
       php artisan migrate --seed
       php artisan serve

5. Open `http://127.0.0.1:8000/login`.

The SQLite database path in `.env.example` is `database/database.sqlite`. Create the empty file first if it does not exist:

    New-Item -ItemType File database\database.sqlite

To add local demo employees, HR and Accounts users, run:

    php artisan db:seed --class="Database\Seeders\DemoSeeder"

Demo HR, Accounts and employee users use password `Demo@12345`. The admin login is the email/password configured by `ADMIN_EMAIL` and `ADMIN_PASSWORD`.

For MySQL, set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`, and create the database before migrating.

## Roles

| Role | Main access |
| --- | --- |
| Admin | User/role administration and all HR/payroll areas |
| HR | Employees, departments, companies, attendance, leave decisions, payroll and HR reports |
| Accounts | Payroll, payslips, payroll reports and Razorpay demo payments |
| Employee | Own leave requests, payslips and private documents |

Admins can create and update logins under **User access**. Employees added from the employee form get an employee login automatically.

## Workflows

- **Employees:** create employee login, assign department/company, maintain salary components and active status.
- **Attendance:** mark daily attendance or import `.xlsx` / `.csv` with `code`, `date` (`YYYY-MM-DD`), and `status` (`present`, `absent`, `half`) columns. The first row is treated as a header.
- **Leave:** employees submit future-dated requests; HR approves/rejects pending requests. Overlapping pending/approved requests are rejected.
- **Payroll:** choose a month, generate/re-generate payslips, view individual payslips, print/save as PDF, and download CSV.
- **Documents:** employee and HR can upload private PDF/JPG/PNG documents up to 5 MB. Employees can only view/download their own.
- **Reports:** monthly payroll, attendance and leave reports with CSV downloads. Accounts users see payroll reports only.
- **Payments:** Razorpay orders are for demo/expense collection only; they do not transfer salaries.

Payroll calculations are deliberately simplified: calendar-day LOP, PF at 12% of earned basic up to the configured wage cap, ESI contribution using the current code threshold/rate, and employee-entered PT/TDS. Validate applicable statutory rules with a qualified payroll professional before using this for real salary disbursement.

## Google sign-in

Create a Google OAuth web client and add the callback URL below to its authorized redirect URIs:

    http://127.0.0.1:8000/auth/google/callback

Set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI` in `.env`. Google sign-in only authenticates an existing user whose Google email is verified; it does not create accounts or assign roles.

## Razorpay test mode

Create test-mode API keys in the Razorpay dashboard and set `RAZORPAY_KEY` and `RAZORPAY_SECRET` in `.env`. The app creates an order server-side, verifies the checkout signature, checks the payment against Razorpay, and captures an authorized payment before marking it paid. Do not use live keys for local testing.

## API

Send `Accept: application/json`. `POST /api/login` returns a bearer token; authenticated routes accept `Authorization: Bearer <token>`. Tokens expire after 24 hours.

## Validation

Run the feature suite with:

    php artisan test

The test suite uses an in-memory SQLite database and covers role access, leave overlap, payroll regeneration/LOP, private document authorization, and Razorpay test-mode verification.
