# Stage 2D Company Content, Legal & Scope Checklist (`Approval G1 — AUD-015 / INV-001 / INV-002`)

**Date:** 2026-11-13  
**Review Status:** **AWAITING COMPANY APPROVAL (`Approval G1`)**  
**Workspace Action Taken:** Strictly read-only audit; zero fictional strings modified; zero company claims fabricated.

---

## 1. Mandatory Content & Legal Verification Checklist (Section 20–21)

Every item below currently holds demonstration defaults (`SITE_DEMO_MODE=true` in `.env`, `site_settings` `6` keys, [SiteSetting.php](file:///home/hizal/trainingWeb/app/Models/SiteSetting.php), [information.blade.php](file:///home/hizal/trainingWeb/resources/views/public/information.blade.php), [config/payment.php](file:///home/hizal/trainingWeb/config/payment.php)) and requires verified company data plus **Malaysian PDPA (Personal Data Protection Act 2010) & commercial legal review** before public launch:

| Required Information | Proposed Source of Truth | Responsible Approver | Current Observed Placeholder | Required Verified Replacement | Legal / Privacy Review | Testing Impact | Status |
|---|---|---|---|---|---|---|---|
| **Company Identity & Legal Name** | Official SSM Corporate Profile | Management / Company Secretary | `"Company Training (Fictional)"`; Receipt default `"Company Training Sdn. Bhd."` / `"Certified Training & Safety Academy Sdn. Bhd."` in `.env.production.example` | Exact registered entity name across `site_settings`, `APP_NAME`, `RECEIPT_COMPANY_NAME` | Legal / Corporate Affairs check | Receipt PDF, cert branding, header/footer E2E | **AWAITING COMPANY APPROVAL** |
| **Official Logo & Brand Assets** | Brand Guidelines Pack | Marketing / Management | Default SVG icon & demo banner assets (`banners = 2`) | Approved vector/PNG company logo, favicon, and licensed imagery | IP / copyright clearance | Visual UI contrast (Light & Dark), PDF watermark/logo | **AWAITING COMPANY APPROVAL** |
| **Company Registration & Tax IDs (SSM / SST / e-Invoice)** | SSM / RMCD / LHDN records | Finance Director | `"202601000000 (1234567-X)"`, `TAX_SST_REGISTERED=false`, `TAX_SST_RATE=0.0`, `TAX_EINVOICE_READY=false` | Verified SSM Reg No., SST status/rate/number, e-Invoice requirement confirmation | Statutory tax & LHDN compliance | Receipt tax lines, fee calculation & CSV reconciliation | **AWAITING COMPANY APPROVAL** |
| **Contact Info & Office Address** | Official Corporate Directory | Operations Lead | `"training@example.test"`, `"+60 3-5555 0199"`, `"Example office, Shah Alam, Selangor (fictional)"`, social URLs `example` | Verified support email, telephone, registered street address, `company.contact_info`, social links | Customer notice accuracy | Footer, homepage `#contact`, registration assistance, receipts | **AWAITING COMPANY APPROVAL** |
| **Email Sender Identity (`From`)** | IT / Mail Admin + Corporate Brand | IT Security / Ops | `hello@example.com` / `notifications@training.company.com` | Verified domain sender (`DKIM`/`SPF`/`DMARC` aligned) matching company domain | Anti-spoofing & corporate identity | Approval B sandbox / deliverability test | **AWAITING COMPANY APPROVAL** |
| **Payment Business Identity** | Merchant Stripe / Billplz Onboarding | Finance Director | Legacy `.env.production.example` `"finance@training.company.com"`, Stripe TEST keys absent | Approved merchant descriptor, finance email, currency (`MYR`), gateway (`stripe` vs `billplz` removal) | Merchant KYC / Terms | Approval A checkout descriptor & receipt audit | **AWAITING COMPANY APPROVAL** |
| **Course Catalogue, Dates, Fees, Trainers & Venues** | Approved Training Operations Schedule | Head of Training | `9` courses (`7` published, `2` draft incl. `"Phase 3 browser example (fictional)"`), `17` sessions (`2026-11-16..12-17`), `3` instructors, `4` venues | Approved real programme syllabus, fees (`fee_cents`), real venues, qualified trainers, `SITE_DEMO_MODE=false` | Training accreditation accuracy | Catalogue discovery, capacity, registration & certs | **AWAITING COMPANY APPROVAL** |
| **Privacy Policy ([information.blade.php](file:///home/hizal/trainingWeb/resources/views/public/information.blade.php))** | Legal Counsel PDPA Template | Data Protection Officer / Legal | Explicit demonstration disclaimer forbidding real customer info | Formal **Malaysian PDPA 2010 Privacy Notice** covering NRIC (`id_number`), email/phone, attendance, certificate QR masking, data retention & deletion rights | **Mandatory PDPA legal review** | Registration consent checkbox & info page E2E | **AWAITING COMPANY APPROVAL** |
| **Terms & Conditions & Refund/Cancellation Policy** | Legal Counsel Commercial Terms | Legal / Finance | Demo wording noting no real commitment & future terms | Approved seat hold duration (`15` min), company payment terms, cancellation deadlines, refund eligibility & rescheduling policy | **Mandatory commercial legal review** | Registration Step 3 review checkboxes & refund SLA | **AWAITING COMPANY APPROVAL** |

---

## 2. Open Business & Scope Decisions Outside Active Code (`INV-001` & `INV-002`)

| Item | Current Reality Verified | Decision Required Before UAT / Launch | Status |
|---|---|---|---|
| **INV-001 — Duplicate Person Registration Rule** | Same participant email can submit two separate confirmed bookings for the same `training_session_id` using different idempotency requests. | Decide whether one attendee may hold multiple bookings in one session or must be blocked cleanly. | **READY FOR OWNER DECISION** |
| **INV-002 — Corporate Uploads / HRD Corp Claims / Pro-Forma Invoices** | **Do NOT exist** in routes, schema, or Filament resources (`PRODUCT.md` corrected cleanly in Stage 2B). Note existing PDFs are payment receipts (`RCP-*`), **not** formal SST invoices or HRD Corp claim submissions. | Explicitly confirm these `3` modules are deferred out of initial launch scope (or commission Stage 3 specification & build separately). | **AWAITING COMPANY APPROVAL** |
| **Certificate Signatory Defaults (`CertificateEligibilityService.php:339-340`)** | Defaults per-course signatory fallback to `"Director of Training & Certification"` & `config('app.name')` if left blank on training. | Confirm named authorised signatory per programme / company policy. | **AWAITING COMPANY APPROVAL** |
