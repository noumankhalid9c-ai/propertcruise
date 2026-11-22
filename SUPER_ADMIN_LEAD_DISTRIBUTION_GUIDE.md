# PROPERT CRUISE — SUPER ADMIN CONTROL, AGENCY MANAGEMENT, WORKSPACE CLONING & LEAD DISTRIBUTION GUIDE

**Platform:** Propert Cruise Multi-Tenant Real Estate SaaS & Marketplace  
**Initial Market Focus:** Lahore, Pakistan  
**Architectural Tier:** Multi-Tenant SaaS with Dynamic Schema Scoping  
**Version:** Phase 4 Production-Grade Architecture  

---

## 1. ARCHITECTURAL OVERVIEW

The Super Admin Control Center provides the platform owner with authoritative, centralized management across all B2B tenant real estate agencies, user accounts, listings, and marketplace inquiries.

```
+-----------------------------------------------------------------------------------+
|                        SUPER ADMIN CONTROL CENTER (/admin)                        |
+-----------------------------------------------------------------------------------+
   |                                  |                                     |
   v                                  v                                     v
+-----------------------+   +-----------------------+             +------------------+
|  Agency Management    |   |  Global Lead Intake   |             |  Distribution &  |
|  - Create Agency      |   |  - Manual Super Admin |             |  Reports         |
|  - Workspace Cloning  |   |  - Marketplace Web    |             |  - Workload KPI  |
|  - Suspend / Activate |   |  - Duplicate Check    |             |  - Agency Matrix |
|  - Impersonate/Inspect|   |  - Unique PC-LD-XXXXX |             |  - CSV Exports   |
+-----------------------+   +-----------------------+             +------------------+
   |                                  |
   |                                  v Level 1: Platform -> Agency
   |                         +-----------------------------------------------+
   |                         |  Assigned Agency Workspace (Tenant Context)   |
   |                         +-----------------------------------------------+
   |                                  |
   |                                  v Level 2: Manager -> Agent
   |                         +-----------------------------------------------+
   v                         |  Agency Sales Consultant / Internal Agent     |
+-----------------------+    +-----------------------------------------------+
| Strict Data Isolation |
| - Independent Tenant  |
| - Scoped Queries      |
| - Zero Cross-Leakage  |
+-----------------------+
```

---

## 2. 12 PLATFORM-LEVEL KPI SUMMARY COUNTERS

The Super Admin Dashboard (`/admin`) delivers real-time platform metrics:

1. **Total Agencies:** Total registered real estate agencies.
2. **Active Agencies:** Agencies currently operational with open workspace access.
3. **Suspended Agencies:** Agencies restricted from accessing company portals due to non-payment or compliance.
4. **Total Agency Users:** Total staff members across all agency portals.
5. **Total Leads:** Total property inquiries recorded platform-wide.
6. **Unassigned Leads:** Inquiries residing in the platform unassigned pool awaiting distribution.
7. **Leads Assigned to Agencies:** Inquiries routed to licensed agencies (Level 1).
8. **Leads in Progress:** Leads actively being contacted, scheduled, or visiting properties.
9. **Converted Leads:** Inquiries successfully closed won into property transactions.
10. **Lost Leads:** Inquiries marked lost, unresponsive, or unqualified.
11. **Total Properties:** Total inventory listings submitted across all tenants.
12. **Total Transactions:** Closed deals and sale agreements finalized on the platform.

---

## 3. AGENCY MANAGEMENT & WORKSPACE CLONING

### 3.1 Unique Agency ID Standard
Every registered agency is automatically assigned a sequential, platform-standard Agency Code:
- Format: `PC-001`, `PC-002`, `PC-003`, etc.
- Paired with an independent Tenant ID and canonical subdomain (`[slug].propertcruise.test`).

### 3.2 Workspace Cloning Architecture (`AgencyWorkspaceCloningService`)
Super Admins can clone an existing agency's configuration into a brand-new workspace:
- **Clonable Structural Elements:**
  - 13 CRM Pipeline Stages & SLA thresholds.
  - Custom Roles and Permission templates.
  - Workspace configurations (default currency, area units in Marla/Kanal, lead response time).
- **Strict Data Isolation Guarantee:**
  - Zero private records are copied. Under NO circumstances are client records, leads, properties, transactions, deals, financial ledgers, payroll, or staff credentials inherited from the template agency.
  - The new agency receives a fresh database tenant context.

