# PROPERT CRUISE — Role & Permission Management Guide
**Multi-Tenant Real Estate SaaS Marketplace & CRM Platform**  
*Granular RBAC & Tenant-Isolated Authorization Reference*

---

## 1. Role-Based Access Control (RBAC) Architecture

Propert Cruise implements a two-tier Role-Based Access Control architecture:
1. **Global Platform Roles:** Platform administrators with cross-tenant oversight.
2. **Tenant-Scoped Company Roles:** Brokerage-specific job titles with strictly isolated permissions and user assignments.

```
                                [ PROPERT CRUISE RBAC ]
                                           |
           +-------------------------------+-------------------------------+
           |                                                               |
  [ GLOBAL ROLES ]                                                [ COMPANY ROLES ]
  - Super Admin (super_admin)                                     - Company Owner (company_owner)
  - Platform Manager (platform_manager)                           - Company Administrator (company_admin)
  - Support Administrator (support_admin)                         - General Manager (general_manager)
                                                                  - Sales Manager (sales_manager / manager)
                                                                  - Team Leader (team_leader)
                                                                  - Sales Agent (agent / sales_agent)
                                                                  - Accountant (accountant)
                                                                  - HR Manager (hr_manager)
                                                                  - Marketing Manager (marketing_manager)
                                                                  - [ Custom Agency Roles ]
```

---

## 2. Predefined System Roles

### 2.1 Global Platform Roles
*These roles are platform-protected (`is_system = true`, `company_id = NULL`) and cannot be assigned by tenant users.*

| Role Slug | Display Title | Description & Scope of Authority |
| :--- | :--- | :--- |
| **`super_admin`** | Super Admin | Unrestricted global access to all platform configurations, billing, listing moderation, user directories, and tenant workspaces. |
| **`platform_manager`** | Platform Manager | Manages platform health, audits listings, verifies agency credentials, and reviews performance analytics without access to restricted system settings. |
| **`support_admin`** | Support Administrator | Diagnostic read-only access to assist agency accounts with troubleshooting. Cannot access tenant financial ledgers. |

### 2.2 Company Agency Roles
*These roles are operational within an agency workspace.*

| Role Slug | Display Title | Description & Typical Assignment |
| :--- | :--- | :--- |
| **`company_owner`** | Company Owner | Principal broker / agency owner with complete control over staff, custom roles, branch settings, financials, and CRM. |
| **`company_admin`** | Company Administrator | Assists the agency owner in managing staff accounts, role permissions, and operational settings. |
| **`general_manager`** | General Manager | Executive supervision over sales managers, deal approvals, staff attendance, and financial ledgers. |
| **`sales_manager`** | Sales Manager | Supervises sales agent teams, manages lead assignments, reviews client visits, and approves deal contracts. |
| **`team_leader`** | Team Leader | Leads an agent squad, monitors daily visit targets, and assists with customer negotiations. |
| **`agent`** | Sales Agent | Frontline consultant managing assigned inquiries, logging call activities, and creating deals. |
| **`accountant`** | Accountant | Financial ledger entries, expense vouchers, commission splits, and monthly payroll itemization. |
| **`hr_manager`** | HR Manager | Employee profiles, onboarding, daily attendance tracking, leaves, and salary structures. |
| **`marketing_manager`** | Marketing Manager | Public listing syndication, social media templates, and marketing campaigns. |

---

## 3. Granular Permission Naming Convention

Permissions adhere to a standardized `{module}.{action}` naming convention across all application modules:

### Standardized Actions
1. **`view`**: Read and list records in the module.
2. **`create`**: Author and submit new records.
3. **`edit`**: Modify existing records within the authorized tenant scope.
4. **`delete`**: Remove or soft-delete records.
5. **`approve`**: Operational authorization (e.g. approving deals, leaves, or listings).
6. **`assign`**: Reallocate records to team members (e.g. leads, tasks, roles).
7. **`transfer`**: Move records across agents or branches.
8. **`export`**: Stream or download CSV, Excel, or PDF reports.
9. **`manage`**: Full administrative configuration of the module.

