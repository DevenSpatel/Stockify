# Stockify — Inventory Management System

Stockify is a single-administrator, database-driven inventory management system built with Laravel 13, Blade, Tailwind CSS v4, and MySQL. It manages product catalogs, categories, suppliers, atomic Stock In / Stock Out operations, an immutable stock movement audit ledger, dashboard analytics, operational reports, and CSV / Excel / PDF exports in a local development environment.

---

## 1. Project Overview

Stockify is designed for reliable day-to-day warehouse and stockroom operations with strict inventory integrity:

- **Single-Administrator Control**: Public registration is disabled. All workspace routes require an authenticated user with `is_admin = true`.
- **Ledger-Controlled Stock Quantities**: Product quantities start at `0` on creation and cannot be edited directly through product forms. All stock increases and decreases flow through atomic `StockMovementService` database transactions with `SELECT ... FOR UPDATE` row-level locking.
- **Immutable Audit History**: Historical `stock_transactions` records cannot be edited or deleted. Corrections are recorded explicitly as compensating movements linked via `corrected_transaction_id`.
- **Live Analytics & Reporting**: Real-time dashboard KPIs, SVG movement trend charts, low-stock and out-of-stock monitoring, estimated inventory valuation, and filtered exports.

---

## 2. Technology Stack

| Layer | Technology |
| --- | --- |
| **Backend Framework** | Laravel `^13.17` (PHP `^8.3`, verified on PHP 8.5) |
| **Database** | MySQL (InnoDB with foreign keys & composite indexes; `stockify` local / `stockify_test` testing) |
| **Queue & Monitoring** | Redis + Laravel Horizon (`^5.52`, `/horizon` dashboard; `database` queue driver also supported) |
| **Templating & UI** | Laravel Blade + Custom Blade Components + Vanilla JavaScript |
| **Styling & Build** | Tailwind CSS v4 (`@tailwindcss/vite`) + Vite `^8.0` |
| **Excel Exports** | `openspout/openspout` (`^5.15`, streaming `.xlsx` writer) |
| **PDF Exports** | `barryvdh/laravel-dompdf` (`^3.1` / DomPDF) |
| **Testing & Quality** | Pest `^5.3`, PHPUnit 13, Laravel Pint `^1.27` |

---

## 3. Application Features

1. **Authentication & Security**
   - Single-administrator sign-in (`POST /login`) with rate limiting (5 failed attempts), session ID regeneration, CSRF protection, and full session invalidation on sign-out (`POST /logout`).
   - Dedicated `EnsureUserIsAdmin` middleware (`admin` alias) guarding every workspace module.
   - Administrator profile and password rotation under **Settings** (`/settings`) with current-password verification.

2. **Category Management** (`/categories`)
   - Full CRUD with automatic unique URL slug generation (`Category::generateUniqueSlug`).
   - Case-insensitive duplicate name validation and live search.
   - Deletion protection when products are assigned to the category.

3. **Supplier Management** (`/suppliers`)
   - Full CRUD for vendor profiles (`name`, `company_name`, `contact_person`, `email`, `phone`, `address`, `notes`).
   - Email format/uniqueness validation, phone validation, duplicate `(name, company_name)` detection, and multi-field search.
   - Deletion protection when products are linked to the supplier.

4. **Product Management** (`/products`)
   - Full CRUD with category & supplier relationships, auto-generated or custom unique SKU validation, purchase/selling prices, and configurable `low_stock_threshold` (defaults to `5`, inline updatable via `PATCH /products/{product}/threshold`).
   - Search by name or SKU, filter by category and supplier, and paginated listings.
   - Direct `quantity` tampering blocked on creation and update forms; product deletion blocked if stock transactions exist.

5. **Stock Operations & Transaction History** (`/stock-in`, `/stock-out`, `/stock-transactions`)
   - **Stock In**: Records inbound receipts with supplier selection, quantity, optional reference number, timestamp, and notes.
   - **Stock Out**: Records outbound dispatches with live projected balance feedback and strict server-side insufficient-stock rejection.
   - **Concurrency & Idempotency**: Row-level `lockForUpdate()` inside `DB::transaction()` plus UUID `_submission_token` duplicate-submission protection.
   - **Transaction History**: Searchable, filterable, paginated immutable ledger with detail views and compensating-movement workflows (`correcting` query parameter).

