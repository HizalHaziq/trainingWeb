# Supervisor User Acceptance Testing (UAT) Checklist

**Project:** Company Training Registration & Management System  
**Application URL:** `http://127.0.0.1:8000`  
**Admin Back-Office URL:** `http://127.0.0.1:8000/admin`  
**Target Reviewer:** Company Operations Director, Training Supervisor, or Appointed Acceptance Lead  
**Payment Gateway Mode:** Stripe Sandbox / Test Mode strictly (No real financial charges will be incurred)  

---

## 1. Supervisor Instructions

Welcome to the User Acceptance Testing (UAT) review of the Company Training Registration & Management System. This document provides a structured walkthrough to assist you in verifying that the system satisfies all operational, aesthetic, accessibility, and business requirements.

### Test Environment Access
- **Public Portal:** Open your desktop or tablet browser to `http://127.0.0.1:8000`
- **Administrative Portal:** Navigate to `http://127.0.0.1:8000/admin`

### Pre-Configured Test Credentials

| Role | Username / Email | Password | Allowed Access Area |
| :--- | :--- | :--- | :--- |
| **Super Administrator** | `uat.superadmin@example.test` | `UatPass2026!@#` | Full administrative back-office, financial logs, and settings |
| **Training Administrator** | `uat.trainingadmin@example.test` | `UatPass2026!@#` | Course catalog, sessions, venues, attendance, completions |
| **Registration Staff** | `uat.regstaff@example.test` | `UatPass2026!@#` | Participant registrations, corporate approvals, on-site check-in |
| **Finance Staff** | `uat.financestaff@example.test` | `UatPass2026!@#` | Payments, receipts, invoices, refunds, transaction reports |
| **Participant** | `uat.participant@example.test` | `UatPass2026!@#` | Public portal only (Restricted from `/admin`) |

### Stripe Test Payment Details
When testing online registration checkout:
- **Card Number:** `4242 4242 4242 4242`
- **Expiration Date:** Any valid future month/year (e.g., `12/28`)
- **CVC / CVV:** `123`
- **Postal Code:** Any valid postal code (e.g., `50000`)

---

## 2. Interactive Verification Checklist

### Section A: Public Discovery & First Impressions

| Test ID | Action to Perform | Expected Verification Point | Status | Actual Result / Notes |
| :--- | :--- | :--- | :---: | :--- |
| `CHK-PUB-01` | Visit `http://127.0.0.1:8000` on desktop or laptop. | The homepage loads swiftly with professional corporate typography, clear headline, and obvious purpose. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-PUB-02` | Click "Browse All Courses" or the "Trainings" navigation link. | The course catalogue loads cleanly, displaying upcoming courses with clear titles and categories. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-PUB-03` | Type `"Safety"` into the search bar and press Enter or wait for filter. | The course list updates dynamically to show matching safety courses. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-PUB-04` | Filter by category using the dropdown selector. | The catalog filters accurately without page error or layout jump. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-PUB-05` | Click on a course card (e.g., "Fire Safety Awareness"). | The course detail page opens with overview, learning objectives, instructor, schedule, and venue. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-PUB-06` | Inspect the course fee and seat availability badge. | The fee is clearly stated in Malaysian Ringgit (`RM xxx.xx`) and available seats are visible. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-PUB-07` | Locate the contact information in the footer. | Phone number, official email, and corporate address are easily found. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |

---

### Section B: Older-Adult Usability & Accessibility (Ages 50–70)

