# HR Payroll System — திட்ட மற்றும் தொழில்நுட்ப வழிகாட்டி

## 1. இந்த project எதற்காக?

இந்த application ஒரு நிறுவனத்தின் முக்கிய HR மற்றும் payroll வேலைகளை நிர்வகிக்கிறது:

- Admin, HR, Accounts, Employee login மற்றும் role-based permissions
- Employee profiles, departments, companies
- தினசரி attendance மற்றும் spreadsheet import
- Leave request மற்றும் approval
- மாத payroll கணக்கீடு மற்றும் payslips
- Employee ஆவணங்களை upload செய்தல்
- Payroll, attendance, leave reports
- Google OAuth sign-in
- Razorpay test-mode order/payment demo

இது Laravel 12, PHP 8.2+ மற்றும் server-rendered Blade pages பயன்படுத்துகிறது.

## 2. Roles மற்றும் permissions

| Role | முக்கிய அனுமதிகள் |
| --- | --- |
| Admin | User/role நிர்வாகம்; அனைத்து HR மற்றும் payroll பகுதிகளுக்கும் அணுகல் |
| HR | Employee, department, company, attendance, leave approval, payroll, HR reports, employee documents |
| Accounts | Payroll, payslips, payroll reports, Razorpay demo payments |
| Employee | தன் payslips/documents பார்ப்பது; தன் leave request அனுப்புவது |

Permission-கள் route middleware மற்றும் request/controller சரிபார்ப்புகளில் enforce செய்யப்படுகின்றன. Navigation-ல் link மறைப்பது மட்டும் security boundary அல்ல.

### User account உருவாக்குவது

- Admin/HR/Accounts login-களை Admin, **User access** பகுதியில் உருவாக்கலாம் அல்லது role மாற்றலாம்.
- Employee login-ஐ **Employees** பகுதியில் profile உருவாக்கும்போது அமைப்புடன் இணைத்து உருவாக்கலாம்.
- Google sign-in, verified email உள்ள ஏற்கனவே உள்ள user-ஐ மட்டுமே login செய்யும். புதிய account அல்லது role தானாக உருவாக்கப்படாது.

Employee profile இல்லாத orphan employee login வராமல் இருக்க, employee-ஐ User access-இல் அல்ல; Employees module-இல் உருவாக்கவும்.

## 3. பயனர் workflow

### 3.1 Admin ஆரம்ப அமைப்பு

1. `ADMIN_EMAIL`, `ADMIN_PASSWORD` மூலம் அமைக்கப்பட்ட Admin account-ல் login செய்யவும்.
2. **User access** வழியாக HR மற்றும் Accounts logins உருவாக்கவும்; தேவையான role-களை வழங்கவும்.
3. Departments மற்றும் companies அமைக்கவும்.
4. HR-க்கு employee onboarding கொடுத்து, Accounts-க்கு payroll/reports வழங்கவும்.

### 3.2 HR employee onboarding

1. முதலில் department; தேவையெனில் company உருவாக்கவும்.
2. தனித்துவமான email மற்றும் employee code உடன் Employee profile உருவாக்கவும்.
3. Designation, joining date, சம்பளக் கூறுகள், active status நிரப்பவும்.
4. Save செய்தால் அதனுடன் தொடர்புடைய employee login உருவாகும்.
5. தேவையான PDF/JPG/PNG supporting documents-ஐ employee profile-ல் upload செய்யலாம்.

### 3.3 Attendance

- தேதியைத் தேர்ந்தெடுத்து ஒவ்வொரு active employee-க்கும் Present, Absent, Half-day அல்லது Not marked அமைக்கவும்.
- Save செய்தால் அதே employee/date-க்கான பதிவு புதுப்பிக்கப்படும்; duplicate row உருவாகாது.
- Spreadsheet import-க்கு `code`, `date` (`YYYY-MM-DD`), `status` (`present`, `absent`, `half`) columns பயன்படுத்தவும். முதல் row header எனக் கருதப்படும்.
- `.xlsx`, `.csv`, `.txt` file-கள், அதிகபட்சம் 2 MB. தவறான rows skip செய்யப்பட்டு row number காட்டப்படும்.

### 3.4 Leave

1. Employee எதிர்கால start/end date, leave type, reason உடன் request அனுப்புகிறார்.
2. Date range validate செய்யப்படும்; pending அல்லது approved leave-ஐ overlap செய்தால் request நிராகரிக்கப்படும்.
3. HR pending request-ஐ approve/reject செய்கிறார்.
4. Approved unpaid leave, payroll LOP கணக்கீட்டில் சேர்க்கப்படும்.

### 3.5 Payroll மற்றும் payslips

