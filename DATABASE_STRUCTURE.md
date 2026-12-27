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
| `agency_code` | `VARCHAR(30)` | Yes | `NULL` | Platform unique agency ID (e.g. `PC-001`, `PC-002`) `[UNIQUE]` |
| `name` | `VARCHAR(255)` | No | — | Public trading name of the agency |
| `registered_business_name` | `VARCHAR(255)` | Yes | `NULL` | SECP or FBR legal business registration name |
| `business_registration_number` | `VARCHAR(100)` | Yes | `NULL` | FBR NTN or SECP incorporation number |
| `owner_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Foreign key referencing primary agency owner `[users.id]` |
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
| `verification_status` | `VARCHAR(50)` | No | `'not_submitted'` | Verification queue: `'not_submitted'`, `'pending'`, `'verified'`, `'rejected'`, `'suspended'` |
| `verified_at` | `TIMESTAMP` | Yes | `NULL` | Timestamp when platform verified agency documentation |
| `status` | `VARCHAR(255)` | No | `'active'` | Operational status: `'active'`, `'suspended'`, `'deactivated'` |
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


---

### 2.11 Table: `properties` (Real Estate Inventory & Moderation)
Central listings inventory supporting marketplace discovery, B2B agency inventory, and multi-stage verification moderation.

| Column | Data Type | Nullable | Default | Description & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key |
| `company_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Tenant agency ID. References `companies(id)`. |
| `creator_user_id` | `BIGINT UNSIGNED` | Yes | `NULL` | User who created/submitted listing. References `users(id)`. |
| `assigned_agent_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Assigned real estate agent. References `users(id)`. |
| `location_id` | `BIGINT UNSIGNED` | No | — | References `locations(id)`. |
| `unique_code` | `VARCHAR(30)` | No | — | Canonical alphanumeric identifier (e.g. `PC-DHA6-8492`) `[UNIQUE]` |
| `title` | `VARCHAR(255)` | No | — | Marketing headline |
| `slug` | `VARCHAR(255)` | No | — | SEO URL slug |
| `description` | `TEXT` | Yes | `NULL` | Full property narrative |
| `property_type` | `VARCHAR(50)` | No | — | House, flat, residential_plot, commercial_plot, etc. |
| `purpose` | `VARCHAR(30)` | No | `'for_sale'` | `for_sale`, `for_rent`, `investment` |
| `status` | `VARCHAR(30)` | No | `'available'` | `available`, `reserved`, `sold`, `rented`, `unavailable` |
| `moderation_status` | `VARCHAR(30)` | No | `'pending'` | Lifecycle: `draft`, `pending`, `pending_approval`, `approved`, `published`, `rejected`, `expired`, `archived` |
| `price` | `DECIMAL(15,2)`| No | — | Listing price |
| `currency` | `VARCHAR(10)` | No | `'PKR'` | Currency code |
| `size` | `DECIMAL(10,2)`| No | — | Physical size |
| `size_unit` | `VARCHAR(20)` | No | `'marla'` | `marla`, `kanal`, `sq_ft`, `sq_yards` |
| `size_in_sqft` | `DECIMAL(12,2)`| No | — | Normalized square feet for universal search filtering |
| `is_public` | `TINYINT(1)` | No | `1` | Marketplace public visibility flag |
| `is_featured` | `TINYINT(1)` | No | `0` | Homepage & banner placement flag |
| `is_verified` | `TINYINT(1)` | No | `0` | Official Verified Property Badge |
| `verified_at` | `TIMESTAMP` | Yes | `NULL` | Timestamp when property badge granted |
| `verified_by_user_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Moderator user ID who verified. References `users(id)`. |
| `published_at` | `TIMESTAMP` | Yes | `NULL` | Live marketplace publication timestamp |
| `submitted_at` | `TIMESTAMP` | Yes | `NULL` | Timestamp when submitted for moderation |
| `expires_at` | `TIMESTAMP` | Yes | `NULL` | Listing expiration date |
| `expiry_notified_at` | `TIMESTAMP` | Yes | `NULL` | Timestamp when expiration notice was dispatched |
| `duplicate_of_property_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Suspected duplicate target ID. References `properties(id)`. |
| `is_duplicate_dismissed` | `TINYINT(1)` | No | `0` | Flag indicating duplicate was dismissed as false positive |
| `duplicate_similarity_score` | `INT` | Yes | `NULL` | Composite heuristic duplicate score (0-100%) |
| `phone_verified_at` | `TIMESTAMP` | Yes | `NULL` | Owner/contact phone verification timestamp |
| `rejection_reason` | `VARCHAR(255)` | Yes | `NULL` | Standardized rejection category |
| `rejection_notes` | `TEXT` | Yes | `NULL` | Moderator feedback notes for owner corrections |
| `internal_notes` | `TEXT` | Yes | `NULL` | Internal staff-only notes |
| `features` | `JSON` | Yes | `NULL` | Amenities & features list |
| `specifications` | `JSON` | Yes | `NULL` | Technical structural details |

**Indexes & Constraints:**
- `PRIMARY KEY (id)`
- `UNIQUE KEY properties_unique_code_unique (unique_code)`
- `INDEX properties_company_id_is_public_status_index (company_id, is_public, status)`
- `INDEX properties_moderation_status_is_public_index (moderation_status, is_public)`
- `INDEX properties_expires_at_moderation_status_index (expires_at, moderation_status)`
- `FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL`
- `FOREIGN KEY (creator_user_id) REFERENCES users(id) ON DELETE SET NULL`
- `FOREIGN KEY (location_id) REFERENCES locations(id)`
- `FOREIGN KEY (verified_by_user_id) REFERENCES users(id) ON DELETE SET NULL`
- `FOREIGN KEY (duplicate_of_property_id) REFERENCES properties(id) ON DELETE SET NULL`

---

### 2.12 Table: `property_moderation_reviews` (Audit Trail)
Permanent chronological history of moderation events, approvals, rejections, duplicate warnings, and badge grants.

| Column | Data Type | Nullable | Default | Description & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key |
| `property_id` | `BIGINT UNSIGNED` | No | — | References `properties(id)` `[CASCADE ON DELETE]` |
| `reviewer_user_id`| `BIGINT UNSIGNED` | Yes | `NULL` | Moderator or Submitter user ID. References `users(id)`. |
| `action` | `VARCHAR(255)` | No | — | Action: `approved`, `published`, `rejected`, `edit_requested`, `resubmitted`, `flagged_duplicate`, `duplicate_dismissed`, `badge_verified`, `badge_unverified`, `archived`, `expired`, `expiry_extended` |
| `rejection_reason`| `VARCHAR(255)` | Yes | `NULL` | Predefined reason category |
| `notes` | `TEXT` | Yes | `NULL` | Reviewer notes and explanation |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | Event timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | Record timestamp |

---

### 2.13 Table: `phone_verifications` (Mobile Security & OTP)
Stores SMS verification sessions, expiration countdowns, and rate limiting tracking.

| Column | Data Type | Nullable | Default | Description & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key |
| `user_id` | `BIGINT UNSIGNED` | Yes | `NULL` | User requesting OTP if authenticated. References `users(id)`. |
| `phone` | `VARCHAR(255)` | No | — | Normalized phone number |
| `otp_code` | `VARCHAR(255)` | No | — | Bcrypt-hashed 6-digit verification code |
| `expires_at` | `TIMESTAMP` | No | — | 10-minute validity expiry |
| `verified_at` | `TIMESTAMP` | Yes | `NULL` | Successful verification timestamp |
| `attempts` | `INT` | No | `0` | Failed attempts counter (locks at 5) |
| `method` | `VARCHAR(50)` | No | `'sms'` | Delivery channel: `sms`, `whatsapp` |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | Creation timestamp |

---

### 2.14 Table: `property_reports` (Consumer Moderation & Abuse Queue)
Community reports submitted against properties on the marketplace.

| Column | Data Type | Nullable | Default | Description & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key |
| `property_id` | `BIGINT UNSIGNED` | No | — | References `properties(id)` `[CASCADE ON DELETE]` |
| `reporter_user_id`| `BIGINT UNSIGNED` | Yes | `NULL` | Registered user reporting. References `users(id)`. |
| `reporter_name` | `VARCHAR(255)` | Yes | `NULL` | Reporter name (if anonymous/guest) |
| `reporter_email` | `VARCHAR(255)` | Yes | `NULL` | Reporter email |
| `reporter_phone` | `VARCHAR(50)` | Yes | `NULL` | Reporter phone |
| `reason` | `VARCHAR(255)` | No | — | `fake_listing`, `sold_already`, `wrong_location`, `wrong_price`, `suspicious_fraud`, `duplicate`, `other` |
| `details` | `TEXT` | Yes | `NULL` | Reporter explanation |
| `evidence_attachment`| `VARCHAR(255)`| Yes | `NULL` | Storage path of evidence document |
| `status` | `VARCHAR(50)` | No | `'pending'` | `pending`, `reviewed`, `dismissed`, `action_taken` |
| `admin_notes` | `TEXT` | Yes | `NULL` | Staff investigation notes |
| `resolved_by_user_id`| `BIGINT UNSIGNED`| Yes | `NULL` | Moderator who resolved. References `users(id)`. |
| `resolved_at` | `TIMESTAMP` | Yes | `NULL` | Resolution timestamp |

---

### 2.15 Table: `leads` (Global Marketplace & Agency CRM Leads)
Inquiries, potential buyers, and property seekers routed through marketplace or entered via Super Admin.

| Column | Data Type | Nullable | Default | Description & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key |
| `lead_code` | `VARCHAR(30)` | Yes | `NULL` | Platform unique tracking code (`PC-LD-XXXXX`) `[UNIQUE]` |
| `company_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Tenant agency assigned (`NULL` = Unassigned Global Pool). References `companies(id)`. |
| `pipeline_stage_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Active CRM Kanban pipeline stage. References `pipeline_stages(id)`. |
| `assigned_user_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Specific internal sales consultant assigned (Level 2). References `users(id)`. |
| `assigned_by_user_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Super Admin or Manager who assigned lead. References `users(id)`. |
| `creator_user_id` | `BIGINT UNSIGNED` | Yes | `NULL` | User who created the lead record. References `users(id)`. |
| `customer_name` | `VARCHAR(255)` | No | — | Client full name |
| `phone` | `VARCHAR(50)` | No | — | Primary contact number |
| `whatsapp` | `VARCHAR(50)` | Yes | `NULL` | Direct WhatsApp line |
| `email` | `VARCHAR(255)` | Yes | `NULL` | Email address |
| `purpose` | `VARCHAR(30)` | No | `'for_sale'` | Inquiry intention: `for_sale`, `for_rent`, `investment`, `wanted` |
| `preferred_city` | `VARCHAR(100)` | No | `'Lahore'` | Operational target city |
| `preferred_society` | `VARCHAR(100)` | Yes | `NULL` | Preferred housing society (e.g. DHA Phase 6, Bahria Town) |
| `preferred_property_type`| `VARCHAR(50)` | Yes | `NULL` | `Residential Plot`, `House / Villa`, `Commercial Plot`, `Apartment` |
| `preferred_size` | `VARCHAR(50)` | Yes | `NULL` | `1 Kanal`, `10 Marla`, `5 Marla` |
| `budget` | `DECIMAL(15,2)` | Yes | `NULL` | Approximate client budget in PKR |
| `source` | `VARCHAR(50)` | No | `'marketplace'` | Acquisition source: `marketplace`, `super_admin_manual`, `phone_inquiry`, `facebook_ads`, `referral` |
| `status` | `VARCHAR(50)` | No | `'new'` | Lead lifecycle stage (`new`, `contacted`, `site_visit`, `closed_won`, `lost`) |
| `assignment_status` | `VARCHAR(30)` | No | `'unassigned'`| `unassigned`, `assigned_to_agency`, `in_progress`, `converted`, `lost`, `transferred` |
| `priority` | `VARCHAR(20)` | No | `'medium'` | `urgent`, `high`, `medium`, `low` |
| `assigned_at` | `TIMESTAMP` | Yes | `NULL` | Timestamp of Level 1 agency assignment |
| `notes` | `TEXT` | Yes | `NULL` | Special client instructions |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | Creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | Modification timestamp |

---

### 2.16 Table: `lead_assignment_histories` (Two-Level Routing Audit Trail)
Permanent immutable history of lead distributions, transfers between agencies, agent delegations, and unassignments.

| Column | Data Type | Nullable | Default | Description & Constraints |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | No | Auto | Primary Key |
| `lead_id` | `BIGINT UNSIGNED` | No | — | References `leads(id)` `[CASCADE ON DELETE]` |
| `from_company_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Source agency (`NULL` if from Global Pool). References `companies(id)`. |
| `to_company_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Destination agency (`NULL` if unassigned). References `companies(id)`. |
| `from_user_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Previous assigned agent. References `users(id)`. |
| `to_user_id` | `BIGINT UNSIGNED` | Yes | `NULL` | New assigned agent. References `users(id)`. |
| `assigned_by_user_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Super Admin or Agency Manager who authorized change. References `users(id)`. |
| `assignment_type` | `VARCHAR(50)` | No | `'manual'` | Routing type: `manual`, `bulk`, `transfer`, `unassign`, `level2` |
| `notes` | `TEXT` | Yes | `NULL` | Operational reason for assignment or transfer |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | Timestamp of action |



---

## Employee Management, Attendance & Daily Work Tracking Tables (`2026_12_27_000001`)

- `employee_shifts`: `company_id`, `name`, `start_time`, `end_time`, `grace_period_minutes`, `half_day_threshold_minutes`, `max_break_minutes`, `idle_threshold_minutes`, `is_overnight`, `is_default`, `allow_wfh`, `timezone`, `working_days` (JSON), `department`, `branch`, `is_active`.
- `agency_holidays`: `company_id`, `title`, `holiday_date`, `is_recurring`, `notes` (unique `['company_id', 'holiday_date']`).
- `users` (extended): `team`, `employment_type`, `base_salary`, `shift_id`, `invitation_token`, `invited_at`, `password_set_at`, `last_activity_at`.
- `attendances` (extended): `shift_id`, `check_in_at`, `check_out_at`, `check_in_method`, `total_break_minutes`, `net_working_minutes`, `late_minutes`, `early_checkout_minutes`, `overtime_minutes`, `is_incomplete`, `is_work_from_home`, `live_status`, `last_heartbeat_at`, `corrected_by_user_id`, `corrected_at`.
- `attendance_breaks`: `company_id`, `attendance_id`, `user_id`, `break_type`, `started_at`, `ended_at`, `duration_minutes`, `is_excessive`, `notes`.
- `attendance_corrections`: `company_id`, `attendance_id`, `user_id`, `date`, `original_check_in_at`, `requested_check_in_at`, `original_check_out_at`, `requested_check_out_at`, `reason`, `evidence_path`, `status`, `reviewed_by_user_id`, `reviewed_at`, `review_notes`.
- `leave_requests` (extended): `attachment_path`.
- `leave_balances`: `company_id`, `user_id`, `year`, `leave_type`, `allocated_days`, `used_days`.
- `employee_activity_logs`: `company_id`, `user_id`, `activity_type`, `related_type`, `related_id`, `description`, `source`, `occurred_at`.
- `employee_daily_reports`: `company_id`, `user_id`, `report_date`, `attendance_id`, `summary` (JSON), `generated_at` (unique `['company_id', 'user_id', 'report_date']`).
- `attendance_notifications`: `company_id`, `user_id`, `recipient_user_id`, `type`, `title`, `message`, `for_date`, `read_at`, `sent_email_at` (deduplicated unique key).
