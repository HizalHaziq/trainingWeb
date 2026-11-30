> **Phase 13 correction — 2 November 2026:** This is historical Phase 12 evidence, not current security or launch approval. Credential exposure, proxy trust, shared storage and recovery-script defects were found and remediated or blocked. Current Stripe credentials are contained; independent corrected PITR and company authorization remain pending. Use the [Phase 13 final assessment](phase-13-final-report.md). Public launch remains **NO-GO**.

# Supervisor Demonstration Script & Presentation Guide
## Company Training Registration & Management System
**Target Audience:** Company Directors, Department Heads, Training Operations Supervisors, and Non-Technical Stakeholders  
**Demonstration Host:** Principal Software QA Engineer & Project Technical Lead  
**Application Environment:** Local Staging Rehearsal (`http://127.0.0.1:8080` & `https://127.0.0.1:8443`)  
**Estimated Planning Duration:** 35–45 minutes total (Guidance only)  

---

## 1. Executive Introduction & Agenda (Approx. 5 Minutes)

### Presenter's Opening Script:
> "Good morning / afternoon, and welcome everyone. Today, I am proud to present the completed **Company Training Registration & Management System**.
>
> Over the past weeks, our engineering team has transformed our training operations from a fragmented, spreadsheet-heavy process into an integrated, secure, enterprise-grade digital platform.
>
> Today's demonstration will walk you through the real, working system in our isolated staging environment. We will experience the platform from two distinct perspectives:
> 1. **The Public Learner Experience:** How a corporate client or individual trainee discovers our courses, registers seamlessly, and settles payments online.
> 2. **The Administrative Operations Portal:** How our training coordinators, registration staff, and finance team manage courses, approve corporate cohorts, record on-site attendance, issue cryptographically verifiable certificates, and monitor revenue.
>
> Everything you will see today is fully functional, operating with synthetic corporate data, and executing test-mode transactions against Stripe's sandbox without incurring any financial charges."

### Demonstration Schedule (Planning Guidance):
1. **System Objectives & Business Value** (3 mins)
2. **Public Discovery, Registration & Stripe Payment** (12 mins)
3. **Administrative Back-Office & Corporate Approvals** (10 mins)
4. **On-Site Attendance & Verifiable Certificates** (8 mins)
5. **Financial Overview, Reporting & Security Governance** (5 mins)
6. **Stakeholder Q&A and Feedback Discussion** (7 mins)

---

## 2. Core System Objectives & Strategic Value (Approx. 3 Minutes)

### What the Platform Delivers for the Company:
- **Zero Double-Bookings:** Atomic database seat locking guarantees that when seats are booked, they are instantly reserved, eliminating oversold classrooms.
- **Automated Revenue Collection:** Direct integration with Stripe test mode enables 24/7 online payment processing with instant digital receipt generation.
- **Corporate & HRD Corp Readiness:** Dedicated booking workflows for corporate employers capturing SSM company registration numbers, billing contacts, and trainee rosters ready for HRD Corp grant claims.
- **Paperless On-Site Attendance:** Coordinators can record attendance from laptops or mobile tablets in seconds.
- **Tamper-Proof Digital Certificates:** Automated issuance of digital certificates featuring public QR code verification, allowing employers and auditors to verify authentic credentials instantly.
- **Strict Role-Based Access Control:** Strict separation of responsibilities between Super Admins, Training Admins, Registration Staff, and Finance Officers.

---

## 3. Public Learner & Client Workflow Demonstration (Approx. 12 Minutes)

*URL to open:* `http://127.0.0.1:8080`

### 3.1 Corporate Homepage & Brand Presentation (2 mins)
- **Action:** Open the browser to `http://127.0.0.1:8080`.
- **Showcase Points:**
  - Clean corporate typography and Hallmark-standard layout.
  - Value proposition: Clear headline, upcoming training highlights, and direct action buttons.
  - Accessibility tools: Demonstrate the appearance menu (Light Mode vs. Dark Mode) and font size scaling controls designed for older adult comfort (ages 50–70).

