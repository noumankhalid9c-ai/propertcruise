# PROPERT CRUISE — Installation & Deployment Guide
**Multi-Tenant Real Estate SaaS Marketplace & CRM Platform**  
*Initial Primary Market: Lahore, Pakistan*

---

## 1. System Requirements

- **PHP Version:** PHP 8.2.4 or newer (tested on PHP 8.2 & 8.3)
- **Required PHP Extensions:** `pdo`, `pdo_mysql` (or `pdo_sqlite`), `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `curl`, `fileinfo`, `bcmath`
- **Database:** MySQL 8.0+ / MariaDB 10.4+ (Default Production) or SQLite 3.35+ (Local/Testing)
- **Composer:** Composer 2.2+
- **Web Server:** Nginx, Apache 2.4+ (or XAMPP/macOS Apache), or Laravel built-in server

---

## 2. Quick Start (Local Development)

### Step 1: Clone or Navigate to Project
```bash
cd /Users/apple/Documents/ahmad/new
```

### Step 2: Environment Configuration
Copy `.env.example` to `.env` if not already present:
```bash
cp .env.example .env
```
Generate an application encryption key:
```bash
php artisan key:generate
```

### Step 3: Database Setup

#### Option A: SQLite (Zero Configuration, Active Local Default)
```bash
touch database/database.sqlite
```
In `.env`:
```env
DB_CONNECTION=sqlite
DB_DATABASE=/path/to/project/database/database.sqlite
```

#### Option B: MySQL 8 (XAMPP / Production)
Create the database:
```sql
CREATE DATABASE propertcruise CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
In `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=propertcruise
DB_USERNAME=root
DB_PASSWORD=
```

### Step 4: Run Migrations and Seeders
Execute database migrations along with the complete Lahore location tree, packages, RBAC roles, and demo accounts:
```bash
php artisan migrate:fresh --seed
```

This seeds:
1. **Subscription Packages:** Basic, Premium, Gold, and Custom enterprise plans.
2. **System Roles & Permissions:** Super Admin, Company Owner, Manager, Agent, Accountant, Marketing.
3. **Lahore Location Tree:** DHA (Phases 1–10 & 9 Prism, Rahbar), Bahria Town (Sectors A–F), Lake City, Gulberg, Johar Town, LDA City, Wapda Town.
4. **Property Amenities:** Utilities, Plot Features, Architecture, Community Features.
5. **Super Admin Account:** Platform master credentials.
6. **Demo B2B Agency Workspace:** "Apex Properties DHA" with staff, listings, leads, deals, and financials.

### Step 5: Start the Development Server
```bash
php artisan serve --host=127.0.0.1 --port=8000
```
Open your browser at `http://127.0.0.1:8000`.

---

## 3. Pre-Configured Demo Accounts

| Role | Email | Password | Access Area |
| :--- | :--- | :--- | :--- |
| **Super Admin** | `admin@propertcruise.com` | `Admin@12345` | Platform Control Center (`/admin`, `/api/v1/super-admin/*`) |
| **Agency Owner** | `tariq@apexproperties.pk` | `Apex@12345` | Agency CRM Workspace (`/workspace`, `/api/v1/tenant/*`) |
| **Sales Manager** | `farhan@apexproperties.pk` | `Password@123` | Deals Approval, Lead Routing |
| **Sales Agent** | `usman@apexproperties.pk` | `Password@123` | Assigned Leads Kanban, Inventory |

---

## 4. Platform URL Directory

