# Propert Cruise — Property Verification & Moderation Guide

This guide details the architecture, workflows, operational procedures, and API specifications for the **Property Verification & Moderation System** of Propert Cruise.

---

## 1. Property Approval Status Lifecycle

Every property listing on Propert Cruise moves through a strictly governed 7-stage lifecycle to prevent unauthorized publication and fraud:

| Status | Enum Value | Description | Publicly Searchable? |
|---|---|---|---|
| **Draft** | `draft` | Listing is being created or edited by owner/agency. Not submitted for review. | No |
| **Pending Approval** | `pending` / `pending_approval` | Listing submitted by homeowner or tenant agency; queued for platform review. | No |
| **Approved** | `approved` | Passed compliance, title, and image review. Ready for immediate or scheduled publication. | Yes (or gated by published status) |
| **Published** | `published` | Live on public marketplace with active countdown until `expires_at`. | Yes |
| **Rejected** | `rejected` | Denied by moderation team. Mandatory rejection reason & notes returned to submitter. | No |
| **Expired** | `expired` | Listing duration elapsed without renewal. Hidden from public discovery. | No |
| **Archived** | `archived` | Intentionally retired or marked unavailable (e.g. sold off-market). | No |

### Status Transitions

```
[ New Listing / Draft ]
          │
          ▼
   (Submit Action)
          │
          ▼
[ Pending Approval ] ──── (Rejected + Mandatory Reason) ────► [ Rejected ]
          │                                                          │
          │ (Approved)                                       (Edit & Resubmit)
          ▼                                                          │
    [ Approved ]                                                     ▼
          │                                                 [ Pending Approval ]
     (Publish)
          ▼
   [ Published ] ───────── (Expires at duration end) ────────► [ Expired ]
          │                                                          │
          │                                                   (Renew / Resubmit)
          ▼                                                          │
    [ Archived ] ◄───────────────────────────────────────────────────┘
```

---

## 2. Multi-Tenant Moderation Isolation Rules

1. **Agency Workspace Isolation:**
   - Real estate agencies (B2B Tenants) can create, draft, edit, and submit properties inside their workspace (`/workspace`).
   - A tenant company **cannot self-approve its properties** for the public marketplace. All public listings must be approved by authorized platform staff.
   - Tenant A **cannot view, edit, or moderate** Tenant B's properties or moderation reviews (enforced via `BelongsToTenant` scope).
2. **Platform Moderation Authority:**
   - Platform Super Admins and Platform Managers have cross-tenant global visibility (`withoutGlobalScopes()`) at `/admin/moderation`.
   - Moderation actions (`approve`, `publish`, `reject`, `request_changes`, `verify`, `dismiss_duplicate`, `archive`) require platform privileges or explicit `properties.approve` / `properties.reject` permissions.

---

## 3. Duplicate Property Detection Engine

The `DuplicatePropertyDetectorService` protects buyers against duplicate and fake listings:

- **Heuristic Indicators:**
  - **Location & Type:** Matches identical `location_id` and `property_type`.
  - **Purpose Match:** Matches `for_sale` or `for_rent` (+15 points).
  - **Size Proximity:** Normalized square feet within $\pm 5\%$ (+30 points) or $\pm 15\%$ (+15 points).
  - **Price Proximity:** Listing price within $\pm 5\%$ (+30 points) or $\pm 15\%$ (+15 points).
  - **Owner Contact Match:** Phone number match between creators (+25 points).
  - **Title Overlap:** Word similarity check via `similar_text` (+20 points for $\ge 80\%$).
- **Thresholds & Flags:**
  - If composite similarity score $\ge 60\%$: The property is flagged with `duplicate_of_property_id`, `duplicate_similarity_score`, and a review entry is logged (`flagged_duplicate`).
  - **Moderator Actions:**
    - **Confirm Duplicate:** Rejects the listing with reason `duplicate` and references the original listing.
    - **Dismiss False Positive:** Marks `is_duplicate_dismissed = true`, allowing legitimate similar properties (e.g. twin houses in the same block) to proceed.

---

## 4. Rejection and Resubmission Workflow

