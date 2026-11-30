# Administrative Staff User Manual & Operations Guide

**Application:** Company Training Registration & Management System  
**Administrative Portal URL:** `http://127.0.0.1:8000/admin` (Staging: `http://127.0.0.1:8080/admin` | Production: `https://training.company.com/admin`)  
**Audience:** Training Coordinators, Registration Staff, Finance Officers, and System Administrators  
**Framework Version:** Filament 5 / Laravel 13  

---

## 1. Introduction & Back-Office Access

Welcome to the Company Training Administrative Portal. This guide is written for both new and experienced administrative personnel. It provides clear, step-by-step instructions for managing corporate courses, participant enrollments, on-site attendance, digital completion certificates, financial settlements, and operational reporting.

### 1.1 Logging In
1. Open your web browser (Google Chrome, Microsoft Edge, Mozilla Firefox, or Safari).
2. Enter the administrative portal web address:
   ```
   http://127.0.0.1:8000/admin
   ```
   *(For staging testing, use `http://127.0.0.1:8080/admin`)*
3. Enter your assigned company email address into the **Email address** field.
4. Enter your secure password into the **Password** field.
5. Click the yellow-accented **Sign in** button.

> **Security Note:** Accounts with inactive or unverified status cannot sign in. If you forget your password or experience an account lock, please contact the Super Administrator.

---

## 2. The Main Administrative Dashboard

After signing in, you will arrive at the main **Dashboard**. This screen offers an immediate high-level summary of company training operations.