1. HR அல்லது Accounts month தேர்வு செய்து payroll generate செய்கிறார்.
2. அந்த மாத முடிவுக்கு முன் அல்லது அதே நாளில் joining செய்த active employees payroll-ல் சேர்க்கப்படுவர்.
3. Attendance, approved unpaid leave, joining date-க்கு முந்தைய நாட்கள் ஆகியவை date அடிப்படையில் இணைத்து LOP நாட்கள் கணக்கிடப்படும்.
4. ஒவ்வொரு employee/month-க்கும் ஒரு payslip உருவாகும்; மீண்டும் generate செய்தால் duplicate உருவாக்காமல் அதே payslip update ஆகும்.
5. HR/Accounts payroll-ஐப் பார்த்து CSV export செய்யலாம். Employee தன் payslip-களை மட்டும் பார்க்க முடியும்.
6. Browser மூலம் payslip-ஐ print அல்லது PDF ஆக save செய்யலாம்.

### 3.6 Reports

மாத அடிப்படையில்:

- Payroll
- Attendance
- Leaves

Reports screen-ல் pagination உள்ளது; CSV download செய்யலாம். Accounts payroll report மட்டும் பார்க்கலாம்; HR/Admin மூன்று report வகைகளையும் அணுகலாம்.

### 3.7 Employee documents

- Employee தன் ஆவணங்களை upload/download செய்யலாம்.
- HR/Admin employee profile-ல் upload, download, delete செய்யலாம்.
- அனுமதிக்கப்பட்ட file வகைகள்: PDF, JPG, JPEG, PNG; அதிகபட்சம் 5 MB.
- Files private local storage-ல் வைக்கப்படும். Download-க்கு login மற்றும் ownership/role check அவசியம்.

### 3.8 Razorpay demo payment

Payments page server-side Razorpay order உருவாக்கும். Checkout முடிந்தபின்:

1. Checkout HMAC signature சரிபார்க்கப்படும்.
2. Payment சரியான stored order-க்கானதா, amount/currency பொருந்துகிறதா உறுதி செய்யப்படும்.
3. Authorized payment தேவைப்பட்டால் capture செய்யப்படும்.
4. Provider confirmation கிடைத்த பிறகே local order `paid` ஆகும்.

Demo-க்கு Razorpay **test-mode keys** மட்டுமே பயன்படுத்தவும். இந்த payment-கள் demo/collection-க்கானவை; salary transfer அல்ல.

## 4. தொழில்நுட்ப அமைப்பு

### Request flow

`Browser/API → Route middleware → Form Request validation → Controller → Service → Eloquent model/database → Blade/JSON response`

- **Routes:** `routes/web.php`, `routes/api.php`
- **Middleware:** `app/Http/Middleware/RoleMiddleware.php`, `HrOnly.php`, `ApiToken.php`
- **Form Requests:** `app/Http/Requests/`-ல் validation மற்றும் authorization விதிகள்
- **Controllers:** HTTP request-ஐ service call மற்றும் response-ஆக மாற்றும்
- **Services:** `app/Services/`-ல் business operations
- **Models:** `app/Models/`-ல் Eloquent entities மற்றும் relationships
- **Migrations/seeders:** `database/`-ல் schema மற்றும் local/demo data
- **Views:** `resources/views/`-ல் Blade pages

### முக்கிய Services

- `EmployeeService`: Employee மற்றும் linked user-ஐ database transaction-ல் create/update செய்கிறது.
- `DepartmentService` / `CompanyService`: CRUD மற்றும் தொடர்புடைய பதிவுகளைப் பாதுகாக்கும் delete.
- `AttendanceService`: employee/date அடிப்படையிலான attendance upsert மற்றும் sheet import.
- `LeaveService`: overlap validation; employee அடிப்படையில் serialize செய்யப்பட்ட leave create/decision.
- `PayrollService`: மாத LOP/deduction கணக்கீடு; employee/month payslip upsert.
- `PaymentService`: Razorpay order, signature/provider verification, capture.
- `ReportService`: மாத reports-க்கான query.
- `UserAdministrationService`: Admin மட்டும் பயன்படுத்தும் user/role நிர்வாகம்.

## 5. Database அட்டவணைகள்

- `users`: login, role, பழைய HR flag, expiry உடன் hash செய்யப்பட்ட API token.
- `employees`: employee profile, department/company, joining date, active status, salary components.
- `departments`, `companies`: நிறுவன அமைப்பு.
- `attendances`: employee/date அடிப்படையில் ஒரு பதிவு.
- `leaves`: date range, type, reason, pending/approved/rejected status.
- `payslips`: employee/month அடிப்படையில் gross, LOP, deductions, net.
- `employee_documents`: private file metadata மற்றும் upload செய்த user.
- `payments`: Razorpay order/payment ID, amount, purpose, payment status.

## 6. Payroll விதிகள் மற்றும் வரம்புகள்

தற்போதைய payroll implementation சில எளிமைப்படுத்தப்பட்ட assumptions பயன்படுத்துகிறது:

