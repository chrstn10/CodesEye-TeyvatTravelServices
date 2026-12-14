# Primordial Haven — Teyvat Travel Services

A full-stack travel agency website for Genshin Impact–inspired tours of the seven nations of Teyvat. It is built with **PHP 8 + MySQL** (no framework) and runs locally on **Laragon**.

- **Public site:** nation pages, package catalog with filters, inquiry form, and the Katheryne helper.
- **Accounts:** log in / sign up pop-ups; customers log in with email or mobile number, the Director with a username.
- **Booking:** fixed departure dates with live seats left, itemized invoice, booking ID, payment deadline, and seat locking so two customers can't take the last seat. Unpaid bookings are cancelled automatically once the payment deadline passes.
- **Customer portal:** My Bookings (current and past), invoice (download as PDF or email a copy), payment countdown, passenger records, cancel booking, profile, password and notifications.
- **Director portal (admin):** dashboard KPIs, searchable booking queue with quick status and payment updates, package and departure management, passengers, inquiries and profile.
- **UX:** styled confirmation dialogs, live search while typing, and a mobile layout with a bottom tab bar on phones.

---

## Requirements

| Tool | Version |
|---|---|
| [Laragon](https://laragon.org/) (Apache + MySQL/MariaDB + PHP) | Full edition |
| PHP | 8.0 or newer (tested on 8.3), with the `pdo_mysql`, `mbstring` and `dom` extensions (on by default in Laragon). `gd` adds the logo to PDF invoices. |
| Mailpit | Included with Laragon; catches the site's emails locally (see step 6) |
| MySQL / MariaDB | MySQL 5.7+ or MariaDB 10.4+ |
| Browser | Any current Chrome, Edge, Firefox or Safari |

---

## Local setup

### 1. Get the code

Clone the repository into Laragon's web folder:

```bash
cd C:\laragon\www
```

```bash
git clone https://github.com/chrstn10/CodesEye-TeyvatTravelServices.git
```

```bash
cd CodesEye-TeyvatTravelServices
```

```bash
git switch dev
```

> If Laragon is installed on another drive, use that path instead (e.g. `D:\laragon\www`).

### 2. Start Laragon

Open Laragon and click **Start All**, so Apache and MySQL are both running.

### 3. Create the database

The scripts are in `database/`:

| File | What it does |
|---|---|
| `database/schema.sql` | Creates the `primordial_haven` database and all its tables. It **drops the database first**, so running it again resets everything. |
| `database/seed.sql` | Loads the sample data: packages, departures, add-ons, accounts, bookings, passengers, notifications and inquiries. |

Run `schema.sql` first, then `seed.sql`.

**Option A: HeidiSQL (Laragon → Database)**

1. Connect with user `root` (no password by default).
2. **File → Run SQL file…** → `database/schema.sql`
3. **File → Run SQL file…** → `database/seed.sql`

**Option B: Laragon terminal (Laragon → Terminal), from the project folder**

```bash
mysql -u root < database/schema.sql
```

```bash
mysql -u root < database/seed.sql
```

**Option C: Windows PowerShell, from the project folder**

```bash
$mysql = (Get-ChildItem "C:\laragon\bin\mysql\*\bin\mysql.exe" | Select-Object -First 1).FullName
```

```bash
Get-Content database\schema.sql, database\seed.sql -Raw | & $mysql -u root
```

If your MySQL `root` user has a password, add it in quotes right after `-p`, e.g. `'-pYourPassword'`.

> Seed dates are relative to the day you load them (`CURDATE()`), so departures, payment deadlines and countdowns always look current. To refresh the dates, run both files again.

**Already have the database from before December 2026?** Instead of reloading everything, you can run the migration, which adds the `bookings.cancel_reason` column. It is safe to run more than once. In HeidiSQL: **File → Run SQL file…** → `database/migrations/2026-12-14_add_cancel_reason.sql`. Or from the Laragon terminal:

```bash
mysql -u root < database/migrations/2026-12-14_add_cancel_reason.sql
```

### 4. Configure the database connection

Settings are in `includes/config.php`. The defaults match a fresh Laragon install:

```php
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'primordial_haven';
const DB_USER = 'root';
const DB_PASS = '';          // Laragon default: no password
const APP_DEBUG = true;      // shows detailed errors; set to false for demos
```

If your MySQL uses a password, put it in `DB_PASS` on your machine only. **Never commit a real password.** To keep your local change out of Git:

```bash
git update-index --skip-worktree includes/config.php
```

Business rules (payment window, login lockout, maximum guests) are set in the same file.

### 5. Open the site

| Page | URL |
|---|---|
| Home | <http://localhost/CodesEye-TeyvatTravelServices/> |
| Package catalog | <http://localhost/CodesEye-TeyvatTravelServices/packages.php> |
| Customer portal | <http://localhost/CodesEye-TeyvatTravelServices/account/> |
| Director portal | <http://localhost/CodesEye-TeyvatTravelServices/director/> |

Use **Log in** in the header. Directors go straight to the Director portal; customers stay on the page and get a profile menu.

### 6. Email (Mailpit)

The site sends two emails: a copy of the invoice (the **Email me a copy** button on a booking) and a notice when a booking is cancelled for non-payment. By default they go to Laragon's **Mailpit**, which keeps every message locally instead of delivering it.

1. Make sure Mailpit is running in Laragon (recent versions include it and start it with **Start All**).
2. Open the inbox at <http://localhost:8025>.

Settings are in `includes/config.php`:

```php
const MAIL_ENABLED    = true;          // false turns all outgoing email off
const MAIL_HOST       = '127.0.0.1';   // Mailpit SMTP
const MAIL_PORT       = 1025;
const MAIL_USERNAME   = '';            // Mailpit needs no login
const MAIL_PASSWORD   = '';
const MAIL_ENCRYPTION = '';            // '' for Mailpit, 'tls' or 'ssl' for a real server
const MAIL_FROM       = 'bookings@primordialhaven.example';
const APP_URL         = 'http://localhost/CodesEye-TeyvatTravelServices/';  // used in email links
```

If sending fails, the customer sees a short message and the details go to PHP's error log (the file set by `error_log` in `php.ini`; with Apache that is usually Apache's `error.log`). Never commit real SMTP credentials.