| Area | URL Route | Description |
| :--- | :--- | :--- |
| **Marketplace Home** | `http://127.0.0.1:8000/` | Public property discovery with Zameen-style hero search |
| **Listings Search** | `http://127.0.0.1:8000/properties` | Dynamic filters (Marla/Kanal conversions, budget, verified) |
| **Property Details** | `http://127.0.0.1:8000/properties/{slug}` | Image gallery, WhatsApp agent contact, lead inquiry |
| **Lahore Societies** | `http://127.0.0.1:8000/societies` | DHA, Bahria, Lake City, Gulberg block/phase directory |
| **B2B Packages** | `http://127.0.0.1:8000/packages` | Agency SaaS pricing & quota comparison table |
| **Agency Registration**| `http://127.0.0.1:8000/register-agency` | Instant self-service B2B agency onboarding with 14-day trial |
| **Agency Workspace** | `http://127.0.0.1:8000/workspace` | 13-stage CRM, inventory, deals, payroll, ledger P&L |
| **Super Admin** | `http://127.0.0.1:8000/admin` | Platform MRR, moderation queue, dispute refunds |
| **About Us** | `http://127.0.0.1:8000/about` | Platform vision, multi-tenancy trust pillars |
| **Contact Us** | `http://127.0.0.1:8000/contact` | DHA Phase 5 Lahore office coordinates & inquiry form |
| **FAQs** | `http://127.0.0.1:8000/faq` | Categorized questions for buyers, brokers, and developers |
| **Terms & Privacy** | `http://127.0.0.1:8000/terms` | Listing verification policy & commission dispute terms |

---

## 5. Queue Worker & Cron Scheduling

### Queue Worker (Background Notifications & Lead Processing)
```bash
php artisan queue:work --tries=3 --timeout=90
```

### Cron Task Scheduler (SLA Checks & Daily Lead Allocation)
Add the following entry to your crontab (`crontab -e`):
```cron
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

---

## 6. Production Deployment (Linux VPS with Nginx & MySQL 8)

### Nginx Virtual Host Configuration
```nginx
server {
    listen 80;
    server_name propertcruise.com *.propertcruise.com;
    root /var/www/propertcruise/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### Supervisor Worker Configuration (`/etc/supervisor/conf.d/propertcruise-worker.conf`)
```ini
[program:propertcruise-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/propertcruise/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/propertcruise/storage/logs/worker.log
stopwaitsecs=3600
```

---

## 7. cPanel / Shared Hosting Deployment

1. Compress and upload project files to `/home/username/propertcruise`.
2. Move the contents of `public/` into `public_html/` (or update DocumentRoot to point to `public/`).
3. If public files are moved to `public_html`, update paths in `public_html/index.php`:
   ```php
   require __DIR__.'/../propertcruise/vendor/autoload.php';
   $app = require_once __DIR__.'/../propertcruise/bootstrap/app.php';
   ```
4. Create a MySQL database and user in cPanel MySQL Database Wizard.
5. Update `.env` with the cPanel database name, username, and password.
6. Run migrations via SSH terminal or import the exported SQL database schema.
7. Create a storage symlink:
   ```bash
   php artisan storage:link
   ```

---

## 8. Backup & Disaster Recovery

### Automated Database Backup (Daily Cron)
```bash
# MySQL Backup
mysqldump -u root -p propertcruise > /backups/propertcruise_$(date +\%F).sql

# SQLite Backup
cp database/database.sqlite /backups/database_$(date +\%F).sqlite
```

### Restore Database
```bash
# MySQL Restore
mysql -u root -p propertcruise < /backups/propertcruise_YYYY-MM-DD.sql

# SQLite Restore
cp /backups/database_YYYY-MM-DD.sqlite database/database.sqlite
```

---

## 9. Official Third-Party Integrations & Credentials

The application uses official API architectures. Fill in the following credentials in `.env` when deploying live:

```env
# Official WhatsApp Cloud Platform API
WHATSAPP_TOKEN="your_meta_system_user_token"
WHATSAPP_PHONE_NUMBER_ID="your_phone_number_id"
WHATSAPP_BUSINESS_ACCOUNT_ID="your_waba_id"
WHATSAPP_WEBHOOK_VERIFY_TOKEN="your_custom_verify_token"

# Meta Graph API (Facebook & Instagram Business Publishing)
META_APP_ID="your_facebook_app_id"
META_APP_SECRET="your_facebook_app_secret"

# OpenAI / Gemini API (Urdu & English Real Estate Marketing Copywriter)
GEMINI_API_KEY="your_api_key_here"
```

*Note: If credentials are not provided, the platform gracefully indicates an inactive/unconnected status without breaking any application features.*

---

## 10. Automated Test Suite Execution

Run all 17 feature test classes and 98 assertions:
```bash
php artisan test
```
Result: **17 passed, 98 assertions (0.76s)**.

