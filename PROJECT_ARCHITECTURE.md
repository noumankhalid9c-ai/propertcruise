# PROPERT CRUISE — System Architecture & Multi-Tenant Design
**Multi-Tenant Real Estate SaaS Marketplace & CRM Platform**  
*Initial Primary Market: Lahore, Pakistan*

---

## 1. Executive Architecture Overview

Propert Cruise is engineered as a high-concurrency, multi-tenant Software-as-a-Service (SaaS) platform built for real estate brokerages, agencies, developers, and public property seekers in Pakistan, with initial focus on Lahore.

The architecture enforces a strict distinction between:
1. **The Global Platform Layer (Propert Cruise Super Admin):** Platform monitoring, tenant provisioning, package quotas, MRR tracking, listing moderation, and cross-tenant dispute resolution.
2. **The B2B Agency Tenant Workspaces:** Complete operational isolation for each real estate brokerage (e.g., XYZ Real Estate, ABC Properties, Apex Properties DHA). Each tenant possesses an independent workspace encompassing leads, inventory, transactions, commission splits, itemized payroll, and audit trails.
3. **The B2C Public Marketplace:** Public property discovery, society location hierarchies (DHA, Bahria Town, Lake City, etc.), standardized land measurement filters (Marla/Kanal to Sq Ft), and lead distribution into tenant pipelines.

```
+-----------------------------------------------------------------------------------+
|                           PROPERT CRUISE PLATFORM                                 |
+-----------------------------------------------------------------------------------+
|  [Public B2C Marketplace]  |  [Global Super Admin]  |  [B2B Multi-Tenant Engine]  |
+----------------------------+------------------------+-----------------------------+
                                                              |
                 +----------------------------+---------------+----------------------------+
                 |                            |                                            |
        [Tenant 1: Apex DHA]       [Tenant 2: XYZ Realty]                       [Tenant 3: ABC Estates]
        - Leads & Deals            - Leads & Deals                             - Leads & Deals
        - Staff & Payroll          - Staff & Payroll                           - Staff & Payroll
        - Ledger Accounts          - Ledger Accounts                           - Ledger Accounts
        - Private Inventory        - Private Inventory                         - Private Inventory
```

---

## 2. Technology Stack & Framework Choices

- **Backend Framework:** Laravel 12.x running on PHP 8.2+ / PHP 8.3+.
- **Database Engine:** MySQL 8.0+ / MariaDB 10.4+ in production; SQLite 3.35+ for fast, isolated in-memory unit/feature testing.
- **Frontend Architecture:** Laravel Blade templating engine with Livewire 3 for dynamic reactive state management, Alpine.js for lightweight client interactivity, and Tailwind CSS for responsive styling.
- **Authentication & Security:** Laravel Sanctum for API tokens, session-based stateful authentication for web interfaces, Bcrypt password hashing, and granular Role-Based Access Control (RBAC).
- **Multi-Tenancy Engine:** Single-database multi-tenancy pattern using automated Eloquent Global Scoping (`TenantScope`), request identification middleware (`IdentifyTenant`), and dependency-injected tenancy services (`TenantContext`, `TenantService`).

---

## 3. Multi-Tenant Architecture & Data Isolation

### 3.1 Tenancy Model: Shared Database with Scoped Isolation
Propert Cruise uses a shared database with discriminator columns (`company_id` / `tenant_id`) across all tenant-owned tables. This delivers:
- Near-instant provisioning of new agency workspaces.
- Seamless horizontal database scaling and simplified schema migrations.
- Centralized indexing and reporting for global marketplace listings.
- Cryptographic and architectural isolation preventing cross-tenant data leakage.

### 3.2 Tenant Context & Tenant Service Layer
Tenancy state is maintained per request lifecycle via two core services in `app/Services/Tenancy/`:

1. **`TenantContext` (`app/Services/Tenancy/TenantContext.php`):**
   - Holds the current tenant model (`Company`) in application memory.
   - Provides methods: `setTenant(?Company $tenant)`, `getTenant(): ?Company`, `getTenantId(): ?int`, `hasTenant(): bool`, `clear()`.

2. **`TenantService` (`app/Services/Tenancy/TenantService.php`):**
   - Encapsulates business logic regarding tenant status and permissions.
   - Methods:
     - `getCurrentTenant()`: Returns the active tenant from context.
     - `checkTenantStatus(?Company $tenant)`: Validates that tenant status is `active`. Returns `false` if `suspended`, `inactive`, or `pending_approval`.
     - `checkUserTenantMembership(User $user, ?Company $tenant)`: Verifies that the authenticated user belongs to the target tenant or holds platform-wide Super Admin privileges.
     - `resolveTenant(Request $request)`: Identifies tenant via custom domain, subdomain slug, route parameter, session, or request header (`X-Tenant-ID`, `X-Company-ID`).
     - `validateTenantAccess(User $user, ?Company $tenant, bool $throw = true)`: Throws a 403 `HttpException` when access is unauthorized or suspended.

### 3.3 Tenant Scope & Automatic Query Scoping
All tenant-owned models use the `BelongsToTenant` trait (`app/Traits/BelongsToTenant.php`), which automatically registers `TenantScope` (`app/Scopes/TenantScope.php`):

```php
// Every query automatically appends: WHERE company_id = ?
static::addGlobalScope(new TenantScope());
```

When creating tenant records, the trait automatically populates `company_id` from `TenantContext` if not explicitly passed:
```php
static::creating(function (Model $model) {
    if (! $model->company_id && app(TenantContext::class)->hasTenant()) {
        $model->company_id = app(TenantContext::class)->getTenantId();
    }
});
```

### 3.4 Multi-Tenant Request Lifecycle & Resolution Flow

```mermaid
sequenceDiagram
    autonumber
    actor Client as Agency User / Agent
    participant Web as Web Server (Nginx / Apache)
    participant Route as Routing Pipeline
    participant Middleware as IdentifyTenant Middleware
    participant Service as TenantService & TenantContext
    participant Scope as Eloquent TenantScope
    participant DB as Central MySQL Database

    Client->>Web: HTTP Request (URL / Subdomain / Header: X-Tenant-ID)
    Web->>Route: Match Route (/workspace/*, /api/v1/tenant/*)
    Route->>Middleware: Execute IdentifyTenant Middleware
    Middleware->>Service: resolveTenant(Request)
    Service->>DB: Query companies table (by domain, slug, or ID)
    DB-->>Service: Return Company Record
    
    alt Tenant Suspended or Inactive
        Service-->>Middleware: Status Check Failed (Suspended)
        Middleware-->>Client: 403 Forbidden / Redirect to /suspended
    else Tenant Active
        Middleware->>Service: checkUserTenantMembership(User, Company)
        alt User does not belong to Tenant
            Service-->>Middleware: Membership Mismatch
            Middleware-->>Client: 403 Forbidden (Unauthorized Tenant Access)
        else Access Validated
            Middleware->>Service: TenantContext::setTenant(Company)
            Middleware->>Route: Proceed to Controller Action
            Route->>Scope: Eloquent Model Query (e.g. Lead::all())
            Scope->>DB: SELECT * FROM leads WHERE company_id = {tenant_id}
            DB-->>Scope: Tenant Isolated Results
            Scope-->>Client: 200 OK (Rendered Blade / JSON Response)
        end
    end
```

---

## 4. Core Database Architecture & Entity Relationships

The core foundation tables manage platform accounts, tenants, domain bindings, configurable settings, user roles, granular permissions, and compliance audit logs.