6. **Dashboard Analytics & Inventory Reports** (`/dashboard`, `/reports`)
   - **Dashboard**: Real-time KPIs (total products, categories, suppliers, units in stock, today's Stock In/Out in `app.timezone`, low-stock count, out-of-stock count, estimated purchase and selling valuation), 7D/14D/30D and custom date-range movement charts, monthly summary, product activity summary, and low-stock/out-of-stock alerts.
   - **Reports Hub**: Inventory Report, Stock In Report, Stock Out Report, Stock Movement Report, Low Stock Report, and Inventory Valuation Report (with category breakdown and methodology disclosure).

7. **Report & Ledger Exports**
   - Streaming CSV and Excel (`.xlsx`) exports on Inventory, Stock In, Stock Out, and Transaction History.
   - Formatted landscape PDF export on Inventory Valuation Report.

---

## 4. MVC Architecture Explanation

Stockify follows Laravel's standard Model-View-Controller architecture augmented with dedicated Form Request validation classes and Service classes for business logic:

- **Routing (`routes/web.php`)**: Maps guest authentication routes and `['auth', 'admin']`-protected resource, stock movement, report, export, and settings routes.
- **Middleware (`app/Http/Middleware/EnsureUserIsAdmin.php`)**: Enforces administrator status on every authenticated route, revoking non-admin sessions immediately.
- **Form Requests (`app/Http/Requests/*`)**: Normalize whitespace/case, authorize administrator access, and enforce input rules (`StoreProductRequest`, `StoreStockInRequest`, `StoreStockOutRequest`, `DashboardFilterRequest`, `ReportFilterRequest`, `StockTransactionFilterRequest`, etc.) before controllers execute.
- **Controllers (`app/Http/Controllers/*`)**: Remain thin HTTP coordinators that accept validated requests, delegate domain logic to services, and return Blade views, redirects, or file download responses.
- **Services (`app/Services/*`)**:
  - `StockMovementService`: Executes atomic Stock In / Stock Out updates inside `DB::transaction()` with row locking.
  - `DashboardAnalyticsService`: Computes dashboard metrics, daily/monthly time series, and product summaries.
  - `ReportService`: Encapsulates filtered report queries, pagination, category breakdowns, and summary totals.
  - `ReportExportService`: Streams CSV and OpenSpout `.xlsx` workbooks via `cursor()` and renders DomPDF valuation PDFs.
- **Models (`app/Models/*`)**: Define Eloquent relationships, query scopes (with wildcard-escaped `SqlLike` search), casts, and model lifecycle guards (e.g., `Product` non-negative quantity/price checks and `StockTransaction` immutability).
- **Views (`resources/views/*`)**: Blade layouts (`layouts/app.blade.php`, `layouts/guest.blade.php`), reusable components (`resources/views/components/*`), and Tailwind v4 styles (`resources/css/app.css`) with progressive JavaScript enhancements (`resources/js/app.js`).

---

## 5. Project Directory Structure

```text
stockify-inventoryManagement/
├── app/
│   ├── Console/Commands/
│   │   └── CreateAdminCommand.php       # `php artisan stockify:admin` CLI provisioning
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/AuthenticatedSessionController.php
│   │   │   ├── CategoryController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── ProductController.php
│   │   │   ├── ReportController.php
│   │   │   ├── SettingsController.php
│   │   │   ├── StockInController.php
│   │   │   ├── StockMovementController.php
│   │   │   ├── StockOutController.php
│   │   │   ├── StockTransactionController.php
│   │   │   └── SupplierController.php
│   │   ├── Middleware/
│   │   │   └── EnsureUserIsAdmin.php
│   │   └── Requests/
│   │       ├── Auth/LoginRequest.php
│   │       ├── Concerns/ValidatesDateRange.php
│   │       ├── DashboardFilterRequest.php
│   │       ├── ReportFilterRequest.php
│   │       ├── StockTransactionFilterRequest.php
│   │       ├── StoreCategoryRequest.php / UpdateCategoryRequest.php
│   │       ├── StoreProductRequest.php / UpdateProductRequest.php
│   │       ├── StoreSupplierRequest.php / UpdateSupplierRequest.php
│   │       └── StoreStockMovementRequest.php / StoreStockInRequest.php / StoreStockOutRequest.php
│   ├── Models/
│   │   ├── Category.php
│   │   ├── Product.php
│   │   ├── StockTransaction.php
│   │   ├── Supplier.php
│   │   └── User.php
│   ├── Services/
│   │   ├── DashboardAnalyticsService.php
│   │   ├── ReportExportService.php
│   │   ├── ReportService.php
│   │   └── StockMovementService.php
│   ├── Support/
│   │   └── SqlLike.php
│   └── StockTransactionType.php         # Backed enum (`stock_in`, `stock_out`)
├── config/
│   └── stockify.php                     # Admin seeder configuration
├── database/
│   ├── factories/                       # Model factories for testing
│   ├── migrations/                      # Schema and composite index migrations
│   └── seeders/
│       ├── AdminSeeder.php
│       └── DatabaseSeeder.php
├── resources/
│   ├── css/app.css                      # Tailwind v4 design tokens
│   ├── js/app.js                        # Drawer, delete modal, SKU generator, chart tooltips, stock preview
│   └── views/
│       ├── auth/login.blade.php
│       ├── categories/
│       ├── components/
│       ├── dashboard/index.blade.php
│       ├── errors/404.blade.php
│       ├── layouts/
│       ├── products/
│       ├── reports/
│       │   └── pdf/valuation.blade.php
│       ├── settings/index.blade.php
│       ├── stock-in/ & stock-out/ & stock-movements/
│       ├── stock-transactions/
│       └── suppliers/
├── routes/
│   └── web.php
└── tests/
    └── Feature/                         # Pest feature, security, integrity, and export suites
```

---

## 6. Database Schema Overview & ER Diagram

### Entity-Relationship Diagram

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email UK
        boolean is_admin
        timestamp email_verified_at
        string password
        string remember_token
        timestamps created_updated
    }

    CATEGORIES {
        bigint id PK
        string name UK
        string slug UK
        text description
        timestamps created_updated
    }

    SUPPLIERS {
        bigint id PK
        string name
        string company_name
        string contact_person
        string email
        string phone
        text address
        text notes
        timestamps created_updated
    }

    PRODUCTS {
        bigint id PK
        bigint category_id FK
        bigint supplier_id FK
        string name
        string sku UK
        text description
        decimal purchase_price
        decimal selling_price
        uint quantity
        uint low_stock_threshold
        timestamps created_updated
    }

    STOCK_TRANSACTIONS {
        bigint id PK
        bigint product_id FK
        bigint supplier_id FK
        bigint corrected_transaction_id FK
        enum type
        uint quantity
        string reference_number
        datetime transaction_date
        text notes
        timestamps created_updated
    }

    CATEGORIES ||--o{ PRODUCTS : "classifies (restrict delete)"
    SUPPLIERS ||--o{ PRODUCTS : "supplies default (set null)"
    SUPPLIERS ||--o{ STOCK_TRANSACTIONS : "fulfills inbound (set null)"
    PRODUCTS ||--o{ STOCK_TRANSACTIONS : "tracks ledger (restrict delete)"
    STOCK_TRANSACTIONS ||--o{ STOCK_TRANSACTIONS : "compensates (set null)"
```

### Core Tables

- **`users`**: Stores administrator credentials (`email` unique, `is_admin` boolean, bcrypt-hashed `password`).
- **`categories`**: Product classifications (`name` unique up to 120 chars, `slug` unique up to 140 chars, `description`).
- **`suppliers`**: Vendor directory (`name` indexed, `company_name` indexed, `contact_person`, `email` indexed, `phone`, `address`, `notes`).
- **`products`**: Catalog items (`category_id`, `supplier_id`, `name` indexed, `sku` unique, `purchase_price` `decimal(12,2)`, `selling_price` `decimal(12,2)`, `quantity` unsigned integer, `low_stock_threshold` unsigned integer default `5`, composite indexes on `['category_id', 'name']`, `['supplier_id', 'name']`, and `['quantity', 'low_stock_threshold']`).
- **`stock_transactions`**: Immutable ledger (`product_id`, `supplier_id`, `corrected_transaction_id`, `type` enum `stock_in|stock_out`, `quantity` unsigned integer, `reference_number` indexed, `transaction_date` indexed, `notes`, composite indexes on `['product_id', 'transaction_date']`, `['type', 'transaction_date']`, `['transaction_date', 'id']`, and `['type', 'transaction_date', 'id']`).
- **Laravel Support Tables**: `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

### Database Relationships

- `Category` **hasMany** `Product` (`products.category_id` -> `categories.id`, `ON DELETE RESTRICT`, `ON UPDATE CASCADE`).
- `Supplier` **hasMany** `Product` (`products.supplier_id` -> `suppliers.id`, `ON DELETE SET NULL`, `ON UPDATE CASCADE`).
- `Product` **belongsTo** `Category` and `Supplier`, and **hasMany** `StockTransaction` (`stock_transactions.product_id` -> `products.id`, `ON DELETE RESTRICT`, `ON UPDATE CASCADE`).
- `StockTransaction` **belongsTo** `Product`, optionally **belongsTo** `Supplier` (`ON DELETE SET NULL`), optionally **belongsTo** `StockTransaction` via `corrected_transaction_id` (`correctedTransaction`), and **hasMany** `StockTransaction` via `corrected_transaction_id` (`compensatingTransactions`).

---

## 7. Local Installation Instructions

### Prerequisites

- PHP `>= 8.3` with extensions: `pdo_mysql`, `mbstring`, `openssl`, `zip`, `xml`, `xmlreader`, `xmlwriter`, `dom`, `gd`/`fileinfo`
- Redis server + PHP Redis driver (`phpredis` extension or `predis/predis`) for `QUEUE_CONNECTION=redis` and Laravel Horizon
- Linux/macOS PHP (`ext-pcntl`, `ext-posix`) or WSL2/Docker on Windows to run `php artisan horizon`
- Composer `>= 2.x`
- Node.js `>= 20.x` & npm
- Local MySQL server (e.g., MySQL 8.x / MariaDB via XAMPP, Laragon, Herd, or standalone MySQL)

### Setup Steps

```bash
# 1. Install PHP dependencies (on native Windows PHP, ignore POSIX-only extensions required by Horizon)
composer install
# On native Windows PHP without ext-pcntl / ext-posix:
composer install --ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix

# 2. Install frontend dependencies and build assets
npm install
npm run build

# 3. Copy environment file and generate application key
cp .env.example .env
php artisan key:generate
```

---

## 8. Environment Configuration

Edit `.env` for your local MySQL instance and administrator account:

```env
APP_NAME=Stockify
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=stockify
DB_USERNAME=root
DB_PASSWORD=

ADMIN_NAME="Stockify Administrator"
ADMIN_EMAIL=admin@stockify.local
ADMIN_PASSWORD=your-strong-password

SESSION_DRIVER=database
SESSION_LIFETIME=120
CACHE_STORE=database
QUEUE_CONNECTION=redis
REDIS_QUEUE_RETRY_AFTER=150

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

Ensure both local databases exist in MySQL:
- `stockify` (application database)
- `stockify_test` (automated Pest/PHPUnit test database configured in `phpunit.xml`)

---

## 9. Migration Instructions

Run all database migrations locally:

```bash
php artisan migrate
```

Verify migration status at any time:

```bash
php artisan migrate:status
```

---

## 10. Admin Account Setup Instructions

### Option A: Seed via `.env` (`AdminSeeder`)

Set `ADMIN_NAME`, `ADMIN_EMAIL`, and `ADMIN_PASSWORD` in `.env`, then run:

```bash
php artisan db:seed --class=AdminSeeder
```

### Option B: Interactive or Flagged CLI Command (`stockify:admin`)

Create or update the single administrator account directly from the terminal:

```bash
php artisan stockify:admin --name="Stockify Administrator" --email="admin@stockify.local"
```

You will be securely prompted for the password (minimum 8 characters) if `--password` is omitted.

---

## 11. How to Run the Application Locally

Start the local Laravel development server (and optionally Vite dev watcher in a second terminal):

```bash
# Terminal 1: Start Laravel local server
php artisan serve

# Terminal 2 (optional, for live CSS/JS HMR during frontend edits)
npm run dev
```

Or run Laravel's combined dev command:

```bash
composer run dev
```

Then visit `http://127.0.0.1:8000` in your browser and sign in at `/login`.

---

## 12. Testing Instructions

Automated tests run against the isolated `stockify_test` MySQL database defined in `phpunit.xml` using `RefreshDatabase` (your `stockify` development data is untouched):

```bash
# Run the full Pest test suite
php vendor/bin/pest

# Or run a specific test file
php vendor/bin/pest tests/Feature/ReportExportTest.php
```

Code style formatting with Laravel Pint:

```bash
php vendor/bin/pint --format agent
```

---

## 13. Export Functionality

All exports require an authenticated administrator session, export live database records, respect active filters, exclude sensitive account credentials, format dates/currency consistently, and neutralize spreadsheet formula injection (`=`, `+`, `-`, `@`, `\t`, `\r` prefixes):

| Module / Report | Route | Supported Formats | Active Filters Respected |
| --- | --- | --- | --- |
| **Inventory Report** | `/reports/inventory/export` | CSV, Excel (`.xlsx`) | `search`, `product_id`, `category_id`, `supplier_id` |
| **Stock In Report** | `/reports/stock-in/export` | CSV, Excel (`.xlsx`) | `search`, `product_id`, `category_id`, `supplier_id`, `date_from`, `date_to` |
| **Stock Out Report** | `/reports/stock-out/export` | CSV, Excel (`.xlsx`) | `search`, `product_id`, `category_id`, `supplier_id`, `date_from`, `date_to` |
| **Transaction History** | `/stock-transactions/export` | CSV, Excel (`.xlsx`) | `search`, `type`, `date_from`, `date_to` |
| **Inventory Valuation Report** | `/reports/valuation/export` | PDF (`.pdf`, A4 landscape) | `search`, `product_id`, `category_id`, `supplier_id`, `stock_status` |

CSV and Excel exports stream rows directly from a joined base query via `cursor()` for memory-efficient handling of large datasets.

---

## 14. Known Limitations

- **Single-Administrator Architecture**: Stockify intentionally supports a single administrator role (`is_admin = true`) with no multi-user RBAC, staff accounts, or self-service registration.
- **Single Currency & No Multi-Warehouse Tracking**: Prices and valuations are formatted as numeric decimals (`0.00`) without multi-currency conversion or per-warehouse stock location splitting.
- **Estimated Valuation Method**: Inventory valuation multiplies current on-hand quantity by each product's current catalog `purchase_price` and `selling_price` rather than FIFO/LIFO historical cost layers.
- **Local Development Only**: The application is configured strictly for local execution (`APP_ENV=local`) without production TLS termination, queue worker daemons, or cloud deployment configuration.

---

## 15. Queue Worker, Laravel Horizon & Supervisor Configuration

Stockify uses Redis (`QUEUE_CONNECTION=redis` in `.env`) and **Laravel Horizon** (`config/horizon.php`) to process asynchronous Inventory Valuation PDF exports via `App\Jobs\GenerateValuationPdfExportJob` (`$tries = 3`, `$maxExceptions = 3`, `$timeout = 120`, `$failOnTimeout = true`, `backoff()` `[10, 30, 60]`, `afterCommit()`, on the `default` queue) while keeping MySQL as the primary application database (`valuation_exports` table) and private local disk storage (`storage/app/private/exports/valuation/`).

The `database` queue connection (`jobs`, `job_batches`, `failed_jobs`) remains configured in `config/queue.php` as a fallback if you set `QUEUE_CONNECTION=database`.

> [!NOTE]
> Because `GenerateValuationPdfExportJob` allows up to `120` seconds per job (`$timeout = 120` and Horizon supervisor `timeout => 120`), `config/queue.php` sets `REDIS_QUEUE_RETRY_AFTER` default to `150` seconds (and `.env` / `.env.example` include `REDIS_QUEUE_RETRY_AFTER=150`) so Redis does not prematurely release a still-running PDF export back onto the queue.

### Horizon Configuration (`config/horizon.php`) & Dashboard Access

- **Dashboard URL**: `/horizon` (restricted by both `['web', 'auth', 'admin']` middleware and `App\Providers\HorizonServiceProvider` `viewHorizon` gate / `Horizon::auth()` across all environments, including `local`, so only authenticated users with `is_admin = true` can access it).
- **`defaults.supervisor-1`**: Uses the `redis` connection on the `default` queue with `memory => 256` MB (suited for DomPDF), `tries => 3`, `timeout => 120`, and `balance => 'auto'`.
- **`environments.local`**: `minProcesses => 1`, `maxProcesses => 2`, `memory => 256`, `tries => 3`, `timeout => 120`.
- **`environments.production`**: `minProcesses => 1`, `maxProcesses => 5`, `balanceMaxShift => 1`, `balanceCooldown => 3`, `memory => 256`, `tries => 3`, `timeout => 120`.
- **Metrics Snapshots**: `routes/console.php` schedules `horizon:snapshot` every 5 minutes for the Horizon Metrics dashboard.

### Windows Local Development Setup (Redis & Horizon)

Laravel Horizon requires the `ext-pcntl` and `ext-posix` PHP extensions, which are **not available in native Windows PHP**, and Redis requires either the `phpredis` PHP extension or `predis/predis` plus a running Redis server.

1. **Install Composer dependencies on Windows**:
   ```powershell
   composer install --ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix
   ```
2. **Start a Redis server** (choose one option):
   - **WSL2 (Recommended)**: Install Ubuntu in WSL2, then install and start Redis + Linux PHP (`php-cli`, `php-mysql`, `php-redis`, `php-dom`, `php-mbstring`, `php-xml`, `php-zip`, `php-bcmath`, `php-intl`):
     ```bash
     sudo apt update && sudo apt install -y redis-server
     sudo service redis-server start
     redis-cli ping   # Should return PONG
     ```
   - **Docker Desktop**:
     ```powershell
     docker run -d --name stockify-redis -p 127.0.0.1:6379:6379 redis:7-alpine
     ```
   - **Native Windows Redis-compatible server**: Install Memurai (`127.0.0.1:6379`).
3. **Ensure a PHP Redis client is available**:
   - In **WSL2/Linux/Docker**, install `php-redis` (`REDIS_CLIENT=phpredis`) and run `php artisan horizon` directly inside WSL2/Linux against the project directory (pointing `DB_HOST` to your MySQL host if needed).
   - On **native Windows PHP**, either enable the `php_redis.dll` extension matching your PHP 8.5 build (`REDIS_CLIENT=phpredis`), or install `predis/predis` (`composer require predis/predis --ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix`) and set `REDIS_CLIENT=predis` in `.env`. Note that on native Windows PHP you can dispatch jobs to Redis and view `/horizon`, while running the Horizon master process (`php artisan horizon`) requires WSL2 or Linux; for quick single-process queue testing on native Windows without Horizon's process manager, `php artisan queue:work redis --tries=3 --timeout=120` works directly, or temporarily set `QUEUE_CONNECTION=database` to use the MySQL `jobs` table.

### Managing Horizon with Supervisor (Linux Production)

When running Horizon in production, **Supervisor should manage the single `php artisan horizon` master process instead of a separate `php artisan queue:work` process**, because Horizon itself spawns, monitors, and auto-scales all child queue worker processes according to `config/horizon.php`. Running both `stockify-horizon` and `stockify-worker` simultaneously against the same Redis queue is unnecessary and can cause duplicate/unmanaged workers.

- Horizon Supervisor template: [`stockify-horizon.conf`](stockify-horizon.conf) (recommended when `QUEUE_CONNECTION=redis`).
- Legacy database-queue Supervisor template: [`stockify-worker.conf`](stockify-worker.conf) (preserved for environments explicitly using `QUEUE_CONNECTION=database`).

### `stockify-horizon.conf` Options Explained

| Option | Value | Purpose |
| --- | --- | --- |
| `[program:stockify-horizon]` | Program section | Registers the Supervisor program named `stockify-horizon`. |
| `process_name` | `%(program_name)s` | Runs a single Horizon master supervisor process (Horizon manages child workers internally). |
| `directory` | `<PROJECT_DIR>` | Sets the working directory to the Stockify application root. |
| `command` | `php artisan horizon` | Launches the Laravel Horizon master supervisor and worker pools configured in `config/horizon.php`. |
| `user` | `<LINUX_USER>` | Runs Horizon as the non-root OS user that owns the Stockify directory and `storage/`. |
| `autostart` / `autorestart` | `true` | Starts Horizon on boot and restarts it cleanly after `horizon:terminate` or unexpected exit. |
| `redirect_stderr` | `true` | Captures stderr and stdout together in `horizon.log`. |
| `stdout_logfile` | `<PROJECT_DIR>/storage/logs/horizon.log` | Stores rotated Horizon process logs inside `storage/logs/`. |
| `stopwaitsecs` | `3600` | Gives Horizon enough time to let in-flight jobs finish before Supervisor sends `SIGKILL`. |

### Installing Supervisor on a Linux Server

On **Ubuntu / Debian**:

```bash
sudo apt update
sudo apt install -y supervisor
sudo systemctl enable --now supervisor
```

On **RHEL / Rocky / AlmaLinux** (with EPEL enabled):

```bash
sudo dnf install -y epel-release
sudo dnf install -y supervisor
sudo systemctl enable --now supervisord
```

### Registering and Starting Horizon via Supervisor

1. Copy [`stockify-horizon.conf`](stockify-horizon.conf) to Supervisor's configuration directory (on Ubuntu/Debian `/etc/supervisor/conf.d/stockify-horizon.conf`; on RHEL-based distributions `/etc/supervisord.d/stockify-horizon.ini`):

   ```bash
   sudo cp /path/to/stockify/stockify-horizon.conf /etc/supervisor/conf.d/stockify-horizon.conf
   ```

2. Edit the copied file and replace both placeholders:
   - `<PROJECT_DIR>` &rarr; your deployed Stockify root path (for example `/var/www/stockify`)
   - `<LINUX_USER>` &rarr; the OS user running your web/PHP application (for example `www-data` or `deploy`)

3. Ensure `<PROJECT_DIR>/storage/logs` exists and is writable by `<LINUX_USER>`:

   ```bash
   sudo chown -R <LINUX_USER>:<LINUX_USER> <PROJECT_DIR>/storage
   ```

4. Reload Supervisor's configuration and start Horizon:

   ```bash
   sudo supervisorctl reread
   sudo supervisorctl update
   sudo supervisorctl start stockify-horizon
   ```

### Checking Status, Viewing Logs & Deploying Updates

```bash
# Check Supervisor & Horizon status
sudo supervisorctl status
php artisan horizon:status

# Tail Horizon logs
tail -f <PROJECT_DIR>/storage/logs/horizon.log
tail -f <PROJECT_DIR>/storage/logs/laravel.log

# Gracefully restart Horizon after deploying code or changing .env / config/horizon.php
php artisan horizon:terminate
```

`php artisan horizon:terminate` instructs Horizon to finish any currently executing jobs (such as an in-progress PDF render) and exit cleanly; Supervisor (`autorestart=true`) then immediately starts a fresh Horizon master process with the new code.

> [!TIP]
> If you previously configured [`stockify-worker.conf`](stockify-worker.conf) for `queue:work`, stop and remove that Supervisor config before enabling [`stockify-horizon.conf`](stockify-horizon.conf) so only Horizon manages your queue workers.