### 7. Automatic cancellation of unpaid bookings

A booking is cancelled automatically when **all** of these are true: it is `pending`, its payment is `unpaid`, nothing has been paid (`amount_paid = 0`), and its `payment_deadline` has passed. Its seats are released, and the customer gets a notification and an email saying payment was not received by the deadline. Partly paid bookings are never cancelled automatically; the Director sees them as overdue on the dashboard.

The check runs in two ways:

- **While the site is in use:** a page visit runs the check at most once a minute (`AUTO_CANCEL_EVERY_SECONDS` in `includes/config.php`).
- **On a schedule, even when nobody visits:** `scripts/cancel_overdue.php`. It only runs from the command line, never from the browser.

Run it by hand from the Laragon terminal, in the project folder:

```bash
php scripts/cancel_overdue.php
```

It prints how many bookings it cancelled. Running it again is safe: a booking is never cancelled twice.

**Schedule it with Windows Task Scheduler** (every 5 minutes). Open **Windows PowerShell** and run these one at a time. Change the paths if Laragon is on another drive.

```powershell
$php = (Get-ChildItem "C:\laragon\bin\php\*\php.exe" | Sort-Object FullName -Descending | Select-Object -First 1).FullName
```

```powershell
$action = New-ScheduledTaskAction -Execute $php -Argument '"C:\laragon\www\CodesEye-TeyvatTravelServices\scripts\cancel_overdue.php"'
```

```powershell
$trigger = New-ScheduledTaskTrigger -Once -At (Get-Date) -RepetitionInterval (New-TimeSpan -Minutes 5)
```

```powershell
Register-ScheduledTask -TaskName "Primordial Haven - cancel unpaid bookings" -Action $action -Trigger $trigger
```

The task only works while Laragon's MySQL is running. To remove it later:

```powershell
Unregister-ScheduledTask -TaskName "Primordial Haven - cancel unpaid bookings" -Confirm:$false
```

**To try it with the sample data:** booking **HVN000021** (Jean Gunnhildr) is pending, unpaid and past its deadline, so it is cancelled on the first check. **HVN000025** (Xingqiu Feiyun) is also past its deadline but partly paid, so it stays pending and shows as overdue for the Director.

### Troubleshooting

| Problem | Fix |
|---|---|
| "Could not connect to the database" | Make sure MySQL is running in Laragon, the database was imported (step 3), and `DB_USER` / `DB_PASS` in `includes/config.php` match your MySQL login. With `APP_DEBUG = true` the page shows MySQL's own error message. |
| 404 Not Found | The folder must be inside Laragon's `www` folder and be named `CodesEye-TeyvatTravelServices`. |
| Old dates or missing bookings | Re-run `schema.sql` and then `seed.sql`. |
| "Too many attempts" when logging in | Wait 60 seconds; 5 failed logins trigger a short lockout. |
| "PDF invoice isn't available" or emails never send | Make sure the `vendor/` folder exists (it comes with the repository) and check PHP's error log for the reason. |
| Emails don't show up in Mailpit | Start Mailpit in Laragon and check `MAIL_ENABLED`, `MAIL_HOST` and `MAIL_PORT` in `includes/config.php`. |
| "Unknown column 'cancel_reason'" in the error log | Run the migration in step 3, or reload `schema.sql` and `seed.sql`. |

---

## Test credentials

All accounts below come from `database/seed.sql`.

### Director (admin)

| Log in with | Password |
|---|---|
| `lumine` (username) or `director@primordialhaven.example` | `Director@123` |

### Customers

Every customer uses the password **`Traveler@123`**. Customers can log in with their email or mobile number.

