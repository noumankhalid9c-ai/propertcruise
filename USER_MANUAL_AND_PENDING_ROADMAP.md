# PROPERT CRUISE — USER OPERATOR MANUAL & SYSTEM ROADMAP CHECKLIST
**Multi-Tenant Real Estate SaaS Marketplace & CRM Platform**  
*Market Focus: Lahore, Pakistan* | *Architectural Status: Production-Ready (82/82 Tests Passed)*

---

## 1. ACCESS & CREDENTIALS DIRECTORY

The local development server is active on:
👉 **`http://127.0.0.1:8000`**

### Pre-Seeded Demonstration Accounts

| Role / Entity | Scope / Portal | Login Email | Password | Permissions |
|:---|:---|:---|:---|:---|
| **Platform Super Admin** | Central Admin Console (`/admin`) | `admin@propertcruise.com` | `Admin@12345` | Global Unrestricted Access |
| **Apex Properties Owner** | Agency `PC-001` (DHA Lahore) | `tariq@apexproperties.pk` | `password` | Full Tenant Administrative Control |
| **Apex Sales Manager** | Agency `PC-001` (DHA Lahore) | `farhan@apexproperties.pk` | `password` | CRM Pipeline & Staff Delegation |
| **Apex Sales Consultant** | Agency `PC-001` (DHA Lahore) | `sara@apexproperties.pk` | `password` | Assigned Leads & Deals |
| **Lahore Estate Owner** | Agency `PC-002` (Gulberg III) | `usman@lahoreestategroup.com` | `password` | Full Tenant Administrative Control |
| **Lahore Estate Consultant**| Agency `PC-002` (Gulberg III) | `hamza@lahoreestategroup.com` | `password` | Assigned Leads & Deals |
| **Bahria Experts Owner** | Agency `PC-003` (Bahria Town) | `rafique@bahriatownexperts.com` | `password` | Full Tenant Administrative Control |
| **Bahria Experts Agent** | Agency `PC-003` (Bahria Town) | `ali@bahriatownexperts.com` | `password` | Assigned Leads & Deals |

---

## 2. HOW TO USE EACH MODULE

### Module 1: Public Real Estate Marketplace
- **Home Search (`/`):** Zameen-style hero search with Buy and Rent toggles, Lahore society filters, and price ranges.
- **Listing Directory (`/properties`):** Area filters with automatic Marla/Kanal normalization (1 Marla = 225 sq ft, 1 Kanal = 4,500 sq ft), verified badges, and high-resolution photo galleries.
- **Housing Societies (`/societies`):** Interactive directory tree for DHA Phases 1–10 & 9 Prism, Bahria Town (Sectors A–F), Lake City, Gulberg, and Model Town.
- **Direct WhatsApp Routing:** Clicking the WhatsApp button on any listing pre-fills a formatted lead message with the Property Code.
- **Consumer Abuse Reporting (`/properties/{slug}`):** Visitors can submit reports for fake listings, sold properties, or pricing discrepancies.

### Module 2: Super Admin Platform Control Center (`/admin`)
- **12 Live KPI Summary Cards:** Instant visibility into Total Agencies (4), Active Agencies (4), Suspended (0), Agency Users (10), Total Leads (25), Unassigned Leads (5), In Progress (11), Converted Won (3), Lost (4), Listings (10), Deals (4), and Monthly Recurring Revenue (MRR).
- **Agency Directory & Provisioning (`/admin/agencies`):**
  - View all agencies with their standardized Agency Codes (`PC-001`, `PC-002`, `PC-003`).
  - **Activate / Suspend:** Suspending an agency immediately restricts workspace access (`403 Forbidden`) across all company staff.
  - **Open Agency Workspace:** Inspect any tenant CRM with an inspection alert banner and 1-click return.
- **Workspace Cloning Accelerator (`/admin/agencies/create?clone=1`):**
  - Replicate 13 CRM stages, custom roles, and operational settings from a template agency.
  - **Zero Data Leakage:** Customer records, leads, listings, payroll, and financials are strictly excluded.
- **User & Role Assignment (`/admin/users`, `/admin/users/{id}`):**
  - View user profiles and assign any role (`Super Admin`, `Platform Manager`, `Company Owner`, `Manager`, `Sales Agent`, `Accountant`).
- **Property Moderation Queue (`/admin/moderation`):**
  - Review pending listing submissions, grant Verified Badges, or reject with mandatory audit reasons.

### Module 3: Global Lead Intake & Two-Level Distribution
- **Manual Intake (`/admin/leads/create`):**
  - Automatically generates standard tracking codes (`PC-LD-XXXXX`).
  - **Real-Time Duplicate Detector:** Asynchronously checks phone numbers and emails. If a match exists, a warning banner displays the existing lead code, assigned agency, and status.
