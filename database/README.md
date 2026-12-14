# Database setup (Laragon)

The site needs a MySQL database called `primordial_haven`. It takes about two minutes to set up.

## 1. Create the tables and sample data

1. Start Laragon (**Start All**), so Apache and MySQL are running.
2. Click **Database** to open HeidiSQL, then connect with the default Laragon login (user `root`, no password).
3. **File → Run SQL file…** → pick `database/schema.sql`. This creates the `primordial_haven` database and all its tables.
   *It drops the database first, so running it again resets everything.*
4. **File → Run SQL file…** → pick `database/seed.sql`. This loads the Genshin-inspired sample data.
5. Open <http://localhost/CodesEye-TeyvatTravelServices/>.

Command-line alternative (Laragon terminal, from the project folder):

```bash
mysql -u root < database/schema.sql
```

```bash
mysql -u root primordial_haven < database/seed.sql
```

Seed dates are relative to the day you load them (`CURDATE()`), so departures, deadlines and countdowns always look current. To get fresh dates, reload both files.

**Upgrading an existing database:** `migrations/` holds changes for databases created before them. Each file is safe to run more than once. `2026-12-14_add_cancel_reason.sql` adds `bookings.cancel_reason`, which records why a booking was cancelled (`customer`, `director` or `payment_overdue`). A fresh `schema.sql` already includes it.

## 2. Demo accounts

| Role | Log in with | Password |
|---|---|---|
| Director (admin) | `lumine` (or `director@primordialhaven.example`) | `Director@123` |
| Customer | `ayaka.kamisato@example.com` | `Traveler@123` |
| Customer | `jean.gunnhildr@example.com`, `diluc.ragnvindr@example.com`, `ayato.kamisato@example.com`, `xingqiu.feiyun@example.com`, … (12 in total) | `Traveler@123` |

Customers can also log in with their mobile number (e.g. `09171234500`).

## 3. Connection settings

Edit `includes/config.php` if your MySQL is not the Laragon default:

```php
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'primordial_haven';
const DB_USER = 'root';
const DB_PASS = '';
const APP_DEBUG = true;   // set to false before any public demo
```

## What is in the sample data

- 7 packages (one per nation), with the original prices, days/nights and group sizes
- 49 departure slots, 7 per package: 2 past, 5 upcoming. The last Fontaine date is **closed**, and one Snezhnaya date is **sold out** (12/12).
- 4 add-ons (travel insurance, transfers, attire rental, photo package)
- 25 bookings across every status, including an **overdue** pending booking (HVN000025) and partially paid ones
- passengers, notifications and 3 inquiries

`includes/` and `database/` have their own `.htaccess` files, so Apache won't serve the config or the SQL files.
