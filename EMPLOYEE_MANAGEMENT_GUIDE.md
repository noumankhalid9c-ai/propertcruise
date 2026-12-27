# Employee Management Guide — Property Cruise

## 1. Creating Employees
Navigate to **Workspace → Employees → Add New Employee** (`/workspace/users/create`).
- **Auto-generated Employee ID:** Assigned per agency (e.g., `EMP-0001`).
- **Tenant Isolation:** `company_id` is always locked to the active agency workspace; employees cannot choose or change their tenant.
- **Onboarding Options:**
  - **Set Temporary Password Now:** Immediately activates the account (or sets chosen status).
  - **Send Secure Invitation Link:** Generates a one-time `invitation_token` and emails `/workspace/invitation/{token}` so the employee sets their own password securely.

## 2. Roles & Permissions
Integrated with `RolePermissionSeeder` and `CheckPermission`:
- `employees.view`, `employees.create`, `employees.edit`, `employees.delete`, `employees.activate`, `employees.suspend`, `employees.manage`
- `employees.attendance.view`, `employees.attendance.manage`, `employees.attendance.correct`
- `employees.reports.view`, `employees.reports.export`, `employees.work_activity.view`, `employees.tasks.assign`

## 3. Security & Privacy
- Cross-tenant access is blocked at both query (`TenantScope`) and controller level.
- Salary (`base_salary`) is only writable/visible to authorized roles (`Company Owner`, `Company Admin`, `HR Manager`, or `payroll.manage` / `employees.manage`).