---

## 4. TWO-LEVEL LEAD ASSIGNMENT ENGINE

### 4.1 Level 1: Platform Super Admin $\rightarrow$ Agency
1. Leads enter via public marketplace or manual Super Admin intake (`/admin/leads/create`).
2. Automatic generation of `lead_code` (`PC-LD-XXXXX`).
3. Super Admin evaluates the lead (location preference, budget, urgency) and routes it to an agency.
4. Lead's `company_id` is assigned, bringing the lead within that tenant's scoped CRM pipeline.
5. Record created in `lead_assignment_histories` (`assignment_type: 'manual'` or `'bulk'`).

### 4.2 Level 2: Agency Owner/Manager $\rightarrow$ Agency Staff Agent
1. Agency Owner or Sales Manager views the incoming lead on their Kanban pipeline.
2. Manager delegates the lead to a specific sales consultant (`POST /api/v1/tenant/crm/leads/{id}/assign-agent` or workspace UI).
3. Record created in `lead_assignment_histories` (`assignment_type: 'level2'`).
4. Automated activity logged in `lead_activities`.

### 4.3 Lead Transfer and Reassignment
If a client requests properties in a location not covered by the assigned agency, Super Admin can transfer the lead (`POST /admin/leads/{id}/transfer`):
- `from_company_id` and `to_company_id` recorded in `lead_assignment_histories`.
- The new agency's pipeline stage is assigned.
- Complete transfer reason preserved in the audit log.

### 4.4 Unassign Workflow
Super Admin can unassign a lead back to the unassigned global pool (`POST /admin/leads/{id}/unassign`), clearing agency tenancy and making it available for redistribution.

---

## 5. REAL-TIME DUPLICATE DETECTION

During manual lead entry, the intake form performs asynchronous duplicate matching against existing leads across:
- Primary phone number (normalized numerical matching).
- WhatsApp number.
- Email address.

If matching records exist, an instant alert displays the existing `lead_code`, customer name, and currently assigned agency with a one-click link to view the existing lead.

---

## 6. SUPER ADMIN WORKSPACE INSPECTION MODE

Super Admins can inspect any agency's CRM workspace with full platform authority (`/admin/agencies/{id}/workspace-access`):
- Stores inspection state in session (`super_admin_inspecting_agency_id`).
- Renders an alert banner at the top of the workspace:
  > **SUPER ADMIN INSPECTION MODE:** Currently viewing workspace for **[Agency Name]** with platform privileges. **[Exit Workspace / Return to Super Admin]**
- One-click exit (`/workspace/exit-inspection`) clears session and redirects back to the Super Admin console.
- An immutable audit log entry is recorded at the start and end of every inspection session.

---

## 7. AUTOMATED VERIFICATION SUITE

The implementation is verified by 18 comprehensive feature tests in `tests/Feature/SuperAdminControlAndLeadDistributionTest.php`:

| Test # | Test Scenario | Status |
|:---:|:---|:---:|
| 1 | Super Admin can create agencies | **PASSED** |
| 2 | Super Admin can clone an agency configuration | **PASSED** |
| 3 | Cloned agencies receive unique tenant IDs and agency codes | **PASSED** |
| 4 | Cloned agencies do not inherit confidential records | **PASSED** |
| 5 | Super Admin can create agency owners | **PASSED** |
| 6 | Super Admin can assign roles | **PASSED** |
| 7 | Super Admin can create a lead manually | **PASSED** |
| 8 | Super Admin can assign a lead to a selected agency | **PASSED** |
| 9 | Only the assigned agency can access that lead | **PASSED** |
| 10 | An agency cannot access another agency's leads | **PASSED** |
| 11 | Agency managers can assign leads to their employees (Level 2) | **PASSED** |
| 12 | Super Admin can see global lead activity | **PASSED** |
| 13 | Super Admin can transfer leads between agencies | **PASSED** |
| 14 | Suspended agencies cannot access their workspace | **PASSED** |
| 15 | Lead assignment history is preserved | **PASSED** |
| 16 | Unauthorized users cannot access global administration routes | **PASSED** |
| 17 | Bulk lead assignment works correctly | **PASSED** |
| 18 | Tenant isolation is enforced in queries and exports | **PASSED** |

**Total Suite Execution:** 82 tests passed, 284 assertions, 0 failures.

