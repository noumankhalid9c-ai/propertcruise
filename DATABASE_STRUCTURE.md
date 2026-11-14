# PROPERT CRUISE — Database Data Dictionary & Schema Reference
**Multi-Tenant Real Estate SaaS Marketplace & CRM Platform**  
*Core Foundation & Tenancy Infrastructure*

---

## 1. Database Overview & Standards

- **Database Engine:** MySQL 8.0+ / MariaDB 10.4+ (utf8mb4_unicode_ci collation)
- **Primary Keys:** Auto-incrementing unsigned 64-bit BigInt (`BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`)
- **Foreign Keys:** Indexed foreign keys with explicit cascade or set-null constraints
- **Tenant Scoping:** All tenant-owned tables enforce `company_id` (`BIGINT UNSIGNED NOT NULL`) with dedicated index
- **Audit Trails:** Supported via timestamps (`created_at`, `updated_at`), soft deletes (`deleted_at`), and immutable `audit_logs`

---

## 2. Core Tables Data Dictionary

### 2.1 Table: `companies` (Tenants)
The central entity representing an independent real estate agency, brokerage, or developer workspace.

| Column | Data Type | Nullable | Default | Description & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key |
| `name` | `VARCHAR(255)` | No | — | Legal business name of the agency |
| `slug` | `VARCHAR(255)` | No | — | Unique URL identifier / subdomain (e.g. `apex`, `lahore-estates`) `[UNIQUE]` |
| `email` | `VARCHAR(255)` | No | — | Primary corporate contact email `[UNIQUE]` |
| `phone` | `VARCHAR(255)` | Yes | `NULL` | Business phone number |
| `whatsapp` | `VARCHAR(255)` | Yes | `NULL` | Direct WhatsApp line for hot customer leads |
| `address` | `TEXT` | Yes | `NULL` | Physical office location |
| `city` | `VARCHAR(255)` | No | `'Lahore'` | Operational base city |
| `logo_url` | `VARCHAR(255)` | Yes | `NULL` | Relative storage path or public URL for agency branding logo |
| `primary_color`| `VARCHAR(20)` | No | `'#0d6efd'`| Brand primary color hex code for workspace theming |
| `is_active` | `TINYINT(1)` | No | `1` | Operational flag for active subscription / tenant status |
| `is_verified` | `TINYINT(1)` | No | `0` | Platform verification status badge |
| `verified_at` | `TIMESTAMP` | Yes | `NULL` | Timestamp when platform verified agency documentation |
| `status` | `VARCHAR(255)` | No | `'active'` | Operational status: `'active'`, `'suspended'`, `'pending_approval'` |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | Creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | Last modification timestamp |
| `deleted_at` | `TIMESTAMP` | Yes | `NULL` | Soft delete timestamp |

**Indexes & Constraints:**
- `PRIMARY KEY (id)`
- `UNIQUE KEY companies_slug_unique (slug)`
- `UNIQUE KEY companies_email_unique (email)`

---

### 2.2 Table: `company_domains` (Tenant Custom Domains)
Maps custom external domains or subdomains to specific agency tenant workspaces.

| Column | Data Type | Nullable | Default | Description & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key |
| `company_id` | `BIGINT UNSIGNED` | No | — | Foreign key references `companies(id)` `[CASCADE ON DELETE]` |
| `domain` | `VARCHAR(255)` | No | — | Full domain name (e.g. `apexproperties.pk`) `[UNIQUE]` |
| `is_primary` | `TINYINT(1)` | No | `0` | Primary canonical domain flag |
| `is_verified` | `TINYINT(1)` | No | `0` | DNS verification status |
| `verification_token` | `VARCHAR(255)` | Yes | `NULL` | Unique DNS TXT token for ownership verification |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | Record creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | Record modification timestamp |

**Indexes & Constraints:**
- `PRIMARY KEY (id)`
- `UNIQUE KEY company_domains_domain_unique (domain)`
- `FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE`

---

### 2.3 Table: `company_settings` (Tenant Key-Value Configurations)
Stores tenant-specific parameters such as default commission splits, working hours, and branding preferences.

| Column | Data Type | Nullable | Default | Description & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key |
| `company_id` | `BIGINT UNSIGNED` | No | — | Foreign key references `companies(id)` `[CASCADE ON DELETE]` |
| `key` | `VARCHAR(255)` | No | — | Unique configuration key per tenant |
| `value` | `TEXT` | Yes | `NULL` | String or JSON serialized configuration value |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | Creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | Update timestamp |

**Indexes & Constraints:**
- `PRIMARY KEY (id)`
- `UNIQUE KEY company_settings_company_id_key_unique (company_id, key)`
- `FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE`

---

