# PROPERT CRUISE — Installation & Production Deployment Guide
**Multi-Tenant Real Estate SaaS Marketplace & CRM Platform**  
*Initial Primary Market: Lahore, Pakistan* | *Commercial Production Standard*

---

## 1. System Requirements

- **PHP Version:** PHP 8.2.4 or newer (PHP 8.3 recommended for production)
- **Required PHP Extensions:** `pdo`, `pdo_mysql` (or `pdo_sqlite`), `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `curl`, `fileinfo`, `bcmath`
- **Database:** MySQL 8.0+ / MariaDB 10.4+ (Production Default) or SQLite 3.35+ (Local/Testing)
- **Composer:** Composer 2.2+
- **Web Server:** Nginx (recommended) with wildcard SSL (`*.propertcruise.com`) or Apache 2.4+
- **In-Memory Cache & Queue:** Redis 6.0+ (Production recommended)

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
php artisan key:generate
```

### Step 3: Database Setup

#### Option A: SQLite (Active Local Default)
```bash
touch database/database.sqlite
```
In `.env`:
```env
DB_CONNECTION=sqlite
DB_DATABASE=/path/to/project/database/database.sqlite
```

#### Option B: MySQL 8 (XAMPP / Production)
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
```bash
php artisan migrate:fresh --seed
```
Seeds:
1. **Subscription Packages:** Basic, Premium, Gold, and Custom enterprise plans.
2. **System Roles & Granular Permissions:** Super Admin, Company Owner, Manager, Agent, Accountant, HR Manager, Marketing Manager.
3. **Lahore Location Tree:** DHA (Phases 1–10 & 9 Prism, Rahbar), Bahria Town (Sectors A–F), Lake City, Gulberg, Johar Town, LDA City, Model Town.
4. **Property Amenities:** Utilities, Plot Features, Architecture, Community Features.
5. **Super Admin Account:** Platform master credentials.
6. **Demo B2B Agency Portals:** Apex Properties (`PC-001`), Lahore Estate Group (`PC-002`), Bahria Town Experts (`PC-003`).

### Step 5: Start the Development Server
```bash
php artisan serve --host=127.0.0.1 --port=8000
```
Open browser: **`http://127.0.0.1:8000/`**

---

## 3. Demo Credentials Directory

| Role / Entity | Scope / Portal | Login Email | Password | Permissions |
|:---|:---|:---|:---|:---|
| **Platform Super Admin** | Central Admin Console (`/admin`) | `admin@propertcruise.com` | `Admin@12345` | Global Unrestricted Access |
| **Apex Properties Owner** | Agency `PC-001` (DHA Lahore) | `tariq@apexproperties.pk` | `password` | Full Tenant Administrative Control |
| **Apex Sales Manager** | Agency `PC-001` (DHA Lahore) | `farhan@apexproperties.pk` | `password` | CRM Pipeline & Staff Delegation |
| **Apex Sales Consultant** | Agency `PC-001` (DHA Lahore) | `sara@apexproperties.pk` | `password` | Assigned Leads & Deals |
| **Lahore Estate Owner** | Agency `PC-002` (Gulberg III) | `usman@lahoreestategroup.com` | `password` | Full Tenant Administrative Control |
| **Bahria Experts Owner** | Agency `PC-003` (Bahria Town) | `rafique@bahriatownexperts.com` | `password` | Full Tenant Administrative Control |

---

## 4. Platform URL Directory

| Area | URL Route | Description |
| :--- | :--- | :--- |
| **Marketplace Home** | `http://127.0.0.1:8000/` | Public property discovery with Zameen-style hero search |
| **Listings Search** | `http://127.0.0.1:8000/properties` | Dynamic filters (Marla/Kanal conversions, budget, verified) |
| **Property Details** | `http://127.0.0.1:8000/properties/{slug}` | Image gallery, WhatsApp agent contact, abuse reporting |
| **Lahore Societies** | `http://127.0.0.1:8000/societies` | Hierarchical directory for DHA Phases, Bahria Town, etc. |
| **Super Admin Dashboard** | `http://127.0.0.1:8000/admin` | 12 Central KPIs, agency directory, and lead distribution |
| **Platform Settings** | `http://127.0.0.1:8000/admin/settings` | Operational SLA thresholds, integration credential readiness |
| **Audit Logs Viewer** | `http://127.0.0.1:8000/admin/audit-logs` | Platform audit trail with filtering and CSV export |
| **Global Lead Intake** | `http://127.0.0.1:8000/admin/leads/create` | Manual lead intake with real-time duplicate phone/email detection |
| **Agency CRM Workspace** | `http://127.0.0.1:8000/workspace` | 13-stage visual sales Kanban pipeline |

---

## 5. Third-Party Integration Configuration (.env)

Add these keys to your `.env` when connecting live production gateways:

```env
# 1. Official Meta WhatsApp Business Cloud API (v18.0)
WHATSAPP_TOKEN=EAAG...
WHATSAPP_PHONE_NUMBER_ID=100...
WHATSAPP_WABA_ID=200...
WHATSAPP_VERIFY_TOKEN=propert_cruise_secure_webhook_token_2026

# 2. Pakistani Telco SMS Gateway (PTA-Approved Masking)
SMS_PROVIDER=jazz
SMS_API_KEY=your_telco_api_key
SMS_MASKING=PROPERTCRUISE
SMS_API_URL=https://api.jazzcmt.com/v1/sms/send

# 3. JazzCash Corporate Merchant Online Payment Gateway
JAZZCASH_MERCHANT_ID=MC12345
JAZZCASH_PASSWORD=your_jazzcash_password
JAZZCASH_INTEGRITY_SALT=your_jazzcash_salt
JAZZCASH_RETURN_URL=https://propertcruise.com/api/v1/webhooks/payment/jazzcash

# 4. EasyPaisa Merchant Gateway
EASYPAISA_STORE_ID=12345
EASYPAISA_HASH_KEY=your_easypaisa_hash_key
EASYPAISA_ENV=live

# 5. Stripe International Billing (Overseas Diaspora)
STRIPE_KEY=pk_live_...
STRIPE_SECRET=sk_live_...
STRIPE_WEBHOOK_SECRET=whsec_...

# 6. Meta Graph API (Facebook Pages & Instagram Business)
META_FACEBOOK_PAGE_ID=1234567890
META_INSTAGRAM_ACCOUNT_ID=9876543210
META_FACEBOOK_ACCESS_TOKEN=EAAG...
```

---

## 6. Production Deployment & Security Hardening

### 6.1 Server Cron Configuration
Add the Laravel scheduler to the server crontab (`crontab -e`):
```bash
* * * * * cd /var/www/propertcruise && php artisan schedule:run >> /dev/null 2>&1
```
This automatically executes:
- Property expiry audit daemon (`propertcruise:check-property-expiry`) daily.
- Lead SLA violation monitor every hour.

### 6.2 Supervisor Queue Worker Configuration
Create `/etc/supervisor/conf.d/propertcruise-worker.conf`:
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

### 6.3 Performance Optimization
Run before launching to production traffic:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

### 6.4 Automated Database Backups
Schedule daily encrypted database dumps:
```bash
mysqldump -u root -p propertcruise | gzip > /var/backups/propertcruise_$(date +\%Y\%m\%d_\%H\%M\%S).sql.gz
```
Transfer backups to an encrypted, offsite Amazon S3 or Google Cloud Storage bucket.
