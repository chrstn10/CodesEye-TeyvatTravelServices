# Primordial Haven — Teyvat Travel Services

A full-stack travel agency website for Genshin Impact–inspired tours of the seven nations of Teyvat. It is built with **PHP 8 + MySQL** (no framework) and runs locally on **Laragon**.

- **Public site:** nation pages, package catalog with filters, inquiry form, and the Katheryne helper.
- **Accounts:** log in / sign up pop-ups; customers log in with email or mobile number, the Director with a username.
- **Booking:** fixed departure dates with live seats left, itemized invoice, booking ID, payment deadline, and seat locking so two customers can't take the last seat.
- **Customer portal:** My Bookings (current and past), invoice, payment countdown, passenger records, cancel booking, profile, password and notifications.
- **Director portal (admin):** dashboard KPIs, searchable booking queue with quick status and payment updates, package and departure management, passengers, inquiries and profile.
- **UX:** styled confirmation dialogs, live search while typing, and a mobile layout with a bottom tab bar on phones.

---

## Requirements

| Tool | Version |
|---|---|
| [Laragon](https://laragon.org/) (Apache + MySQL/MariaDB + PHP) | Full edition |
| PHP | 8.0 or newer (tested on 8.3), with the `pdo_mysql` and `mbstring` extensions (on by default in Laragon) |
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

### Troubleshooting

| Problem | Fix |
|---|---|
| "Could not connect to the database" | Make sure MySQL is running in Laragon, the database was imported (step 3), and `DB_USER` / `DB_PASS` in `includes/config.php` match your MySQL login. With `APP_DEBUG = true` the page shows MySQL's own error message. |
| 404 Not Found | The folder must be inside Laragon's `www` folder and be named `CodesEye-TeyvatTravelServices`. |
| Old dates or missing bookings | Re-run `schema.sql` and then `seed.sql`. |
| "Too many attempts" when logging in | Wait 60 seconds; 5 failed logins trigger a short lockout. |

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
├── database/                    schema.sql, seed.sql, database README
├── docs/TRANCHE4.md             ERD, requirements, backlog, traceability, test cases
└── .htaccess                    Redirects old .html links to the new .php pages
```

`includes/` and `database/` have their own `.htaccess` files, so Apache never serves the config or SQL files.

## Security

- All queries use PDO prepared statements.
- Every form and JSON request carries a CSRF token.
- Passwords are hashed with `password_hash()` (bcrypt).
- Role checks guard every customer and Director page and action.
- Output is escaped with `htmlspecialchars()`.
- Logins are rate-limited.
- Seats are locked with `SELECT … FOR UPDATE` during booking.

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
