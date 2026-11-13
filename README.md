# Propert Cruise — Multi-Tenant Real Estate Ecosystem & OS

> **Lahore, Pakistan** • B2B Agency OS & CRM + B2C Public Marketplace (Zameen-style Discovery + Zoho/Odoo-style CRM)

---

## 🏛️ Phase 1 Foundation Architecture

This codebase contains the complete **Phase 1: Foundation Implementation** for Propert Cruise, engineered with strict multi-tenancy, server-side data isolation, dynamic package quotas, Lahore hierarchical location engine, and role-based access control.

### 📐 Core Architectural Principles

1. **Strict Multi-Tenancy & Data Isolation (`BelongsToTenant` + `TenantScope`)**:
   - Single-database scoped tenancy using global Eloquent query scopes.
   - All tenant queries automatically inject `where('company_id', $tenantContext->getId())`.
   - Client-supplied `company_id` is never trusted; ownership is resolved server-side from subdomain (`{slug}.propertcruise.com`), verified custom domains, or validated API headers (`X-Tenant-Slug`).
   - Cross-tenant IDOR attacks are mathematically impossible at the database layer.

2. **Automated Tenant Provisioning (`TenantProvisioningService`)**:
   - Atomic onboarding of agencies in a single database transaction.
   - Automatically registers the company, reserves domain/subdomain, provisions the owner account with `company_owner` role, initializes a 14-day free trial on the selected package, seeds 13 standard real-estate pipeline stages, and configures default Lahore agency settings (PKR currency, Marla unit, 2-hour lead SLA).

3. **Data-Driven Quota Engine (`QuotaManager`)**:
   - Every tier (Basic, Premium, Gold, Custom) enforces dynamic limits on:
     - `staff_limit`
     - `monthly_leads_limit`
     - `listing_limit`
     - `storage_mb`
     - Feature flags (`advanced_crm`, `automated_leads`, `whatsapp`, `white_label`, `payroll`, `commissions`, `ai_assistant`).

4. **Lahore Hierarchical Location Engine (`Location`)**:
   - Dynamic self-referential tree: `Country -> Province -> City (Lahore) -> Society/Area -> Phase -> Block/Sector`.
   - Pre-seeded with **DHA Lahore (Phases 1-8, 9 Town, 9 Prism, 10, Rahbar)**, **Bahria Town (Sectors A-F, Safari Villas)**, **Lake City**, **Johar Town**, **Gulberg**, **LDA City**, **Wapda Town**, etc.
   - Includes aliases (e.g. `['DHA 6', 'Phase VI']`) for intelligent search and autocomplete.

5. **Shared Marketplace vs Private Agency Inventory**:
   - Agency properties can be marked `is_public = true` to appear on the Zameen-style public marketplace, or kept private (`is_public = false`) within the agency CRM.
   - Public marketplace queries bypass tenant scope to aggregate approved listings across all agencies, while agency queries strictly isolate all inventory.

---

## 🚀 Getting Started

### Prerequisites
- PHP 8.2 or 8.3
- Composer 2.x
- PostgreSQL 14+ (or MySQL 8+ / SQLite)

### Installation

```bash
# 1. Install dependencies
composer install

# 2. Setup environment
cp .env.example .env
php artisan key:generate

# 3. Configure your database in .env (PostgreSQL or SQLite)
# DB_CONNECTION=pgsql
# DB_DATABASE=propertcruise_db

# 4. Run migrations and seed foundational data
php artisan migrate --seed
```

---

## 👥 Seed Accounts & Credentials

The seeders pre-configure platform accounts for immediate testing:

| Role | Email | Password | Scope |
| :--- | :--- | :--- | :--- |
| **Super Admin** | `admin@propertcruise.com` | `Admin@12345` | Platform-wide control |
| **Demo Agency Owner** | `tariq@apexproperties.pk` | `Apex@12345` | Apex Properties DHA |
| **Demo Agency Manager** | `farhan@apexproperties.pk` | `Password@123` | Apex Properties DHA |
| **Demo Agency Agent** | `usman@apexproperties.pk` | `Password@123` | Apex Properties DHA |

---

## 📡 API Reference Overview (v1)

### 1. Authentication & Onboarding
- `POST /api/v1/auth/login`: Universal authentication (returns token, user details, and agency context).
- `POST /api/v1/auth/register-company`: Self-service agency registration & instant workspace provisioning.
- `GET /api/v1/auth/me`: Profile & active subscription check.

### 2. Public Marketplace (Zameen-style)
- `GET /api/v1/packages`: Public subscription plans & features matrix.
- `GET /api/v1/locations/societies`: Major Lahore housing societies.
- `GET /api/v1/locations/{id}/children`: Sub-phases and blocks.
- `GET /api/v1/locations/search?q=dha+phase+6`: Location autocomplete.
- `GET /api/v1/properties`: Public property search with filters (`purpose`, `min_price`, `max_price`, `min_marla`, `max_marla`, `bedrooms`).
- `GET /api/v1/properties/{slug}`: Single property details with gallery and agency info.
- `POST /api/v1/properties/{id}/enquire`: Lead generation inquiry submitted to listing agency.

### 3. Super Admin Platform Portal (`role.super_admin`)
- `GET /api/v1/super-admin/dashboard`: Global indicators (MRR, total agencies, active listings, lead pool).
- `GET /api/v1/super-admin/companies`: Manage all tenant agencies.
- `POST /api/v1/super-admin/companies/{id}/suspend`: Instant tenant workspace suspension.
- `POST /api/v1/super-admin/companies/{id}/upgrade`: Upgrade/downgrade agency package.
- `apiResource('packages')`: Package configurator with data-driven quotas.
- `apiResource('locations')`: Lahore location hierarchy manager.

### 4. B2B Agency Workspace (`tenant` + `tenant.active`)
- `GET /api/v1/tenant/dashboard`: Agency dashboard, quota gauges, and CRM pipeline breakdown.
- `GET /api/v1/tenant/settings`: Agency profile, logo, colors, and SLA hours.
- `PUT /api/v1/tenant/settings`: Update agency profile & branding.
- `apiResource('staff')`: Manage agency agents, managers, accountants (enforces staff limit quota).

---

## 🧪 Automated Tests

Run test suite:
```bash
php artisan test
```

Includes tests for:
- `TenancyIsolationTest`: Proves Tenant A cannot see Tenant B's data or access Tenant B's workspace.
- `TenantProvisioningTest`: Verifies atomic end-to-end workspace onboarding.
- `QuotaEnforcementTest`: Proves plan limits strictly block resource exhaustion.