### 3.2 Training Catalogue & Course Detail (3 mins)
- **Action:** Click **Browse All Courses** in the navigation header.
- **Showcase Points:**
  - Search functionality: Type `"Safety"` to demonstrate real-time course filtering.
  - Category filters: Filter by *Occupational Safety & Health*.
  - Course card inspection: Highlight clear pricing in Malaysian Ringgit (`RM 450.00`), course duration, and available seat counter.
  - Course Detail: Click into *Fire Safety & Hazard Management (Staging)*. Show syllabus, learning objectives, venue details, and instructor credentials.

### 3.3 Individual Registration & Atomic Reservation (3 mins)
- **Action:** Click the yellow **Register Now** button.
- **Showcase Points:**
  - Multi-step registration modal:
    - Step 1: Confirm session date and seat selection.
    - Step 2: Enter trainee details (Full Name: `Fictional staging learner`, Email: `learner@example.test`, Phone: `+6012-3456789`, NRIC: `900101-14-5566`).
    - Step 3: Select sponsorship type (*Self-Sponsored* vs *Company-Sponsored*).
    - Step 4: Terms of service and privacy acknowledgment.
  - Point out that clicking submit reserves the seat for 15 minutes while payment is completed.

### 3.4 Genuine Stripe Sandbox Payment (3 mins)

**Current condition:** fresh hosted checkout is blocked by Phase 13 credential containment. Show the retained historical test receipt and explain the blocked step; do not claim a new transaction. Resume only after the owner completes replacement and genuine-event verification.
- **Action:** Click **Proceed to Payment**.
- **Showcase Points:**
  - The system redirects securely to Stripe's official hosted checkout page (`checkout.stripe.com`).
  - Explain to the supervisor: *"We are operating under Stripe test mode. Notice the test badge on Stripe's page. We will now enter Stripe's official sandbox test card (`4242 4242 4242 4242`). No real funds are moved."*
  - Fill in the card details and click **Pay RM 450.00**.
  - Stripe processes the test charge and redirects back to our return page.
  - Point out the instant confirmation message: *"Payment completed successfully. Your seat is confirmed."*

### 3.5 Self-Service Reservation Tracking (1 min)
- **Action:** Click **Track Status** (`/registration/status`).
- **Showcase Points:**
  - Explain how a participant who booked earlier can enter their booking reference or verified email to check their reservation status, download their receipt, and view course timing without calling the office.

---

## 4. Administrative Back-Office Demonstration (Approx. 10 Minutes)

*URL to open:* `http://127.0.0.1:8080/admin`  
*Sign in as Super Admin:* `staging.superadmin@example.test` / `[REDACTED — demo credential]`

### 4.1 Navigating the Administrative Portal (2 mins)
- **Showcase Points:**
  - Overview of operational metrics: Total published courses, active enrollments, and seat utilization.
  - Demonstration of mobile responsiveness: Collapse browser or demonstrate mobile drawer navigation.

### 4.2 Training Programme & Session Management (2 mins)
- **Action:** Click **Training management** > **Trainings**.
- **Showcase Points:**
  - Show how training coordinators create new programmes, adjust learning outcomes, upload brochure PDFs, and set HRD Corp claimable flags.
  - Open a course to show the linked scheduled sessions, accredited trainer assignments, and venue room allocations.

### 4.3 Reviewing & Approving Corporate Cohort Bookings (3 mins)
- **Action:** Click **Registrations** > **Registrations**.
- **Showcase Points:**
  - Filter registrations by status: **Confirmed** (paid trainees like Fictional staging learner) versus **Awaiting Approval** (corporate cohorts).
  - Open a corporate registration: Show company name, SSM registration number, billing contact, and roster of registered staff.
  - Explain the **Approve Registration** workflow: Staff verify company authorization and confirm seats with one click, triggering automated email notices.

### 4.4 Staff Personas & Access Restrictions (3 mins)
- **Action:** Sign out and demonstrate role separation:
  - Sign in as **Registration Staff** (`staging.regstaff@example.test`). Show that they can view attendees, but financial payments and course editing are restricted.
  - Sign in as **Finance Staff** (`staging.financestaff@example.test`). Show full access to payment logs, revenue reconciliation, and tax receipt generation.

---

## 5. Attendance & Verifiable Digital Certificates (Approx. 8 Minutes)