### 2.4 Table: `users` (Global and Tenant Users)
Unified user authentication entity supporting platform administrators, tenant agency employees, and public marketplace users.

| Column | Data Type | Nullable | Default | Description & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key |
| `company_id` | `BIGINT UNSIGNED` | Yes | `NULL` | References `companies(id)`. Null for platform Super Admins. |
| `user_type` | `VARCHAR(255)` | No | `'tenant_staff'` | Type: `'platform'`, `'tenant_staff'`, `'public_user'` |
| `name` | `VARCHAR(255)` | No | — | User's full name |
| `email` | `VARCHAR(255)` | No | — | Unique login email `[UNIQUE]` |
| `email_verified_at` | `TIMESTAMP` | Yes | `NULL` | Timestamp of email verification |
| `password` | `VARCHAR(255)` | No | — | Bcrypt encrypted password hash |
| `phone` | `VARCHAR(255)` | Yes | `NULL` | Mobile phone number |
| `whatsapp` | `VARCHAR(255)` | Yes | `NULL` | WhatsApp direct contact number |
| `employee_id` | `VARCHAR(255)` | Yes | `NULL` | Agency staff internal employee badge/code |
| `designation` | `VARCHAR(255)` | Yes | `NULL` | Professional job title (e.g. Senior Property Consultant) |
| `department` | `VARCHAR(255)` | Yes | `NULL` | Department (e.g. Sales, Rental, Accounts) |
| `branch` | `VARCHAR(255)` | Yes | `NULL` | Office branch location (e.g. DHA Phase 6 Branch) |
| `manager_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Self-referencing FK `users(id)` for reporting hierarchy |
| `joining_date` | `DATE` | Yes | `NULL` | Official date of employment |
| `is_active` | `TINYINT(1)` | No | `1` | Active/disabled account status flag |
| `status` | `VARCHAR(255)` | No | `'active'` | Account status: `'active'`, `'inactive'`, `'suspended'`, `'pending_verification'` |
| `avatar_url` | `VARCHAR(255)` | Yes | `NULL` | Profile avatar image path |
| `bio` | `TEXT` | Yes | `NULL` | Public agent biography |
| `two_factor_enabled` | `TINYINT(1)` | No | `0` | Two-Factor Authentication flag |
| `two_factor_secret` | `VARCHAR(255)` | Yes | `NULL` | Encrypted 2FA secret |
| `last_login_at`| `TIMESTAMP` | Yes | `NULL` | Timestamp of latest successful sign-in |
| `remember_token`| `VARCHAR(100)` | Yes | `NULL` | Laravel remember-me session token |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | Creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | Update timestamp |
| `deleted_at` | `TIMESTAMP` | Yes | `NULL` | Soft delete timestamp |

**Indexes & Constraints:**
- `PRIMARY KEY (id)`
- `UNIQUE KEY users_email_unique (email)`
- `INDEX users_company_id_user_type_index (company_id, user_type)`
- `INDEX users_company_id_status_index (company_id, status)`
- `FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL`
- `FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL`

---

### 2.5 Table: `roles` (Role-Based Access Control)
Stores built-in system roles as well as tenant-specific customized roles.

| Column | Data Type | Nullable | Default | Description & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key |
| `company_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Null for global system roles; tenant FK for custom roles |
| `name` | `VARCHAR(255)` | No | — | Human-readable role title (e.g. "Agency Manager") |
| `slug` | `VARCHAR(255)` | No | — | Programmatic slug (e.g. `super_admin`, `company_owner`, `agent`) |
| `description` | `TEXT` | Yes | `NULL` | Detailed description of role duties and scope |
| `is_system` | `TINYINT(1)` | No | `0` | Flag protecting platform-level built-in roles |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | Creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | Modification timestamp |

**Indexes & Constraints:**
- `PRIMARY KEY (id)`
- `UNIQUE KEY roles_company_id_slug_unique (company_id, slug)`
- `FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE`

---

### 2.6 Table: `permissions` (Granular Permissions)
Defines atomic permissions across system modules (leads, properties, deals, payroll, reports).

| Column | Data Type | Nullable | Default | Description & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key |
| `name` | `VARCHAR(255)` | No | — | Display label (e.g. "Create Leads") |
| `slug` | `VARCHAR(255)` | No | — | Permission identifier slug (e.g. `leads.create`) `[UNIQUE]` |
| `module` | `VARCHAR(255)` | No | — | Module category: `leads`, `properties`, `deals`, `staff`, `reports` |
| `description` | `TEXT` | Yes | `NULL` | Description of access granted |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | Creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | Modification timestamp |

**Indexes & Constraints:**
- `PRIMARY KEY (id)`
- `UNIQUE KEY permissions_slug_unique (slug)`

