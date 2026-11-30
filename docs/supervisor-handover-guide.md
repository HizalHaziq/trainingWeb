# Supervisor Handover & Operational System Guide

**Project:** Company Training Registration & Management System  
**Audience:** Training Supervisors, Operations Directors, and Executive Management  
**Application Platform:** PHP Laravel 13 / Filament 5 / MySQL 8.4 LTS  
**Document Classification:** Operational Handover & Executive Guide  

---

## 1. Executive System Overview

The Company Training Registration & Management System is an enterprise-grade digital platform designed to automate and streamline the entire lifecycle of corporate and public training programmes. 

```mermaid
flowchart LR
    A["Course Publishing"] --> B["Participant Registration"]
    B --> C["Online Payment / Approval"]
    C --> D["Attendance Check-In"]
    D --> E["Completion Review"]
    E --> F["Digital Certificate Issuance"]
```

### Core Business Capabilities
1. **Public Course Catalogue & Enrollment:** Professional, accessible catalog with instant search, category filtering, transparent pricing in Malaysian Ringgit (`RM`), and mobile-friendly registration.
2. **Older-Adult Accessibility (Ages 50–70):** Built-in font scaling (Normal, Large, Extra Large), WCAG AA color contrast, large clickable buttons (>= 44x44px), and comfortable eye-fatigue Dark Mode.
3. **Flexible Registration Models:** Supports both self-sponsored individual registrations and company-sponsored corporate group bookings (with HRD Corp grant claim support).
4. **Secure Payment Processing:** Seamless integration with Stripe Checkout (and secondary Billplz support) with automated webhook settlement, instantaneous receipt generation, and zero manual tallying.
5. **Operational Back-Office:** Intuitive administrative panel powered by Filament 5 for scheduling courses, recording attendance, verifying completions, and exporting financial reports.
6. **Digital Certificates with QR Verification:** Tamper-evident digital certificates with unique verification URLs, preventing fraud and providing instant verification for employers.

---

## 2. Staff Roles & Separation of Duties

The system protects sensitive personal data and financial transactions by strictly dividing responsibilities across 5 roles:

| System Role | Intended Staff Member | Key Operational Functions | Access Restrictions |
| :--- | :--- | :--- | :--- |
| **Super Administrator** | System Owner / IT Director | Full system oversight, staff account creation, system settings, and audit logs. | Unrestricted. |
| **Training Administrator** | Training Coordinator / Ops Manager | Create courses, schedule sessions, assign instructors/venues, record attendance, approve completions. | Restricted from financial payment records. |
| **Registration Staff** | Administrative Desk Officer | Review incoming registrations, approve corporate group applications, mark participant attendance. | Restricted from editing course curriculum or financial logs. |
| **Finance Staff** | Accounts & Finance Officer | Review payment records, download receipts, reconcile gateway settlements, authorize refunds. | Restricted from modifying training sessions or syllabus. |
| **Participant** | External Trainee | Register for courses, submit feedback, view receipts, and access certificates. | **Strictly blocked from back-office panel.** |

---

## 3. Step-by-Step Operational Workflows

### 3.1 How to Create and Publish a Training Programme
1. Log in to the administrative panel at `http://127.0.0.1:8000/admin`.
2. In the left navigation menu, click **Trainings** > **Trainings**.
3. Click the **New Training** button in the top right.
4. Fill in the training details:
   - **Title:** Enter the full course name (e.g., *Certified Fire Safety & First Aid Awareness*).
   - **Category:** Select the appropriate field (e.g., *Occupational Safety & Health*).
   - **Fee per Participant:** Enter the standard price in RM (e.g., `450.00`).
   - **Overview & Syllabus:** Outline course objectives and prerequisites.
5. Set status to **Published** and click **Create**.
6. Switch to the **Sessions** tab to add scheduled dates, start/end times, venue room, instructor, and maximum seat capacity.

---

