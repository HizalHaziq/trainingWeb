> **Phase 13 correction — 2 November 2026:** This is historical Phase 12 evidence, not current security or launch approval. Credential exposure, proxy trust, shared storage and recovery-script defects were found and remediated or blocked. Current Stripe credentials are contained; independent corrected PITR and company authorization remain pending. Use the [Phase 13 final assessment](phase-13-final-report.md). Public launch remains **NO-GO**.

# Company Acceptance Checklist & Supervisor Sign-Off
## Company Training Registration & Management System
**Application Version:** Release Candidate v1.0 (Laravel 13 / MySQL 8.4 / Filament 5)  
**Target Reviewer:** Company Director, Training Operations Manager, or Appointed Acceptance Lead  
**Evaluation Environments:** Staging (`http://127.0.0.1:8080`) & HTTPS Rehearsal (`https://127.0.0.1:8443`)  

---

### Instructions for the Reviewing Supervisor
This formal checklist is to be completed during or immediately following your demonstration walkthrough. Please indicate whether each functional area satisfies company operational requirements.

> **Important:** Do not leave blank rows. If a specific capability cannot be reviewed in this session, mark **NOT TESTED** and provide a brief note. Official sign-off requires completion of Section 4 by an authorized company representative.

---

## 1. Public Visitor & Trainee Experience

| Item ID | Feature Under Evaluation | Expected Operational Result | Observed Result | Status | Supervisor Comments | Changes Requested |
| :---: | :--- | :--- | :--- | :---: | :--- | :--- |
| **PUB-01** | **Corporate Homepage** | Professional layout, clear value proposition, contact details in footer, zero broken images. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **PUB-02** | **Course Catalogue & Search** | Fast keyword search, category dropdown filtering, correct course counts displayed. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **PUB-03** | **Course Details & Syllabus** | Clear learning objectives, fee stated in Malaysian Ringgit (`RM xxx.xx`), trainer credentials, venue. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **PUB-04** | **Individual Registration** | Multi-step booking wizard, trainee detail validation, atomic seat reservation. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **PUB-05** | **Corporate Group Booking** | Capture company name, SSM registration number, billing contact person, and multi-staff roster. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **PUB-06** | **Online Stripe Checkout** | Smooth transition to secure Stripe-hosted payment page, test-card processing, instant confirmation. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **PUB-07** | **Self-Service Status Tracking** | Attendees verify email or use an authorized session before viewing private status/receipts; a reference alone grants no access. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **PUB-08** | **Accessibility & Themes** | Working Light/Dark theme toggle, font size adjustment (Large/Extra Large) for older adult comfort. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |

---

## 2. Administrative Operations & Course Management

| Item ID | Feature Under Evaluation | Expected Operational Result | Observed Result | Status | Supervisor Comments | Changes Requested |
| :---: | :--- | :--- | :--- | :---: | :--- | :--- |
| **ADM-01** | **Admin Portal Login** | Secure authentication, prevents unverified accounts, redirects unauthorized visitors to login. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **ADM-02** | **Executive Dashboard** | Real-time counts of courses, active trainees, pending approvals, and seat utilization gauges. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **ADM-03** | **Course Management (CRUD)** | Staff can add, update, and publish training courses, adjust pricing, and upload brochure PDFs. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **ADM-04** | **Session & Venue Scheduling** | Assign dates, trainers, venues, and seat capacities to upcoming course sessions. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **ADM-05** | **Corporate Approval Workflow** | Registration staff can review pending corporate cohort bookings and approve according to the authorized workflow and review resulting status. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **ADM-06** | **Daily Attendance Check-In** | Large touch buttons to mark participants Present/Absent on tablets; attendance locking feature. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **ADM-07** | **Completion & Certificate Issuance** | Automated attendance evaluation, serial number generation, and automated certificate delivery. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **ADM-08** | **Public Certificate Verification** | QR code and web link verification displaying authentic credentials without needing admin login. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **ADM-09** | **Financial Logs & Tax Receipts** | Complete record of payments, Stripe transaction IDs, and downloadable official PDF tax receipts. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **ADM-10** | **Operational Reports & Exports** | One-click export of participant rosters (CSV), attendance print sheets, and revenue (CSV). | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **ADM-11** | **Role Separation (RBAC)** | Strict access limits: Registration Staff cannot edit finances; Finance Staff cannot edit courses. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **ADM-12** | **Website Settings & Banners** | Ability to customize company contact info, SST registration number, and homepage promotional slides. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |

---

## 3. Reliability, Security & System Health

| Item ID | Feature Under Evaluation | Expected Operational Result | Observed Result | Status | Supervisor Comments | Changes Requested |
| :---: | :--- | :--- | :--- | :---: | :--- | :--- |
| **REL-01** | **Disaster Recovery (PITR)** | Complete an independent restore from verified backups using the approved toolchain; agree and measure operational RPO/RTO. Corrected replay is currently blocked. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **REL-02** | **HTTPS & Cookie Security** | Rehearsed under local TLS; secure and HttpOnly session cookies verified. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **REL-03** | **Dependency Security Review** | Review current Composer/npm audits separately from exposed credential and application findings; clean dependency audits are not overall security approval. | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |
| **REL-04** | **Automated Test Coverage** | Review the actual current regression report (Phase 13: 392 tests / 1,966 assertions). | | `[ ] PASS`<br>`[ ] FAIL`<br>`[ ] NOT TESTED` | | |

---

## 4. Formal Supervisor Acceptance & Approval Decision

*(To be filled and signed by the authorized Company Representative)*

### Reviewer Information:
- **Full Name:** ____________________________________________________________________
- **Designation / Job Title:** ______________________________________________________
- **Department / Business Unit:** __________________________________________________
- **Company Name:** _________________________________________________________________
- **Official Email Address:** ______________________________________________________
- **Evaluation Date:** _____________________________________________________________

### Final Acceptance Decision:
Please select one of the following decisions:

- `[ ]` **APPROVED FOR PRODUCTION DEPLOYMENT**  
  *All core operational requirements have been verified. The system is accepted as presented. The company authorizes technical deployment to production cloud infrastructure upon provision of production credentials.*

- `[ ]` **APPROVED WITH MINOR ADJUSTMENTS**  
  *The core system is accepted. The minor adjustments listed in Section 5 must be completed prior to public launch. Re-testing of core workflows is not required.*

- `[ ]` **CHANGES REQUESTED (RE-EVALUATION REQUIRED)**  
  *Substantial functional or operational changes are required. The engineering team must resolve the issues listed in Section 5 and schedule a follow-up demonstration.*

- `[ ]` **REJECTED**  
  *The system does not meet core company requirements.*

---

### Section 5: Specific Changes or Follow-Up Action Items
*(If changes are requested, detail them here)*

1. _________________________________________________________________________________
2. _________________________________________________________________________________
3. _________________________________________________________________________________

---

### Formal Authorization Sign-Off:

**Supervisor Signature:** _____________________________________ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; **Date:** _______________  

*(Seal / Stamp if applicable)*