```mermaid
erDiagram
    COMPANIES ||--o{ COMPANY_DOMAINS : "binds"
    COMPANIES ||--o{ COMPANY_SETTINGS : "configures"
    COMPANIES ||--o{ USERS : "employs"
    COMPANIES ||--o{ ROLES : "owns custom"
    COMPANIES ||--o{ AUDIT_LOGS : "logs events"
    USERS ||--o{ ROLE_USER : "assigned"
    ROLES ||--o{ ROLE_USER : "belongs to"
    ROLES ||--o{ PERMISSION_ROLE : "grants"
    PERMISSIONS ||--o{ PERMISSION_ROLE : "attached to"
    USERS ||--o{ AUDIT_LOGS : "triggers"
    USERS ||--o{ LOGIN_HISTORIES : "records"
    COMPANIES ||--o{ LOGIN_HISTORIES : "tracks"

    COMPANIES {
        bigint id PK
        string name "Agency Legal Name"
        string slug UK "Subdomain slug (e.g. apex)"
        string email UK "Agency Primary Email"
        string phone "Contact Number"
        string whatsapp "WhatsApp Hotwire"
        text address "Physical Office Address"
        string city "Default: Lahore"
        string logo_url "Branding Logo Path"
        string primary_color "Brand Theme Hex Code"
        boolean is_active "Operational Flag"
        string status "active | suspended | pending_approval"
        timestamp verified_at "Verification Date"
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at "Soft Deletes"
    }

    COMPANY_DOMAINS {
        bigint id PK
        bigint company_id FK
        string domain UK "e.g. apexproperties.pk"
        boolean is_primary
        boolean is_verified
        string verification_token
        timestamp created_at
        timestamp updated_at
    }

    COMPANY_SETTINGS {
        bigint id PK
        bigint company_id FK
        string key "Config Key"
        text value "Config Value / JSON"
        timestamp created_at
        timestamp updated_at
    }

    USERS {
        bigint id PK
        bigint company_id FK "Nullable for Super Admin"
        string user_type "platform | tenant_staff | public_user"
        string name "Full Name"
        string email UK "Login Email"
        string password "Bcrypt Hash"
        string phone "Mobile Number"
        string whatsapp "Direct WhatsApp"
        string employee_id "Company Staff Code"
        string designation "Job Title"
        string department "Sales | Accounts | Admin"
        bigint manager_id FK "Reports to Manager"
        date joining_date
        boolean is_active "Active Account Flag"
        string avatar_url "Profile Image"
        timestamp email_verified_at
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at "Soft Deletes"
    }

    ROLES {
        bigint id PK
        bigint company_id FK "Nullable for System Roles"
        string name "Display Name"
        string slug "Unique Slug"
        text description
        boolean is_system "Platform Protected Role"
        timestamp created_at
        timestamp updated_at
    }

    PERMISSIONS {
        bigint id PK
        string name "Action Name"
        string slug UK "e.g. leads.view, deals.approve"
        string module "Module Grouping"
        text description
        timestamp created_at
        timestamp updated_at
    }

    ROLE_USER {
        bigint id PK
        bigint user_id FK
        bigint role_id FK
        timestamp created_at
        timestamp updated_at
    }

    PERMISSION_ROLE {
        bigint id PK
        bigint role_id FK
        bigint permission_id FK
        timestamp created_at
        timestamp updated_at
    }

    AUDIT_LOGS {
        bigint id PK
        bigint company_id FK
        bigint user_id FK
        string event "created | updated | deleted | login | export"
        string auditable_type "Polymorphic Model"
        bigint auditable_id "Polymorphic ID"
        json old_values "Pre-modification state"
        json new_values "Post-modification state"
        text description
        string ip_address
        text user_agent
        timestamp created_at
        timestamp updated_at
    }

    LOGIN_HISTORIES {
        bigint id PK
        bigint user_id FK
        bigint company_id FK
        timestamp login_at
        timestamp logout_at
        string ip_address
        text user_agent
        string browser
        string platform "OS"
        string status "successful | failed"
        string failure_reason
        timestamp created_at
        timestamp updated_at
    }
```

---