![Admin Dashboard](file:///home/hizal/Applications/trainingWeb/.runtime/phase-12/screenshots/https_rehearsal_admin_dashboard.png)
*(Reference Screenshot: `.runtime/phase-12/screenshots/https_rehearsal_admin_dashboard.png`)*

### Key Dashboard Widgets:
- **Total Published Courses:** Number of active training courses currently visible to prospective participants on the public website.
- **Active Registrations:** Current count of confirmed and pending participant bookings across all upcoming sessions.
- **Pending Approvals Badge:** Highlights corporate bookings that require administrative review and confirmation.
- **Seat Utilization Gauge:** Displays total capacity filled versus available seats across upcoming sessions.
- **Payment & Financial Status:** (Visible to Finance Staff & Super Admins) Displays pending settlements, Stripe test settlements, sandbox gateway settlements, and reconciled revenue.

---

## 3. Managing the Training Catalogue

To create, update, or archive training courses, locate the **Training management** section in the left navigation sidebar and click **Trainings**.

![Training Management](file:///home/hizal/Applications/trainingWeb/.runtime/phase-12/screenshots/https_rehearsal_admin_trainings.png)
*(Reference Screenshot: `.runtime/phase-12/screenshots/https_rehearsal_admin_trainings.png`)*

### 3.1 Creating a New Training Programme
1. In the top-right corner of the Trainings page, click the **New Training** button.
2. In the **Course Overview** section:
   - **Title:** Enter the official training programme name (e.g., *Occupational First Aid & CPR Certification*).
   - **Slug:** Generated automatically from the title (or enter a custom URL identifier).
   - **Category:** Select the appropriate category (e.g., *Occupational Safety & Health*).
   - **Fee per Participant (MYR):** Enter the standard registration fee (e.g., `350.00`).
   - **HRD Corp Claimable:** Check this box if the training is eligible for HRD Corp grant claims.
3. In the **Syllabus & Details** section:
   - Provide a concise summary, detailed description, learning outcomes, target audience, and prerequisites.
4. In the **Publishing & Settings** section:
   - Set the status to **Published** (to make it visible immediately) or **Draft** (to work on it privately).
5. Click **Create** at the bottom of the page to save.

---

## 4. Scheduling Training Sessions & Assigning Venues

Each training course can have one or more scheduled sessions.

### 4.1 Adding a Scheduled Session
1. In **Training management** > **Trainings**, click **Edit** or **View** on the desired course.
2. Scroll down to the **Sessions** section at the bottom of the form.
3. Click **New Session**.
4. Enter the session logistics:
   - **Starts At:** Select the start date and time.
   - **Ends At:** Select the completion date and time.
   - **Venue:** Choose the physical venue or external ballroom from the dropdown list. *(To add a new venue, visit **Training management** > **Venues**).*
   - **Instructor / Trainer:** Select the accredited instructor. *(To add a new instructor, visit **Training management** > **Instructors**).*
   - **Seat Capacity:** Enter the maximum number of participants allowed (e.g., `25`).
   - **Registration Deadline:** Specify when registrations will automatically close.
5. Click **Create Session**.

---

## 5. Reviewing & Approving Participant Registrations

To inspect incoming enrollments, navigate to the **Registrations** group in the sidebar and click **Registrations**.

### 5.1 Registration Types:
1. **Self-Sponsored (Individual):** Trainees who register and settle fees online. The registration is automatically confirmed as soon as payment is settled through Stripe or the online gateway.
2. **Company-Sponsored (Corporate):** Companies registering employee cohorts via corporate billing or HRD Corp grant claim. These bookings enter as **Awaiting Approval**.

### 5.2 Approving Corporate Bookings
1. In the Registrations table, use the **Status** filter to select **Awaiting Approval**.
2. Click **View** on the registration record.
3. Verify the company name, SSM registration number, billing contact person, and list of employee participants.
4. Click the **Approve Registration** button in the top action bar.
5. The system immediately confirms the reserved seats and automatically dispatches an approval notification to the corporate contact email address.

---

## 6. Recording On-Site Daily Attendance

On the day of training, coordinators can record real-time participant attendance from a laptop or mobile tablet.

### 6.1 Recording Participant Check-In
1. Navigate to **Attendance** > **Attendance & check-in** in the left sidebar.
2. Select the training session currently being conducted from the dropdown selector.
3. The roster of confirmed participants will load with their names, contact details, and attendance status.
4. As each attendee arrives:
   - Click the green **Mark Present** button next to their name.
   - The status updates immediately to **Present**, and the exact check-in timestamp is logged.
5. If a participant is absent or has given notice, click **Mark Absent**.
6. When the training session ends, click **Lock Attendance** to finalize the attendance records for compliance reporting.

---

## 7. Reviewing Course Completions & Issuing Certificates

After attendance has been finalized, eligible participants can be issued official verifiable digital certificates.

### 7.1 Reviewing Eligibility & Generating Certificates
1. Navigate to **Certificates** > **Training completions** in the sidebar.
2. Select the completed training session.
3. The system automatically evaluates attendance percentages:
   - Attendees meeting the minimum attendance requirement (e.g., 80% or 100%) display a green **Eligible** badge.
4. Click **Approve Completion & Issue Certificate** for an individual participant, or use **Bulk Issue Certificates** to generate certificates for all eligible participants simultaneously.
5. For each approved participant, the system automatically:
   - Generates a unique serial number (e.g., `CERT-2026-000006`).
   - Assigns a cryptographic verification token.
   - Sends an automated email to the participant with a direct link to view and download their digital certificate.

---

## 8. Verifying Digital Certificates Publicly

Employers, HR managers, and regulatory auditors can verify the authenticity of any company-issued certificate without needing an administrative account.

### 8.1 How Verification Works
1. Scan the QR code printed on the certificate document, or open the URL:
   ```
   http://127.0.0.1:8000/verify-certificate/{token}
   ```
2. The public verification page displays:
   - Official Participant Full Name.
   - Masked Identification Number (for personal privacy).
   - Training Programme Name, Session Dates, and Venue.
   - Authorizing Signatory Name, Title, and Corporate Seal.
   - Instant Verification Badge confirming authenticity.

---

## 9. Payments, Billing & Financial Operations

Finance officers can monitor transactions, review payment gateway breakdowns, and retrieve tax receipts.

![Payments Management](file:///home/hizal/Applications/trainingWeb/.runtime/phase-12/screenshots/https_rehearsal_admin_payments.png)
*(Reference Screenshot: `.runtime/phase-12/screenshots/https_rehearsal_admin_payments.png`)*

### 9.1 Inspecting Transactions & Receipts
1. Navigate to **Payments & finance** > **Payments** in the sidebar.
2. Transactions are categorized by status: **Succeeded**, **Pending**, or **Failed**.
3. Click **View** on any succeeded transaction to view:
   - Amount paid in Malaysian Ringgit (`RM xxx.xx`).
   - Gateway Provider (Stripe / Billplz).
   - Payment Attempt Reference and Transaction ID.
   - Linked Registration Reference and Participant details.
4. Click **Download Receipt** to retrieve the official PDF tax receipt (`RCP-...`).

---

## 10. Operational Reports & Data Export

To generate attendance sheets, financial summaries, or attendee rosters, navigate to **Reports** > **Reports** in the sidebar.

### Available Export Options:
- **Registration Roster Export (CSV):** Detailed participant list for instructors and badge printing.
- **Attendance Compliance Summary (PDF):** Formal attendance sheet required for HRD Corp grant claim submissions.
- **Financial Revenue Report (CSV):** Transaction reconciliation report for company accountants.

---

## 11. Website Settings & Promotional Banners

System administrators can customize corporate branding, contact information, and promotional hero banners directly through the portal without editing code.

### 11.1 Updating Company Information
1. Navigate to **Website settings** > **Settings** in the sidebar.
2. In the **General Settings** tab:
   - Update **Company Name**, **Support Email Address**, and **Contact Phone**.
   - Update **Corporate Address** displayed in the public footer.
3. In the **Invoicing & Tax** tab:
   - Update **SST Registration Number** and tax rate percentages.
4. In the **Certificates** tab:
   - Configure default **Authorizing Signatory Name** and **Signatory Title**.
5. Click **Save Changes**.

### 11.2 Managing Homepage Banners
1. Navigate to **Website settings** > **Banners**.
2. Click **New Banner** to add a hero promotional slide for upcoming flagship courses.
3. Provide a headline, subheading, call-to-action button label, target link, and upload an attractive banner image.
4. Set the banner status to **Active** to display it on the homepage carousel.

---

## 12. Accessibility Controls & Mobile Usage

The administrative portal includes built-in accessibility features designed for comfort during extended administrative work:

- **Appearance Menu (Top-Right):** Click the sun/moon icon to toggle between **Light Mode** and **Dark Mode**.
- **Mobile Drawer Navigation:** On mobile phones or tablets, tap the three-line hamburger menu in the top header to expand the full navigation drawer.
- **Generous Tap Targets:** All buttons, status actions, and form inputs meet WCAG 2.2 AA touch target standards (minimum 44x44 pixels) for easy operation on touchscreen devices.


## Phase 13 operating notes — 2 November 2026

This manual describes features, not launch authorization. Use the [current acceptance pack](phase-13-company-approval-pack.md) and [demo guide](phase-13-supervisor-demo-readiness.md). Company acceptance is PENDING and public launch is NO-GO.

- Attendance navigation is **Attendance → Attendance & check-in**. Completion navigation is **Certificates → Training completions**. Website administration is **Website settings → Website settings** (`/admin/website-settings`).
- Registration Staff can inspect completion information but cannot synchronize/finalize/reopen completions or dispatch certificate-related feedback invitations. Authorized certificate managers must wait until a session ends before finalizing and give a reason when reopening.
- Private certificate PDFs require the owner, email-verified recipient, authorized certificate staff, or a scoped email link that expires after one day. The public verification page masks the name and links to **My certificates**. An old email link may require a new verified lookup.
- Complete every registration step, including privacy acknowledgement. Returning to an earlier step does not bypass final validation.
- Exported CSV values beginning with common formula characters are treated as text. Keep exports private and follow the company's retention policy.
- Staging uses separate private/public file roots. Use the staging site for fictional examples; never copy its private files into publicly served storage.
- Fresh Stripe checkout is intentionally unavailable while exposed test credentials are contained. Historical sandbox receipts and simulated tests do not prove a new payment. Keep live payments disabled.
- Obtain fictional demonstration credentials through the authorized presenter using the private handover file. Never paste passwords or keys into reports, chat, screenshots or shared notes.
- Local mail is logged rather than delivered externally. Do not promise receipt of a real email based on a local test.
- A local archive is not an offsite disaster recovery service. Follow the current recovery checklist and designated operating owners once approved.