---

### 2.7 Table: `role_user` (User Role Assignments)
Associates users with their assigned system or tenant roles.

| Column | Data Type | Nullable | Default | Description & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key |
| `user_id` | `BIGINT UNSIGNED` | No | — | Foreign key references `users(id)` `[CASCADE ON DELETE]` |
| `role_id` | `BIGINT UNSIGNED` | No | — | Foreign key references `roles(id)` `[CASCADE ON DELETE]` |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | Creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | Modification timestamp |

**Indexes & Constraints:**
- `PRIMARY KEY (id)`
- `UNIQUE KEY role_user_user_id_role_id_unique (user_id, role_id)`
- `FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE`
- `FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE`

---

### 2.8 Table: `permission_role` (Role Permission Mapping)
Maps permissions to specific roles.

| Column | Data Type | Nullable | Default | Description & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key |
| `role_id` | `BIGINT UNSIGNED` | No | — | Foreign key references `roles(id)` `[CASCADE ON DELETE]` |
| `permission_id`| `BIGINT UNSIGNED` | No | — | Foreign key references `permissions(id)` `[CASCADE ON DELETE]` |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | Creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | Modification timestamp |

**Indexes & Constraints:**
- `PRIMARY KEY (id)`
- `UNIQUE KEY permission_role_role_id_permission_id_unique (role_id, permission_id)`
- `FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE`
- `FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE`

---

### 2.9 Table: `audit_logs` (Security & Activity Compliance)
Immutable, comprehensive activity log recording user authentication, data modifications, state transitions, and export actions across all tenants.

| Column | Data Type | Nullable | Default | Description & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key |
| `company_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Tenant context for the event. References `companies(id)`. |
| `user_id` | `BIGINT UNSIGNED` | Yes | `NULL` | User who triggered the action. References `users(id)`. |
| `event` | `VARCHAR(255)` | No | — | Event type: `created`, `updated`, `deleted`, `login`, `export`, `status_change` |
| `auditable_type`| `VARCHAR(255)` | Yes | `NULL` | Polymorphic model class name (e.g. `App\Models\Deal`) |
| `auditable_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Polymorphic record primary key ID |
| `old_values` | `JSON` | Yes | `NULL` | Snapshot of changed attributes before modification |
| `new_values` | `JSON` | Yes | `NULL` | Snapshot of attributes after modification |
| `description` | `TEXT` | Yes | `NULL` | Human-readable event description |
| `ip_address` | `VARCHAR(45)` | Yes | `NULL` | Client IPv4 or IPv6 address |
| `user_agent` | `TEXT` | Yes | `NULL` | Browser User-Agent string |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | Event timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | Update timestamp |

**Indexes & Constraints:**
- `PRIMARY KEY (id)`
- `INDEX audit_logs_auditable_type_auditable_id_index (auditable_type, auditable_id)`
- `INDEX audit_logs_company_id_event_index (company_id, event)`
- `INDEX audit_logs_company_id_created_at_index (company_id, created_at)`
- `FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE`
- `FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL`

---

### 2.10 Table: `login_histories` (Sign-In Audit & Device Tracking)
Chronological record of authentication attempts, IP addresses, client browsers, device operating systems, and session outcomes.

| Column | Data Type | Nullable | Default | Description & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key |
| `user_id` | `BIGINT UNSIGNED` | No | — | Foreign key references `users(id)` `[CASCADE ON DELETE]` |
| `company_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Tenant context if tenant user. References `companies(id)`. |
| `login_at` | `TIMESTAMP` | No | — | Timestamp of login attempt |
| `logout_at` | `TIMESTAMP` | Yes | `NULL` | Timestamp when user signed out |
| `ip_address` | `VARCHAR(45)` | Yes | `NULL` | Client IPv4 or IPv6 address |
| `user_agent` | `TEXT` | Yes | `NULL` | Raw browser User-Agent string |
| `browser` | `VARCHAR(100)` | Yes | `NULL` | Normalized browser name (Chrome, Safari, Firefox, Edge) |
| `platform` | `VARCHAR(100)` | Yes | `NULL` | Client OS (Windows, macOS, Linux, Android, iOS) |
| `status` | `VARCHAR(20)` | No | `'successful'` | Outcome: `'successful'`, `'failed'` |
| `failure_reason`| `VARCHAR(255)` | Yes | `NULL` | Failure cause (e.g. Invalid password, Account suspended) |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | Creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | Update timestamp |

**Indexes & Constraints:**
- `PRIMARY KEY (id)`
- `INDEX login_histories_user_id_login_at_index (user_id, login_at)`
- `INDEX login_histories_company_id_login_at_index (company_id, login_at)`
- `FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE`
- `FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE`

