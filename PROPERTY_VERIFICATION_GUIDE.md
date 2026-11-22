# Propert Cruise — Property & Agency Verification Guide

This document defines the verification standards, badge hierarchy, OTP workflows, and agency credentialing procedures for Propert Cruise.

---

## 1. Distinct Verification Badges Architecture

Propert Cruise strictly distinguishes between four independent levels of trust:

```
┌─────────────────────────────────────────────────────────────┐
│                   PROPERT CRUISE TRUST TIERS                │
├─────────────────────────┬───────────────────────────────────┤
│ 1. Verified Property    │ Title deed, Fard/Allotment check  │
│    Badge (Listing Level)│ Physical site visit & coordinates │
├─────────────────────────┼───────────────────────────────────┤
│ 2. Verified Agency      │ SECP / Registrar of Firms NTN    │
│    Badge (Company Level)│ Business docs, office presence    │
├─────────────────────────┼───────────────────────────────────┤
│ 3. Verified Phone       │ 6-digit OTP SMS verification      │
│    Badge (Contact Level)│ Real-time mobile ownership        │
├─────────────────────────┼───────────────────────────────────┤
│ 4. Verified Email       │ Signed cryptographic email link   │
│    Badge (User Level)   │ Direct account authentication     │
└─────────────────────────┴───────────────────────────────────┘
```

A property listing is permitted to display any combination of these badges based exclusively on verified records in the database.

---

## 2. Verified Property Badge

### Criteria for Approval
The "Verified Property" badge (`is_verified = true`) is granted by authorized platform administrators only when:
1. **Title Documents Checked:** Allotment transfer letter, Registry (Intiqal), or approved mutation papers inspected.
2. **On-Site Inspection:** Geolocation coordinates confirmed, physical condition aligned with uploaded photographs.
3. **Owner Authorization:** Valid authority letter from the property owner authorizing the agency to represent the listing.

### Admin Controls
- **Grant Badge:**
  ```http
  POST /api/v1/super-admin/moderation/{id}
  Content-Type: application/json

  {
      "action": "verify",
      "notes": "Title deeds inspected at DHA Sub-registrar office."
  }
  ```
- **Revoke Badge:**
  ```http
  POST /api/v1/super-admin/moderation/{id}
  Content-Type: application/json

  {
      "action": "unverify",
      "notes": "Ownership dispute reported."
  }
  ```

---

## 3. Real Estate Agency Verification

### Verification Statuses
An agency's `verification_status` progresses through:
- `not_submitted`: Default onboarding state.
- `pending_verification`: Documents uploaded, queued for Super Admin review.
- `verified`: Business registration confirmed; "Verified Agency" badge enabled on all listings.
- `rejected`: Incomplete or invalid documents; requires re-submission with explanation.
- `suspended`: Temporarily revoked due to consumer complaints or compliance audit.

### Agency Document Submission
Agencies submit their credentials from their workspace:
```http
POST /api/v1/tenant/agency/verification
Authorization: Bearer <TOKEN>
X-Tenant-ID: <COMPANY_ID>
Content-Type: application/json

{
    "registered_business_name": "Apex Properties DHA (Pvt) Ltd",
    "business_registration_number": "NTN-7864321-9",
    "website": "https://apexproperties.pk",
    "representative_name": "Tariq Malik",
    "verification_documents": [
        {"type": "secp_certificate", "url": "/storage/docs/secp.pdf"},
        {"type": "fbr_ntn", "url": "/storage/docs/ntn.pdf"}
    ]
}
```

### Super Admin Review & Approval
Super Admin inspects submitted records at `/admin/agencies/verification` and executes:
- **Approve:** `POST /api/v1/super-admin/agencies/{id}/verify`
- **Reject:** `POST /api/v1/super-admin/agencies/{id}/reject` (requires reason)
- **Suspend:** `POST /api/v1/super-admin/agencies/{id}/suspend` (requires reason)

---

## 4. Phone Verification (OTP Simulation & Gateway)

Propert Cruise integrates a carrier-grade phone verification layer (`PhoneVerificationService`):

### Workflow
1. **Request Verification Code:**
   ```http
   POST /api/v1/phone/send-otp
   Content-Type: application/json

   {
       "phone": "+923001234567"
   }
   ```
   - Rate limit: Maximum 5 attempts per 15 minutes.
   - Generates cryptographically secure 6-digit code.
   - Stores hashed code in `phone_verifications` table with 10-minute expiry.

2. **Verify Code:**
   ```http
   POST /api/v1/phone/verify-otp
   Content-Type: application/json

   {
       "phone": "+923001234567",
       "code": "849201",
       "property_id": 14
   }
   ```
   - Checks code validity and increments attempt counter (locks after 5 failures).
   - Upon success, marks `verified_at = now()`.
   - Automatically synchronizes `phone_verified_at` on the user and property record.

---

## 5. Email Verification

- Utilizes Laravel's standard signed verification URLs.
- Protected by `verified` middleware.
- Verifiable via web `/email/verify/{id}/{hash}` or resendable via `/email/verification-notification`.