| Name | Email | Mobile |
|---|---|---|
| Ayaka Kamisato | `ayaka.kamisato@example.com` | `09171234500` |
| Jean Gunnhildr | `jean.gunnhildr@example.com` | `09171234501` |
| Diluc Ragnvindr | `diluc.ragnvindr@example.com` | `09171234502` |
| Barbara Pegg | `barbara.pegg@example.com` | `09171234503` |
| Kaeya Alberich | `kaeya.alberich@example.com` | `09171234504` |
| Mona Megistus | `mona.megistus@example.com` | `09171234505` |
| Navia Caspar | `navia.caspar@example.com` | `09171234506` |
| Furina de Fontaine | `furina.defontaine@example.com` | `09171234507` |
| Sara Kujou | `sara.kujou@example.com` | `09171234508` |
| Itto Arataki | `itto.arataki@example.com` | `09171234509` |
| Ayato Kamisato | `ayato.kamisato@example.com` | `09171234510` |
| Xingqiu Feiyun | `xingqiu.feiyun@example.com` | `09171234511` |

You can also create a new customer account with **Sign up**.

### What the sample data includes

- 7 packages (one per nation) with prices, days/nights and group sizes
- 49 departure dates (7 per package: 2 past, 5 upcoming), including one **closed** Fontaine date and one **sold-out** Snezhnaya date
- 4 add-ons (travel insurance, transfers, attire rental, photo package)
- 25 bookings across every status, including an **overdue** pending booking (HVN000025) and partially paid ones
- Passengers, notifications and 3 inquiries

---

## Project structure

```
CodesEye-TeyvatTravelServices/
├── index.php, packages.php      Home page and package catalog
├── mondstadt.php … snezhnaya.php  Seven nation pages
├── account/                     Customer portal (My Bookings, booking detail)
├── director/                    Director portal (dashboard, packages, passengers, inquiries, profile)
├── actions/                     Form handlers (POST, CSRF-protected, role-checked)
├── api/                         JSON endpoints (login, register, booking, inquiry, packages, search)
├── includes/                    Config, database, auth, validation and page layout helpers
├── assets/css, assets/js, assets/img, assets/fonts
├── database/                    schema.sql, seed.sql, migrations/, database README
├── scripts/                     Command-line jobs (cancel_overdue.php for Task Scheduler)
├── storage/                     Files the app writes at runtime (git-ignored)
├── vendor/                      Composer libraries: Dompdf (PDF) and PHPMailer (email), committed
├── docs/TRANCHE4.md             ERD, requirements, backlog, traceability, test cases
└── .htaccess                    Redirects old .html links to the new .php pages
```

`includes/`, `database/`, `scripts/` and `storage/` have their own `.htaccess` files, and the root `.htaccess` blocks `vendor/` and the Composer files, so Apache never serves them.

## Security

- All queries use PDO prepared statements.
- Every form and JSON request carries a CSRF token.
- Passwords are hashed with `password_hash()` (bcrypt).
- Role checks guard every customer and Director page and action.
- Output is escaped with `htmlspecialchars()`.
- Logins are rate-limited.
- Seats are locked with `SELECT … FOR UPDATE` during booking.
- Invoice PDFs and emails are only for the booking's owner (checked by booking ID and account). The email button needs POST and a CSRF token and is rate-limited.

## Dependencies (Composer)

PDF invoices use [Dompdf](https://github.com/dompdf/dompdf) and emails use [PHPMailer](https://github.com/PHPMailer/PHPMailer). Both are installed with Composer, and the `vendor/` folder is **committed**, so a fresh clone works without running Composer. `.gitattributes` keeps `vendor/` files byte for byte on Windows.

To update the libraries later (Laragon includes Composer), run this in the project folder and commit `composer.lock` and `vendor/`:

```bash
composer update --no-dev
```

---

## Git branching and workflow

```
main  ← protected; release only (merged from dev by pull request)
 └─ dev  ← default branch; integration
     ├─ feature/<name>   new features, e.g. feature/tranche-4-php-portals
     ├─ fix/<name>       bug fixes
     └─ docs/<name>      documentation only
```

1. Start from the latest `dev`:

```bash
git switch dev
```

```bash
git pull origin dev
```

2. Create a branch:

```bash
git switch -c feature/short-description
```

3. Commit with a clear message (`feat:`, `fix:`, `docs:`, `style:`, `refactor:`):

```bash
git add -A
```

```bash
git commit -m "feat: short summary of the change"
```

4. Push the branch:

```bash
git push -u origin feature/short-description
```

5. Open a pull request into **`dev`** on GitHub, get it reviewed, then merge.
6. For a release, open a pull request from **`dev`** into **`main`**.

Before committing, make sure `includes/config.php` has `DB_PASS = ''`.

---

## Documentation

See [`docs/TRANCHE4.md`](docs/TRANCHE4.md) for the updated ERD, functional and non-functional requirements, product backlog, traceability matrix, verification test cases, security notes and walkthrough script. Database details are also in [`database/README.md`](database/README.md).