| Test ID | Action to Perform | Expected Verification Point | Status | Actual Result / Notes |
| :--- | :--- | :--- | :---: | :--- |
| `CHK-A11Y-01`| Click the "Aa" appearance icon in the header and select "Large". | Body text, labels, and buttons increase in size comfortably without breaking the layout. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-A11Y-02`| In the same menu, select "Extra Large". | Typography scales up further; headlines and cards maintain proportional spacing with zero overlapping text. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-A11Y-03`| Toggle between Light Mode and Dark Mode. | Both themes offer clear contrast. Light mode has dark slate text on white; dark mode reduces glare comfortably. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-A11Y-04`| Press `Ctrl +` (or `Cmd +`) to zoom your browser to 200%. | The page reflows into a readable single-column view without horizontal scrollbars appearing. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-A11Y-05`| Inspect buttons and interactive click targets. | Buttons are tall (>= 44px) and easy to click with a mouse, trackpad, or finger on touchscreens. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-A11Y-06`| Resize browser window to mobile width (or inspect on phone). | Layout stacks cleanly; no content is cut off or horizontally overflowing. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |

---

### Section C: Individual Registration & Online Stripe Test Payment

| Test ID | Action to Perform | Expected Verification Point | Status | Actual Result / Notes |
| :--- | :--- | :--- | :---: | :--- |
| `CHK-REG-01` | On a course detail page, click "Register Now". | The multi-step registration wizard opens with step indicators and clear form fields. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-REG-02` | Fill in personal information (Name, IC/Passport, Email, Phone) and select "Self-Sponsored". | Fields validate input cleanly. Step indicators clearly show progress. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-REG-03` | Review summary, agree to terms, and click "Submit Registration". | Registration reference (`REG-...`) is generated; seat is held; confirmation screen displays order summary. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-REG-04` | Click "Pay Online Now" button. | Browser redirects securely to official Stripe Checkout page in test mode (`checkout.stripe.com`). | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-REG-05` | Enter test card `4242 4242 4242 4242` and complete payment. | Stripe completes transaction and returns back to the website payment confirmation page. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-REG-06` | Inspect payment confirmation page and click "Download Official Receipt". | Status displays "Confirmed"; PDF receipt downloads with receipt number, items, and tax breakdown. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-REG-07` | Navigate to `/registration/status` and check your booking. | Confidential email verification form allows trainee to verify registration status without privacy leaks. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |

---

### Section D: Corporate / Company-Sponsored Cohort Registration

| Test ID | Action to Perform | Expected Verification Point | Status | Actual Result / Notes |
| :--- | :--- | :--- | :---: | :--- |
| `CHK-CORP-01`| Start a new registration and choose "Company-Sponsored". | Form reveals corporate fields: Company Name, SSM Number, PIC Name, Billing Email, and Phone. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-CORP-02`| Enter multiple employees/participants under the group booking. | Table or participant repeater allows adding attendees cleanly with individual IC and names. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-CORP-03`| Submit corporate registration. | Confirmation screen displays status "Awaiting Approval" (suitable for HRD Corp grant claim or invoice). | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-CORP-04`| Log in to `/admin` as Training Administrator or Registration Staff. | The corporate registration appears in the back-office with company name and participant headcount. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-CORP-05`| Open registration and click "Approve Registration". | Status transitions to "Confirmed", seats are officially deducted, and confirmation email/notification logs trigger. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |

---

### Section E: Operational Administration (Attendance, Completions & Certificates)

| Test ID | Action to Perform | Expected Verification Point | Status | Actual Result / Notes |
| :--- | :--- | :--- | :---: | :--- |
| `CHK-OPS-01` | Log in as `uat.trainingadmin@example.test` and navigate to "Attendance". | Session attendance module displays session dates and participant roster. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-OPS-02` | Mark an attendee as "Present". | Attendance status updates immediately with timestamp and visual confirmation badge. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-OPS-03` | Navigate to "Completions" resource. | Attendees with 100% attendance satisfy criteria and appear eligible for course completion. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-OPS-04` | Approve completion and issue digital certificate. | Certificate number (`CERT-2026-xxxxxx`) and unique verification QR/token are generated. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-OPS-05` | In a new tab, open the certificate verification URL (`/verify-certificate/{token}`). | Public verification page displays certified trainee name, course title, completion date, and validity seal. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-OPS-06` | Visit `/training-feedback/{token}` as a participant. | Trainee can submit rating stars and feedback comments for the course and instructor. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-OPS-07` | Navigate to "Reports" in the admin dashboard. | Summary reports for registrations, attendance rates, and revenue export cleanly to CSV/PDF. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |

---

### Section F: Staff Separation of Duties (RBAC Security)

| Test ID | Action to Perform | Expected Verification Point | Status | Actual Result / Notes |
| :--- | :--- | :--- | :---: | :--- |
| `CHK-SEC-01` | Log in as `uat.financestaff@example.test` and visit `/admin/payments`. | Finance staff can view payment transactions, receipts, and refund actions. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-SEC-02` | As Finance Staff, attempt to edit course syllabus or create courses. | Courses resource is hidden or editing is restricted. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-SEC-03` | Log in as `uat.trainingadmin@example.test` and attempt to visit `/admin/payments`. | Access is blocked with an HTTP 403 Forbidden message or redirection. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-SEC-04` | Log in as `uat.participant@example.test` and visit `/admin`. | Regular participant is blocked entirely from the administration interface. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |

---

### Section G: Error Handling & Security Resilience

| Test ID | Action to Perform | Expected Verification Point | Status | Actual Result / Notes |
| :--- | :--- | :--- | :---: | :--- |
| `CHK-ERR-01` | Submit a form with missing mandatory fields. | Clear, friendly inline error messages appear next to each invalid field. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-ERR-02` | Visit a non-existent certificate URL (e.g. `/verify-certificate/invalid-token-12345`). | A courteous "Certificate Not Found" notice is displayed. No raw PHP error messages or debug stack traces. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |
| `CHK-ERR-03` | Visit an expired or invalid status link. | Displays "The verification link is invalid or expired" politely. | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | |

---

## 3. Supervisor Acceptance Sign-Off

*(To be completed manually by the designated human supervisor upon conclusion of physical review)*

```
================================================================================
                     HUMAN SUPERVISOR SIGN-OFF RECORD
================================================================================

Reviewer Full Name      : ____________________________________________________

Position / Job Title    : ____________________________________________________

Company / Department    : ____________________________________________________

Date of Evaluation      : ____________________________________________________

System Under Review     : Company Training Registration & Management System v1.0
                          (PHP Laravel 13 / MySQL 8.4 / Filament 5)


Evaluation Decision (Please check one):

  [  ] ACCEPTED — The application meets operational standards and is approved 
       for staging / pre-production deployment.

  [  ] ACCEPTED WITH MINOR RESERVATIONS — Approved, with minor adjustments noted 
       in the remarks section below.

  [  ] REJECTED / CHANGES REQUESTED — Specific functional or visual defects must 
       be addressed before re-testing.


Supervisor Comments & Observations:
________________________________________________________________________________
________________________________________________________________________________
________________________________________________________________________________
________________________________________________________________________________
________________________________________________________________________________


Supervisor Signature: ____________________________    Date: ____________________

================================================================================
```