### Core Permission Catalog
| Module | Permission Slugs |
| :--- | :--- |
| **Users** | `users.view`, `users.create`, `users.edit`, `users.delete`, `users.assign`, `users.export`, `users.manage` |
| **Roles** | `roles.view`, `roles.create`, `roles.edit`, `roles.delete`, `roles.manage` |
| **Permissions** | `permissions.view`, `permissions.manage` |
| **Leads** | `leads.view`, `leads.create`, `leads.edit`, `leads.delete`, `leads.approve`, `leads.assign`, `leads.transfer`, `leads.export`, `leads.manage`, `leads.dispute` |
| **Properties** | `properties.view`, `properties.create`, `properties.edit`, `properties.delete`, `properties.approve`, `properties.publish`, `properties.export`, `properties.manage` |
| **Deals** | `deals.view`, `deals.create`, `deals.edit`, `deals.delete`, `deals.approve`, `deals.export`, `deals.manage` |
| **Staff & HR** | `staff.view`, `staff.create`, `staff.edit`, `staff.delete`, `staff.manage` |
| **Attendance** | `attendance.view`, `attendance.manage` |
| **Payroll** | `payroll.view`, `payroll.create`, `payroll.approve`, `payroll.manage` |
| **Reports** | `reports.view`, `reports.financial`, `reports.performance`, `reports.export` |
| **Settings** | `settings.view`, `settings.edit`, `settings.manage` |
| **Audit** | `audit.view`, `audit.export` |

---

## 4. Custom Role Management Workflow

Company Owners and authorized Company Administrators can create specialized job titles tailored to their brokerage structure.

### 4.1 Creating a Custom Role
1. Navigate to **Agency Workspace** $\rightarrow$ **Roles & Access Control** (`/workspace/roles`).
2. Click **Create Custom Role** (`/workspace/roles/create`).
3. Enter the **Role Name** (e.g. *Senior DHA Commercial Specialist*) and description.
4. Check the desired initial module authorizations.
5. Save the role. The system sets `company_id = {current_tenant_id}` and `is_system = false`.

### 4.2 Permission Matrix Interface
To customize permissions with atomic precision:
1. Open the **Matrix** link for any custom role (`/workspace/roles/{id}/permissions`).
2. View the structured matrix table displaying modules on the vertical axis and actions (`view`, `create`, `edit`, `delete`, `approve`, `assign`, `transfer`, `export`, `manage`) on the horizontal axis.
3. Use the toggle buttons for single-click selection per module or global **Select All**.
4. Click **Save Permission Matrix**. Changes apply immediately to all assigned staff members.

### 4.3 Safe Deletion Safeguards
- **Protected System Roles:** Predefined system roles (`is_system = true`) cannot be deleted or modified by tenant users.
- **Dependency Check:** A custom role cannot be deleted if any active staff members are currently assigned to it (`$role->users()->exists()`). Users must be reassigned before deletion is permitted.

---

## 5. Backend Authorization Enforcement

Authorization is enforced at multiple layers:

### 5.1 Route Middleware
```php
// Protecting routes with specific permissions
Route::middleware(['auth', 'account.active', 'permission:roles.create'])->group(function () {
    Route::post('/workspace/roles', [RoleWebController::class, 'store']);
});
```

### 5.2 Laravel Policies
```php
// UserPolicy: Verifies tenant boundary and permissions
public function view(User $user, User $model): bool
{
    if ($user->id === $model->id) return true;
    if (!$user->hasPermission('users.view')) return false;

    // Reject cross-tenant access
    return $user->company_id !== null && $user->company_id === $model->company_id;
}
```

### 5.3 Programmatic Permission Verification
```php
if (!auth()->user()->hasPermission('deals.approve')) {
    abort(403, 'You are not authorized to approve transaction contracts.');
}
```