1. **Mandatory Reason:**
   - Rejections require both a standardized code and explanatory notes:
     - `misleading_price`
     - `low_quality_images`
     - `duplicate`
     - `incomplete_details`
     - `unverified_ownership`
     - `prohibited_content`
     - `policy_violation`
     - `other`
2. **Owner Notification & Correction:**
   - Submitter receives rejection details in their workspace inventory.
   - Submitter edits the property and calls `/api/v1/tenant/properties/{id}/resubmit`.
   - Property transitions back to `pending_approval`.
   - Previous moderation reviews remain permanently preserved in `property_moderation_reviews` for auditability.

---

## 5. Automated Expiry Management

- **Lifespan Tracking:** Every published listing has `published_at` and `expires_at` (default 60 days).
- **Artisan Daemon Command:**
  ```bash
  php artisan properties:check-expiry
  ```
- **Idempotent Execution:**
  - Identifies properties where `expires_at <= now()` and `moderation_status` is `approved` or `published`.
  - Sets `moderation_status = 'expired'`.
  - Sets `expiry_notified_at = now()` (ensuring notifications are only dispatched once).
  - Expired properties automatically disappear from the `publicMarketplace()` query scope.
- **Admin Extension:**
  - Moderators can extend expiry anytime via `action: 'extend_expiry'` with `additional_days`.

---

## 6. Community Reporting & Trust System

- Public users can submit listing reports directly from property detail pages or via API:
  ```http
  POST /api/v1/properties/{id}/report
  ```
- **Categories:** `fake_listing`, `sold_already`, `wrong_location`, `wrong_price`, `suspicious_fraud`, `duplicate`, `other`.
- **Anti-Censorship Safeguard:** User reports do **not** automatically unpublish or delete properties. They enter the Super Admin Review Queue at `/admin/moderation/reports`.
- **Resolution:** Moderator investigates and marks report as `reviewed`, `dismissed`, or `action_taken`.

---

## 7. Granular RBAC Permissions Reference

| Permission Slug | Description | Assigned To |
|---|---|---|
| `properties.view` | View property listings | All Roles |
| `properties.create` | Create listings & drafts | Company Owner, Admin, Agent, Platform |
| `properties.edit` | Update property specifications | Company Owner, Admin, Agent, Platform |
| `properties.delete` | Delete property records | Company Owner, Platform |
| `properties.submit` | Submit draft listings for moderation | Company Owner, Admin, Agent |
| `properties.approve` | Approve submitted properties | Super Admin, Platform Manager |
| `properties.reject` | Reject submitted properties | Super Admin, Platform Manager |
| `properties.publish` | Set listing live to marketplace | Super Admin, Platform Manager |
| `properties.archive` | Archive property listings | Company Owner, Platform |
| `properties.verify` | Grant/Revoke Verified Property Badge | Super Admin, Platform Manager |
| `properties.report.view` | View listing reports queue | Super Admin, Platform Manager, Support |
| `properties.report.manage` | Resolve or dismiss reports | Super Admin, Platform Manager |
| `properties.duplicate.review`| Review & dismiss duplicate flags | Super Admin, Platform Manager |
| `properties.expiry.manage` | Extend expiry date | Super Admin, Platform Manager |
| `agencies.verify` | Verify & grant Verified Agency Badge| Super Admin, Platform Manager |

---

## 8. Moderation API Reference

### Moderation Queue & Statistics
- `GET /api/v1/super-admin/moderation/stats`: Returns 8 summary metric cards.
- `GET /api/v1/super-admin/moderation`: Searchable, filterable moderation queue.
- `GET /api/v1/super-admin/moderation/{id}`: Detailed inspection payload.

### Moderation Actions
- `POST /api/v1/super-admin/moderation/{id}`
  - Payload parameters:
    - `action`: `approve`, `publish`, `reject`, `request_changes`, `archive`, `verify`, `unverify`, `mark_duplicate`, `dismiss_duplicate`, `extend_expiry`, `feature`, `unfeature`.
    - `rejection_reason`: Mandatory when action is `reject`.
    - `notes`: String feedback notes.
    - `duration_days`: Integer listing lifespan (default 60).
    - `additional_days`: Integer days to extend.
    - `original_property_id`: Required when marking duplicate.