## 5. Authentication, Roles & Authorization System

### 5.1 Role Hierarchy

1. **Global Platform Roles:**
   - **`super_admin`:** Unrestricted access across all platform configurations, company workspaces, MRR analytics, package tier definitions, and listing moderation.
   - **`platform_manager`:** Manages agency customer success, verifies listing submissions, and reviews agency disputes.
   - **`support_admin`:** Read-only diagnostic access to resolve tenant technical issues without financial modification privileges.

2. **Company Tenant Roles:**
   - **`company_owner`:** Complete authority over the agency workspace, branch configurations, package subscriptions, commission plans, and financial accounts.
   - **`manager` / `general_manager` / `sales_manager`:** Oversees sales agents, executes round-robin lead reallocations, approves deals, and tracks agent attendance.
   - **`agent` / `sales_agent`:** Works assigned buyer/seller leads, schedules physical visits, and updates Kanban stages.
   - **`accountant`:** Manages ledger vouchers, payroll generation, commission disbursements, and expense tracking.
   - **`marketing`:** Manages public listing syndication, AI copywriting, and social media campaigns.

### 5.2 Granular Permissions Matrix
The platform pre-seeds 21 granular permissions across core business modules:
- **Leads:** `leads.view`, `leads.create`, `leads.edit`, `leads.assign`, `leads.export`, `leads.dispute`
- **Properties:** `properties.view`, `properties.create`, `properties.edit`, `properties.delete`, `properties.publish`
- **Deals & Transactions:** `deals.view`, `deals.create`, `deals.approve`
- **HR & Staff:** `staff.manage`, `attendance.manage`, `payroll.manage`
- **Analytics & Settings:** `reports.financial`, `reports.performance`, `settings.manage`

### 5.3 Authentication Interfaces & Error Handlers
- **Unified Login (`/login`, `/admin/login`):** Validates email and password, checks active account status, verifies tenant operational state, and redirects users to their appropriate portal (`/admin` for platform admins, `/workspace` for agency staff).
- **Profile & Security Settings (`/profile`, `/settings`):** Enables updating full name, phone number, WhatsApp contact, password changes with current password confirmation, and session reviews.
- **Access Denied (`resources/views/errors/403.blade.php`):** Clean, branded 403 page informing unauthorized users of missing permissions or cross-tenant restrictions.
- **Tenant Suspended Screen (`resources/views/errors/suspended.blade.php`):** Displayed when an agency workspace is flagged as suspended by platform administrators (e.g. due to overdue subscription or compliance review).

---

## 6. Multi-Tenant Isolation Security Guarantees

The multi-tenant architecture implements 8 automated isolation tests verifying cryptographic and structural separation:

| Test ID | Test Scenario | Architectural Mechanism Verified |
| :--- | :--- | :--- |
| **Test 1** | Tenant XYZ cannot access Tenant ABC users | `TenantScope` filters `users` table by `company_id`. |
| **Test 2** | Tenant ABC cannot view Tenant XYZ records | Private inventory and CRM records of other tenants are excluded from query results. |
| **Test 3** | Company user cannot access Super Admin routes | Route middleware `role.super_admin` intercepts requests with HTTP 403. |
| **Test 4** | Tampering with `X-Tenant-ID` header is blocked | `IdentifyTenant` middleware cross-checks the header against the authenticated user's assigned `company_id`. |
| **Test 5** | Suspended tenant cannot access company dashboard | `checkTenantStatus()` blocks suspended companies and aborts with HTTP 403. |
| **Test 6** | Super Admin retains global management access | Super Admin bypasses `TenantScope` to manage all tenants and platform metrics. |
| **Test 7** | Cross-tenant data leakage blocked in scoped queries | `TenantService::checkUserTenantMembership()` explicitly verifies company membership. |
| **Test 8** | Tenant-aware policies reject unauthorized actions | `TenantService::validateTenantAccess()` throws a 403 `HttpException` when an invalid tenant context is invoked. |