### 3.2 How to Review and Approve Corporate Cohorts
When a company submits a group registration under corporate sponsorship:
1. In the navigation sidebar, click **Registrations**.
2. Look for records marked with the amber badge **Awaiting Approval**.
3. Click on the registration reference (e.g., `REG-01M65XA...`) to inspect details:
   - Review Company Name, SSM registration number, and Person-in-Charge (PIC) contact details.
   - Review the roster of enrolled employees.
4. In the top action bar, click **Approve Registration**.
5. The system automatically reserves seat capacity, changes status to **Confirmed**, and triggers email notifications to the company contact person with invoice details.

---

### 3.3 How to Record On-Site Attendance
On the day of training:
1. Navigate to **Attendance** in the administrative sidebar.
2. Select the current active training session.
3. The screen displays the roster of registered participants.
4. As each attendee arrives, click the green **Mark Present** button next to their name.
5. The system records the exact check-in timestamp.
6. Once the training day concludes, the Training Coordinator can click **Lock Attendance** to prevent unauthorized retroactive changes.

---

### 3.4 How to Approve Completions and Issue Digital Certificates
Following training completion:
1. Navigate to **Completions** in the sidebar.
2. The completion manager evaluates each attendee against the completion criteria (minimum 80% or 100% attendance).
3. Attendees who satisfy criteria display a green **Eligible** indicator.
4. Click **Approve Completion & Issue Certificate**.
5. The system instantly generates:
   - A sequential certificate number (e.g., `CERT-2026-000006`).
   - A cryptographic verification token and public QR code.
   - An automated email to the participant containing their certificate link.

---

### 3.5 How Public Employers Verify Digital Certificates
Employers or government agencies (such as DOSH or HRD Corp) can verify the authenticity of an issued certificate:
1. Scan the QR code on the certificate or visit:
   ```
   https://training.company.com/verify-certificate/{token}
   ```
2. The public verification screen displays:
   - Certified Trainee Name and IC/Passport number (masked for privacy).
   - Course Name, Duration, and Venue.
   - Official Completion Date and Certificate Status (**Valid / Active**).
   - Corporate Digital Authenticity Seal.

---

### 3.6 Financial Monitoring & Reconciliation
1. Navigate to **Payments** in the administrative sidebar.
2. View real-time transaction records:
   - Green badge **Succeeded** indicates funds successfully captured.
   - Reference code matches the participant's booking.
3. Click **View** on any payment to see the transaction timeline, Stripe PaymentIntent ID, and gateway fees.
4. Click **Download Receipt** to retrieve the official PDF tax receipt (`RCP-...`).
5. Nightly at 02:00 AM, the automated system runs `payments:reconcile` to ensure complete agreement between the gateway and internal ledger.

---

## 4. Troubleshooting & Common Operational Questions

### Q1: What should staff do if an older participant has trouble reading the screen?
**Answer:** Guide the participant to click the "Aa" appearance icon in the top header. They can click "Large" or "Extra Large" to instantly scale all text across the website comfortably.

### Q2: What happens if an individual trainee abandons payment on Stripe?
**Answer:** Their temporary seat reservation is held for 15 minutes. If unpaid, the automated scheduler (`reservations:expire`) safely releases the seat back to the public pool so others can book.

### Q3: How do we initiate a refund if a course is postponed?
**Answer:** A Finance Staff member or Super Administrator navigates to **Payments**, locates the transaction, and clicks **Process Refund**. The system issues an automated partial or full refund through Stripe and marks the internal record accordingly.

---

## 5. Support Escalation Channels

| Tier | Contact Person / Department | Support Scope | Response SLA |
| :--- | :--- | :--- | :--- |
| **Tier 1 (General Operations)** | Training Desk Coordinator | Participant inquiries, manual registration assistance, certificate re-sending. | < 2 Hours |
| **Tier 2 (Finance & Billing)** | Corporate Accounts Department | Corporate invoices, payment reconciliation, refund inquiries. | < 4 Hours |
| **Tier 3 (DevOps / Technical)** | Lead Systems Engineer | Server availability, database restores, Stripe webhook alerts, SSL renewals. | < 30 Minutes |

