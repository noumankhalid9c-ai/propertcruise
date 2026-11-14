# PROPERT CRUISE — Authentication & Account Security Guide
**Multi-Tenant Real Estate SaaS Marketplace & CRM Platform**  
*Phase 2 Step 5 Implementation Reference*

---

## 1. Authentication Architecture Overview

Propert Cruise enforces a multi-tiered authentication and session management architecture designed to serve both global platform administrators and multi-tenant agency brokerages while maintaining tenant isolation and data security.

### Key Capabilities
- **Unified Login Portal:** Accessible at `/login` and `/admin/login`.
- **Role-Based Redirects:**
  - `super_admin`, `platform_manager`, `support_admin` $\rightarrow$ `/admin` (Platform Control Center)
  - `company_owner`, `company_admin`, `manager`, `agent`, `accountant`, etc. $\rightarrow$ `/workspace` (Agency Workspace)
  - `public_user` (Buyers / Sellers / Investors) $\rightarrow$ `/` (Public Marketplace)
- **Protection Against Brute-Force Attacks:** Stateful rate limiting using `Illuminate\Support\Facades\RateLimiter` allowing 5 failed attempts per IP + normalized email before triggering a 60-second cooldown lock.
- **Session Security:** Session regeneration upon login (`$request->session()->regenerate()`), session invalidation upon sign-out, remember-me token handling, and explicit CSRF validation on all POST/PUT/DELETE requests.
- **Audit & Sign-In History:** Every sign-in attempt (successful or failed) is stored in the `login_histories` table with IP address, browser, platform, and failure reason, as well as logged in `audit_logs`.

---

## 2. Authentication Workflows

### 2.1 Sign-In Lifecycle Flow

```mermaid
sequenceDiagram
    autonumber
    actor User as User / Broker / Admin
    participant Web as Web Browser
    participant Controller as WebAuthController
    participant Limiter as RateLimiter
    participant DB as MySQL Database
    participant History as LoginHistory & AuditLogger

    User->>Web: Enter Email & Password
    Web->>Controller: POST /login
    Controller->>Limiter: Check throttle limit (5 attempts max)
    alt Rate limit exceeded
        Limiter-->>Controller: Too Many Attempts Lockout
        Controller-->>Web: 429 / Redirect back with countdown error
    else Within limit
        Controller->>DB: Query user by email (User::withoutGlobalScopes())
        alt Invalid credentials
            Limiter->>Limiter: Hit throttle count
            Controller->>History: Record failed attempt ("Invalid password")
            Controller-->>Web: Redirect back with invalid credentials error
        else Valid password
            alt Account Suspended
                Controller->>History: Record failed attempt ("Account suspended")
                Controller-->>Web: Redirect to /suspended
            else Account Inactive
                Controller->>History: Record failed attempt ("Account inactive")
                Controller-->>Web: Redirect back with deactivated error
            else Tenant Workspace Suspended
                Controller->>History: Record failed attempt ("Tenant workspace suspended")
                Controller-->>Web: Redirect to /suspended
            else Account Valid & Active
                Limiter->>Limiter: Clear throttle key
                Controller->>Web: Regenerate Session & Set Remember Cookie
                Controller->>History: Record successful login (IP, Browser, OS, Timestamp)
                alt Email Pending Verification
                    Controller-->>Web: Redirect to /email/verify
                else Fully Verified
                    Controller-->>Web: Redirect based on role (/admin or /workspace)
                end
            end
        end
    end
```

---

## 3. Registration Workflows

### A. Public Client Registration (`/register`)
- Available to individual buyers, sellers, and property seekers.
- Does not grant access to internal agency or platform administrative features.
- Automatically assigns `user_type: public_user` and the system role `b2c_user`.
- Cannot be used to register as `super_admin` or `company_owner`.

### B. Company Agency Onboarding (`/register-agency`)
- Provisions a new agency brokerage with a 14-day free trial on selected SaaS package tiers (Basic, Premium, Gold, Custom).
- Creates the tenant record (`Company`), provisions custom subdomains, attaches initial quota allocations, and creates the primary `company_owner` account.

### C. Company Staff Registration (`/workspace/users/create`)
- Executed by Company Owners or authorized Company Administrators inside the tenant workspace.
- The new user automatically inherits the authenticated tenant's `company_id`.
- Tenant ID cannot be modified or overridden via client inputs.
- Attempts by company users to assign global platform roles (such as `super_admin`) are intercepted with HTTP 403 Forbidden.

---

## 4. Password Reset & Email Verification

### 4.1 Secure Password Reset
1. User requests a reset link via `GET /forgot-password`.
2. System verifies existence of email in `users` table and creates a cryptographic 64-character token hashed in `password_reset_tokens`.
3. User visits `GET /reset-password/{token}?email=...`.
4. Password is updated via `POST /reset-password` requiring minimum 8 characters and confirmation match.
5. Token is deleted immediately to prevent replay attacks and an audit event (`password_reset_completed`) is logged.

### 4.2 Email Verification
- Users created with status `pending_verification` must confirm their email address before accessing protected areas.
- Signed SHA-1 hash links are generated (`GET /email/verify/{id}/{hash}`).
- Upon verification, `email_verified_at` is stamped, account status is transitioned to `active`, and logged in `audit_logs`.

---

## 5. Account Status Management

Users operate under four distinct account statuses:

| Status | Authentication Permitted | Application Access | Behavior |
| :--- | :--- | :--- | :--- |
| **`active`** | Yes | Full permitted access | Operational account. |
| **`inactive`** | No | Blocked | User cannot sign in. Existing sessions are terminated. |
| **`suspended`** | No | Redirected to `/suspended` | Account suspended by Super Admin or Company Owner due to policy or billing. |
| **`pending_verification`** | Yes (restricted) | Restricted to `/email/verify` | Must complete email confirmation before accessing features. |

---

## 6. Creating the Initial Super Admin Securely

The platform includes a dedicated database seeder to establish the initial master administrator:

```bash
export PATH="/Applications/XAMPP/xamppfiles/bin:$PATH"
php artisan db:seed --class=SuperAdminSeeder
```

Default credentials seeded:
- **Email:** `admin@propertcruise.com`
- **Password:** `Admin@12345`
- **Role:** `super_admin`
- **User Type:** `platform`
- **Tenant ID:** `NULL` (Global Scope)

To change or create a new Super Admin via Artisan tinker:
```bash
php artisan tinker
```
```php
$admin = \App\Models\User::withoutGlobalScopes()->create([
    'name' => 'Master Administrator',
    'email' => 'master@propertcruise.com',
    'password' => \Illuminate\Support\Facades\Hash::make('YourSecurePasswordHere'),
    'user_type' => \App\Enums\UserType::PLATFORM,
    'is_active' => true,
    'status' => 'active',
    'email_verified_at' => now(),
]);

$role = \App\Models\Role::where('slug', 'super_admin')->first();
$admin->roles()->attach($role->id);
```