- LOP calendar-day அடிப்படையில்.
- Absence, half-day, unpaid leave, joining date-க்கு முந்தைய நாட்கள் ஆகியவை ஒரே தேதிக்கு இருமுறை கணக்கிடப்படாது.
- PF: earned basic-ன் 12%, 15,000 wage cap உடன்.
- ESI: gross 21,000 threshold மற்றும் 0.75% employee contribution கணக்கீடு.
- Professional tax மற்றும் TDS employee profile-ல் உள்ளீடு செய்யப்படும்; earnings பூஜ்யமில்லாதபோது பயன்படுத்தப்படும்.

இவை application கணக்கீட்டு விதிகள் மட்டுமே; சட்ட compliance உத்தரவாதம் அல்ல. உண்மையான சம்பளம் வழங்குவதற்கு முன் தற்போதைய இந்திய வரி, PF, ESI, professional tax, rounding, wage-base மற்றும் மாநில விதிகளை தகுதியான payroll நிபுணரிடம் உறுதிப்படுத்தவும்.

## 7. Setup மற்றும் configuration

### Local SQLite

1. `.env.example`-ஐ `.env` ஆக copy செய்யவும்.
2. `ADMIN_EMAIL`, வலுவான `ADMIN_PASSWORD` அமைக்கவும்.
3. `database/database.sqlite` இல்லையெனில் empty file உருவாக்கவும்.
4. Commands:

       composer install
       php artisan key:generate
       php artisan migrate --seed
       php artisan serve

5. `http://127.0.0.1:8000/login` திறக்கவும்.

Demo Employee, HR, Accounts users சேர்க்க:

    php artisan db:seed --class="Database\Seeders\DemoSeeder"

Demo HR/Accounts/Employee password `Demo@12345`. Admin password உங்கள் local `.env`-ல் அமைக்கப்பட்டது.

### Google OAuth

Google OAuth web client உருவாக்கி இந்த callback URL-ஐ அனுமதிக்கவும்:

    http://127.0.0.1:8000/auth/google/callback

`.env`-ல் `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` அமைக்கவும். HTTPS deployment-ல் production domain-ஐ Google Console-லும் `GOOGLE_REDIRECT_URI`-லும் பயன்படுத்தவும்.

### Razorpay

Razorpay test credentials-ஐ `.env`-ல் `RAZORPAY_KEY`, `RAZORPAY_SECRET` ஆக அமைக்கவும். Keys-ஐ source code-ல் எழுதவோ `.env`-ஐ commit செய்யவோ வேண்டாம். Environment மாற்றியபின் cached configuration clear செய்யவும்:

    php artisan optimize:clear

### MySQL deployment

MySQL/MariaDB-க்கு `.env`-ல் `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` அமைத்து database உருவாக்கியபின் `php artisan migrate --seed` ஓட்டவும்.

## 8. API சுருக்கம்

`Accept: application/json` அனுப்பவும்.

- `POST /api/login`: login செய்து bearer token பெறும்.
- Authenticated API routes-க்கு `Authorization: Bearer <token>` பயன்படுத்தவும்.
- Token 24 மணி நேரத்தில் expire ஆகும்; `POST /api/logout` தற்போதைய token-ஐ revoke செய்யும்.
- Employee, payslip, leave, company, department routes `routes/api.php`-ல் வரையறுக்கப்பட்டு token/role middleware மூலம் பாதுகாக்கப்படும்.
- Leave submission-க்கு Employee role மற்றும் linked employee profile தேவை.

## 9. Tests மற்றும் operations

Automated feature tests:

    composer test

Tests in-memory SQLite பயன்படுத்தும். Role access, user provisioning, employee create/update, leave overlap, API leave authorization, payroll LOP/regeneration, attendance upsert/import, private document access, Razorpay verification/capture ஆகியவை சோதிக்கப்படும்.

பயனுள்ள commands:

    php artisan migrate
    php artisan db:seed --class="Database\Seeders\DemoSeeder"
    php artisan route:list
    php artisan optimize:clear

Data உள்ள database-ல் `php artisan migrate:fresh` பயன்படுத்த வேண்டாம்; அது tables-ஐ drop செய்து data அழிக்கும்.

## 10. Production checklist

- HTTPS மற்றும் குறைந்தபட்ச அனுமதியுள்ள Google/Razorpay credentials பயன்படுத்தவும்.
- `.env`, database backups, uploaded documents, logs ஆகியவற்றை public/source control-இல் வைக்க வேண்டாம்.
- Production-க்கு local SQLite demo file-க்கு பதிலாக backup வசதியுள்ள MySQL/MariaDB பயன்படுத்தவும்.
- `APP_DEBUG=false`, `APP_ENV=production` அமைக்கவும்.
- Admin account உருவாக்கத்தை கட்டுப்படுத்தி role-களை காலந்தோறும் review செய்யவும்.
- Upload limits, storage backup, retention/deletion policy அமைக்கவும்.
- உண்மையான payroll-க்கு முன் சட்ட விதிகளுக்கு ஏற்ப கணக்கீடுகளை நிபுணரிடம் சரிபார்க்கவும்.
- Production பயன்பாட்டிற்கு முன் monitoring, backup restore சோதனை, provider webhook reconciliation சேர்க்கவும்.
