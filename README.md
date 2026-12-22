# Sethi Brothers – Business Management System

Laravel 12 + MySQL par bana hua complete business management system (Transport / Port / Container business ke liye).

## Modules

| Module | Kya hai |
|---|---|
| Dashboard | KPI cards, job order status chart, recent orders, recent activities, receivables / payables / net balance |
| Job Orders | Customer, description, container size, qty, rate, total, status, print |
| Transport | Trips (vehicle, driver, route, fare, diesel, other expense) + Vehicles list |
| Port | Gate-in / gate-out / empty return entries aur port charges |
| **Deposits** | Security deposits (shipping lines ke paas jama paisa) + refund / deduction tracking |
| Shipping Lines | Maersk, MSC, CMA CGM etc. aur line-wise deposit hisab |
| Customers | Profiles, ledger (billed / received / balance), payments |
| Investors | Investment, profit paid, withdrawal, net capital |
| Expenses | Category wise kharche, date / category filters |
| Staff | Employees, salary, advance, bonus aur payments |
| Reports | Deposits, customer ledger, job order profit/loss, expenses, salary, investors (printable) |
| Settings | Company info + users (sirf Admin) |

## Security Deposit Workflow

1. **Deposit diya** → naya deposit banayein → status **Pending** (outstanding = poora amount).
2. **Empty container wapas + refund mila** → deposit khol kar **Empty Return / Refund** form bharein:
   - Empty return date
   - Refund amount received
   - Deduction reason (agar kuch kata ho)
3. Status khud update ho jata hai:
   - Poora refund → **Refunded**
   - Kuch refund, kuch kata → **Partial**
   - Kuch bhi refund nahi → **Deducted**

Har deposit ka **Print Receipt** bhi mojood hai. Dashboard par outstanding deposits ka total alag card mein nazar aata hai.

## Login Credentials (demo)

| Role | Email | Password | Access |
|---|---|---|---|
| Admin | `admin@cethibrother.com` | `admin123` | Sab kuch + Settings/Users |
| Accountant | `accountant@cethibrother.com` | `accountant123` | Saara data entry, refunds, payments, reports (Settings nahi) |
| Staff | `staff@cethibrother.com` | `staff123` | Sirf view (koi add/edit/delete nahi) |

> Pehle login ke baad **Settings → Change My Password** se passwords zaroor badal lein.

## Chalane ka tareeqa

### Option 1: XAMPP (Apache + MySQL)

1. XAMPP mein **Apache** aur **MySQL** start karein.
2. Browser mein kholein: `http://localhost/cethi-brother/public`
3. Database already bana hua hai: `cethi` (MySQL, user `root`, empty password).

Agar database dobara seed karna ho:

```bash
cd C:\xampp\htdocs\cethi-brother
php artisan migrate:fresh --seed --force
```

### Option 2: Laravel dev server

```bash
cd C:\xampp\htdocs\cethi-brother
php artisan serve
```

Phir kholein: `http://127.0.0.1:8000`

### Requirements

- PHP 8.2+
- MySQL 5.7+ / MariaDB
- Composer dependencies already installed (`vendor/` mojood hai)
- Koi `npm install` / build ki zaroorat nahi – CSS/JS `public/assets` mein plain files hain.

## Database

`.env` mein:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cethi
DB_USERNAME=root
DB_PASSWORD=
```

Agar database na ho to pehle banayein:

```sql
CREATE DATABASE cethi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

## Sample Data

Seeder mein demo data mojood hai taake system chalta hua dikhe:

- 3 users (admin / accountant / staff)
- 5 shipping lines, 8 customers, 3 vehicles, 5 staff, 3 investors
- 12 job orders (JO-0001 … JO-0012)
- 8 security deposits (SD-0001 … SD-0008) – kuch pending, partial, refunded
- 8 transport trips, 6 port entries, 12 expenses
- Customer payments, staff payments aur activity log

Asli use ke liye ye sample data delete/replace kar dein (ya `migrate:fresh --seed` ke bajaye sirf `migrate:fresh` chalayein aur apna data entry karein).

## Technical Notes

- **Framework:** Laravel 12 (PHP 8.2)
- **Database:** MySQL (`cethi`)
- **Auth:** Laravel session auth + custom `role` middleware (`admin`, `accountant`, `staff`)
- **Frontend:** Blade templates, custom CSS (`public/assets/css/app.css`), vanilla JS (`public/assets/js/app.js`) – koi CDN ya build step nahi
- **Print:** Job Order aur Deposit Receipt ke print-friendly layouts (browser se Print / Save as PDF)
- **Activity log:** har add/edit/delete/refund activity `activities` table mein record hoti hai aur dashboard par dikhti hai

## Folder Structure (important files)

```
app/Http/Controllers/       Controllers (Dashboard, Deposit, JobOrder, ...)
app/Models/                 Eloquent models
app/Support/helpers.php     pkr(), fmt_date(), status_badge(), log_activity(), next_number()
database/migrations/        2026_12_17_000001_create_cethi_module_tables.php (saari tables)
database/seeders/           DatabaseSeeder.php (demo data)
resources/views/            Blade views (layouts, modules, prints)
public/assets/css/app.css   Poora design system
public/assets/js/app.js     Dropdowns, confirm delete, totals preview
routes/web.php              Saari routes (role based groups)
```