---

## 7. Property Verification & Moderation Architecture

### 7.1 Moderation Flow & Multi-Tenant Boundaries
1. **Agency Workspace Submission:**
   - Properties drafted or submitted by an agency workspace (`/workspace`) inherit the tenant's `company_id`.
   - On submission, the property transitions to `pending_approval` and is assigned a unique alphanumeric code (`PC-XXXX-XXXX`).
   - The listing remains strictly **hidden** from the public marketplace until authorized by platform moderation.
   - Agency users are restricted from self-approving their listings for public marketplace syndication.

2. **Platform Moderation Engine (`/admin/moderation`):**
   - Super Admins and Platform Managers review submissions in a centralized queue equipped with 8 summary metric cards.
   - Moderators review full property specs, image galleries, submitter credentials, duplicate similarity scores, and community report histories.
   - Moderation actions (`approve`, `publish`, `reject`, `request_changes`, `verify`, `dismiss_duplicate`, `archive`, `extend_expiry`) are permanently logged to `property_moderation_reviews`.

### 7.2 Duplicate Listing Detection Pipeline
```
[ Property Submitted ]
         │
         ▼
[ Extract Core Attributes ] ──► (Location, Size Sqft, Price, Purpose, Phone, Title)
         │
         ▼
[ Heuristic Match Query ] ──► Locate existing active listings in same location & type
         │
         ▼
[ Compute Similarity Score ] ──► Size (±5% = 30 pts), Price (±5% = 30 pts),
         │                        Phone match (= 25 pts), Title overlap (= 20 pts)
         ▼
   (Score >= 60%?)
      ├── YES ──► Flag `duplicate_of_property_id`, set similarity score, log alert
      └── NO  ──► Proceed cleanly to Pending Approval queue
```

### 7.3 Multi-Badge Trust Verification System
- **Verified Property:** Physical inspection and title deed clearance performed by Propert Cruise field staff.
- **Verified Agency:** SECP registration and tax NTN verified; grants "Verified Agency" badge across all agency inventory.
- **Verified Phone:** Real-time 6-digit OTP verification via `PhoneVerificationService` with rate limiting and 10-minute expiry.
- **Verified Email:** Signed cryptographic link authentication.

### 7.4 Automated Expiry Daemon
```bash
php artisan properties:check-expiry
```
- Scans active properties where `expires_at <= now()`.
- Automatically transitions them to `expired`.
- Dispatches owner notification idempotently using `expiry_notified_at`.
- Removes expired properties from public marketplace discovery without manual staff intervention.


---

## Employee Attendance & Daily Work Tracking Architecture

- **Tenant Isolation:** Every attendance, break, correction, leave, shift, holiday, activity log, daily report, and notification model uses `BelongsToTenant` (`TenantScope`), and controllers scope queries explicitly to `$tenant->id`.
- **Middleware:** `EnsureDailyAttendance` (`attendance.required`) intercepts `TENANT_STAFF` requests on `/workspace*` and redirects to `/workspace/attendance/check-in` when `AttendanceService::requiresCheckIn()` is true, while exempting `/workspace/attendance*`, `/workspace/heartbeat`, `/profile*`, `/settings*`, and `/logout`.
- **Services:**
  - `App\Services\Attendance\AttendanceService`: Shift resolution, overnight workday date calculation, 24-hour check-in enforcement, break tracking, net working time calculation, heartbeat & transparent idle detection.
  - `App\Services\Attendance\EmployeeWorkReportService`: Aggregates real CRM records (`Lead`, `LeadActivity`, `Property`, `Deal`, `AgencyTask`, `EmployeeActivityLog`) into daily, weekly, and monthly reports.
- **Scheduler:** `attendance:process-daily` runs every 15 minutes (`routes/console.php`) idempotently to flag missing checkouts, mark absences on unexcused non-leave workdays, and snapshot `EmployeeDailyReport` records.