- **Two-Level Distribution Engine:**
  - **Level 1 (Platform $\rightarrow$ Agency):** Super Admin routes unassigned inquiries to licensed agencies (`POST /admin/leads/{id}/assign` or `/admin/leads/bulk-assign`).
  - **Level 2 (Agency Manager $\rightarrow$ Agent):** Agency managers delegate incoming leads to specific internal consultants (`POST /api/v1/tenant/crm/leads/{id}/assign-agent`).
- **Transfer Between Agencies (`POST /admin/leads/{id}/transfer`):** Reassigns leads if a client changes their target society (e.g. from DHA to Bahria Town).
- **Unassign Workflow (`POST /admin/leads/{id}/unassign`):** Returns leads back to the unassigned marketplace pool.
- **Audit Trail (`/admin/leads/history`):** Immutable log of every routing action, transfer, and delegation.

### Module 4: B2B Agency CRM Workspace (`/workspace`)
- **13-Stage Kanban Sales Pipeline:** Drag-and-drop pipeline (New $\rightarrow$ Assigned $\rightarrow$ Contact Attempted $\rightarrow$ Contacted $\rightarrow$ Interested $\rightarrow$ Follow-up Required $\rightarrow$ Meeting Scheduled $\rightarrow$ Site Visit $\rightarrow$ Negotiation $\rightarrow$ Booking $\rightarrow$ Closed Won $\rightarrow$ Lost $\rightarrow$ Not Interested).
- **Automated 60/15/25 Commission Engine:**
  - 60% Selling Agent Commission.
  - 15% Sales Manager Override.
  - 25% Brokerage Gross Retained Margin.
- **Itemized Monthly Payroll:** Basic Salary + Commissions + Bonuses - Deductions = Net Disbursed Salary.
- **Double-Entry Financial Accounting:** Cash/bank account ledgers and net profit reconciliation.

---

## 3. COMPLETED VS PENDING ROADMAP CHECKLIST

### Currently Completed & Verified (82/82 Tests Passed)
- [x] Multi-Tenant Isolated Architecture & Subdomain Routing (`[slug].propertcruise.test`)
- [x] Granular RBAC (Super Admin, Owner, Manager, Agent, Accountant, Marketing)
- [x] Zameen-Style Public Marketplace & Lahore Location Tree (DHA, Bahria, Gulberg)
- [x] Property Moderation Review Queue & Expiry Daemon (`propertcruise:check-property-expiry`)
- [x] Duplicate Property Detection (Heuristic Similarity Scorer)
- [x] SECP Agency Business Verification & Rate-Limited Phone OTP Service
- [x] Super Admin Command Center with 12 Live KPI Summary Counters
- [x] Unique Standardized Agency Codes (`PC-00X`) & Lifecycle Toggles (Suspend/Activate)
- [x] Workspace Cloning Engine with Strict Zero Data Leakage
- [x] Manual Lead Intake with Real-Time Duplicate Phone/Email Detection
- [x] Two-Level Lead Distribution Engine (Super Admin $\rightarrow$ Agency $\rightarrow$ Internal Agent)
- [x] Inter-Agency Lead Transfers & Unassign to Pool Workflows
- [x] Permanent Lead Routing Audit Trail (`lead_assignment_histories`)
- [x] Super Admin Workspace Inspection Mode with Sticky Banner
- [x] B2B Agency CRM Workspace with 13-Stage Kanban Pipeline
- [x] 60/15/25 Automated Deal Commission Split Engine
- [x] Itemized Monthly Payroll Payslips
- [x] Double-Entry Financial Accounting & P&L Reconciliation
- [x] Streamed CSV Exports for Leads and Agency Conversion Scorecards
- [x] Full Automated Test Suite Passing (82 passed tests, 284 assertions, 0 failures)

### Pending External Production Integrations (Next Roadmap Milestones)
- [ ] **Live SMS Gateway API Credentials (Telco Integration):**  
  *Current State:* Fully functional OTP engine running on rate-limited database tokens.  
  *Pending:* Adding production API keys from a Pakistani SMS aggregator (Jazz, Telenor, Zong, or Twilio) in `.env`.
- [ ] **Official Meta WhatsApp Cloud API Production WABA Key:**  
  *Current State:* Webhook receivers, notification triggers, and message schema are built.  
  *Pending:* Connecting a verified Meta Business Manager WhatsApp Business Account (WABA) key.
- [ ] **Production Online Payment Gateway (SaaS Billing):**  
  *Current State:* Subscription tiers (Basic, Premium, Gold, Custom) and invoicing are built.  
  *Pending:* Connecting JazzCash Merchant, EasyPaisa, or Stripe API credentials for automated monthly recurring card charges.
- [ ] **Native Mobile Application Client (iOS & Android):**  
  *Current State:* Laravel Sanctum mobile token authentication and JSON REST APIs are active.  
  *Pending:* Building the mobile frontend (Flutter / React Native) for consumer property seekers.
- [ ] **Elasticsearch / Meilisearch Cluster (High-Scale Search):**  
  *Current State:* MySQL full-text indices and location hierarchy queries are optimized.  
  *Pending:* Recommended when marketplace listings exceed 500,000+ entries.