### 5.1 On-Site Attendance Check-In (3 mins)
- **Action:** Navigate to **Attendance** > **Attendance & check-in**.
- **Showcase Points:**
  - Select the active session *Fire Safety & Hazard Management (Staging)*.
  - Show the alphabetical participant list with large, touch-friendly **Mark Present** and **Mark Absent** buttons suitable for coordinators holding tablets at the classroom door.
  - Mark Fictional staging learner as **Present**. Point out that the timestamp is captured in the immutable audit trail.
  - Demonstrate **Lock Attendance**: Finalizes the attendance sheet for compliance and prevents accidental tampering.

### 5.2 Completion Approval & Certificate Generation (3 mins)
- **Action:** Navigate to **Certificates** > **Training completions**.
- **Showcase Points:**
  - The system automatically evaluates that Fictional staging learner has satisfied 100% attendance, displaying a green **Eligible** badge.
  - Click **Approve Completion & Issue Certificate**.
  - Show the newly generated serial number (e.g., `CERT-2026-000006`) and unique cryptographic verification token.

### 5.3 Public Certificate QR Code Verification (2 mins)
- **Action:** Open the public verification URL (`http://127.0.0.1:8080/verify-certificate/{token}`).
- **Showcase Points:**
  - Explain: *"An employer, hiring manager, or auditor can scan the QR code on the certificate or open this public link without having an account on our system."*
  - Show the authentic verification screen: Participant Name, masked ID number for privacy, course syllabus summary, issue date, and official digital corporate seal.

---

## 6. Financial Reports, Disaster Recovery & Security Governance (Approx. 5 Minutes)

### 6.1 Financial Settlements & Official Receipts (2 mins)
- **Action:** Navigate to **Payments & finance** > **Payments**.
- **Showcase Points:**
  - Show the payment record corresponding to Fictional staging learner's RM 450.00 registration.
  - Highlight the Stripe Transaction ID (`pi_3UWd...`) confirming synchronization with Stripe's backend.
  - Click **Download Receipt**: Show the generated official PDF receipt (`RCP-...`) formatted with corporate header and SST details.

### 6.2 Data Exports & Compliance Reports (1 min)
- **Action:** Navigate to **Reports** > **Reports**.
- **Showcase Points:**
  - Demonstrate one-click exports: Attendance Compliance Summaries for HRD Corp, Attendee Rosters for coordinators, and Financial CSV breakdowns for company accountants.

### 6.3 Disaster Recovery & Security Architecture (2 mins)
- **Presenter's Talking Points:**
  - *"Our system features verified Point-in-Time Recovery (PITR) using MySQL 8.4 binary logging. If a hardware failure or human error occurs, our recovery drill proved that data can be restored to the exact second in under 1 second without data loss."*
  - *"All administrative sessions and public checkouts are rehearsed under HTTPS TLS encryption, with secure cookies and zero known security vulnerabilities in Composer or NPM."*

---

## 7. Interactive Q&A and Stakeholder Feedback (Approx. 7 Minutes)

### Suggested Prompts to Engage Reviewing Supervisors:
1. *"How does this registration workflow align with your department's current corporate client onboarding?"*
2. *"Are there any additional participant fields or company identifiers your team requires on registration forms?"*
3. *"Does the attendance and completion approval flow meet your documentation requirements for external audit standards?"*
4. *"Do the financial receipt layouts and payment logs meet accounting requirements?"*

### Note-Taking Instructions:
- Record any requested adjustments, terminology preferences, or custom branding requests directly onto the **Company Acceptance Checklist** ([`docs/phase-12-company-acceptance-checklist.md`](file:///home/hizal/Applications/trainingWeb/docs/phase-12-company-acceptance-checklist.md)).

---

## 8. Closing Summary & Next Steps Toward Deployment

### Presenter's Closing Statement:
> "Thank you for your time and feedback. Today we have demonstrated that every core operational requirement—from public discovery and atomic seat reservation to Stripe sandbox payment, digital attendance, verifiable certificates, and financial reporting—is working reliably in staging.
>
> The next step is for company leadership to review the formal **Deployment Decision Document** ([`docs/phase-12-deployment-decision.md`](file:///home/hizal/Applications/trainingWeb/docs/phase-12-deployment-decision.md)) and complete the **Acceptance Sign-Off Form** ([`docs/phase-12-company-acceptance-checklist.md`](file:///home/hizal/Applications/trainingWeb/docs/phase-12-company-acceptance-checklist.md)).
>
> Once official management sign-off is completed and production credentials are provided, we will schedule the production cloud deployment."

