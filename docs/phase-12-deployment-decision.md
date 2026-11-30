> **Phase 13 correction — 2 November 2026:** This is historical Phase 12 evidence, not current security or launch approval. Credential exposure, proxy trust, shared storage and recovery-script defects were found and remediated or blocked. Current Stripe credentials are contained; independent corrected PITR and company authorization remain pending. Use the [Phase 13 final assessment](phase-13-final-report.md). Public launch remains **NO-GO**.

# Production Deployment Decision & Ownership Framework
## Company Training Registration & Management System
**Generated:** 2026-10-31  
**Target Environment:** Production Launch Planning (Laravel 13 / MySQL 8.4 / Filament 5)  
**Document Purpose:** Clear definition of operational roles, hosting infrastructure options, and executive decisions required before public deployment  

---

## 1. Executive Decision Summary

The Company Training Registration & Management System has reached technical maturity, verified through automated regressions (366 passing tests), isolated staging rehearsal (`http://127.0.0.1:8080`), local HTTPS testing (`https://127.0.0.1:8443`), Stripe sandbox checkout processing, and point-in-time database recovery drills (374 ms recovery).

However, **technical readiness does not equal deployment authorization**.

Before the platform can be deployed to public cloud infrastructure and accept real monetary transactions from corporate clients and individual trainees, company management must formally resolve thirteen governance decisions and select a production hosting architecture.

---

## 2. Thirteen Decisions Requiring Company Executive Resolution

The table below outlines each strategic question that must be assigned to an authorized company custodian prior to launch.

| No. | Decision Domain | Key Questions Requiring Formal Company Answer | Recommended Custodian | Company Decision / Assigned Entity |
| :---: | :--- | :--- | :--- | :--- |
| **1** | **Application Ownership** | Which department or legal business unit holds overall operational ownership and accountability for the application? | Operations Director / GM | *[To be decided by company]* |
| **2** | **Hosting Budget Approval** | Who has fiscal authority to approve the recurring monthly cloud hosting, database, and infrastructure budget? | Head of Finance / CFO | *[To be decided by company]* |
| **3** | **Production Domain Selection** | What will be the official public website address? (e.g., `training.company.com` or `learn.company.com.my`) | Marketing / IT Steering | *[To be decided by company]* |
| **4** | **DNS & Domain Management** | Who controls the corporate domain registrar (e.g., GoDaddy, Cloudflare, MYNIC) and has authority to configure DNS A/CNAME records? | Corporate IT Systems Admin | *[To be decided by company]* |
| **5** | **Stripe Merchant Onboarding** | Who will complete the official company identity verification, submit SSM corporate documents, and connect the company bank account on Stripe? | Finance Director / Company Secretary | *[To be decided by company]* |
| **6** | **Disputes, Refunds & Chargebacks** | What is the company's official refund policy for training cancellations? Who is authorized to issue refunds and handle card dispute representations? | Finance Manager & Legal Counsel | *[To be decided by company]* |
| **7** | **Participant Customer Support** | Who will monitor participant inquiries, handle phone/email registration troubleshooting, and assist older adult attendees? | Training Administration Team | *[To be decided by company]* |
| **8** | **Staff Account Administration** | Who is authorized to create new staff accounts, assign Super Admin/Finance roles, and revoke access when employees leave the company? | HR & IT Administrator | *[To be decided by company]* |
| **9** | **Queue & Scheduler Monitoring** | Who will be alerted if background emails, reservation expiry timers, or automated seat release tasks fail? | DevOps / Technical Lead | *[To be decided by company]* |
| **10** | **Incident Response & Escalation** | In the event of website downtime or payment gateway timeouts, what is the on-call escalation sequence and SLA? | Operations Manager & Lead Engineer | *[To be decided by company]* |
| **11** | **Backup & Recovery Custody** | Who owns the offsite encrypted backup archive (AWS S3 / Cloudflare R2)? Who executes annual recovery drills and verifies point-in-time recovery? | Database Administrator / IT Manager | *[To be decided by company]* |
| **12** | **Software Update Approvals** | Who reviews and approves scheduled security updates, package patches (Composer/NPM), and new feature releases? | Technical Project Lead / CTO | *[To be decided by company]* |
| **13** | **Live Payment Activation** | Who provides final written authorization to switch `PAYMENT_LIVE_ENABLED=true` and input production Stripe API live keys? | Managing Director / Board | *[To be decided by company]* |

---

## 3. Hosting Infrastructure Evaluation

Revisiting the Phase 10 infrastructure review against the actual verified technical requirements of the Laravel 13, MySQL 8.4, and Livewire 4 stack:

### 3.1 Technical Hosting Requirements:
- **PHP Version:** PHP 8.4 or 8.5 with `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `intl`, `mbstring`, `openssl`, `pcre`, `pdo_mysql`, `session`, `tokenizer`, and `xml`.
- **Database:** Dedicated MySQL 8.4 LTS with binary logging enabled (`log_bin=ON`, `binlog_format=ROW`) to guarantee ≤ 15-minute RPO.
- **Background Processes:** Continuous queue worker daemon (`php artisan queue:work --tries=3`) for email dispatches and payment reconciliations.
- **Cron Scheduler:** System crontab running `php artisan schedule:run` every minute.
- **SSL / TLS:** Automated TLS certificate issuance and renewal (Let's Encrypt / Certbot).
- **Persistent Storage:** Local or S3-compatible object storage for brochure PDFs, participant receipts, and digital certificates.
- **Inbound Webhooks:** Public HTTPS endpoint reachable by Stripe webhooks with static IP or public DNS.

---

### 3.2 Evaluation of Candidate Hosting Options

#### Option A: Managed Cloud VPS with Laravel Forge (Recommended for Independence & Cost Control)
- **Architecture:** Ubuntu 24.04 LTS provisioned on DigitalOcean, Linode, or AWS Lightsail, automated via Laravel Forge.
- **Database:** Managed MySQL 8.4 LTS or co-located MySQL 8.4 with automated offsite S3 backup shipping.
- **Pros:**
  - Full control over PHP 8.4/8.5 environment and OPcache tuning.
  - Native support for daemonized queue workers, supervisor, and cron jobs.
  - Built-in automated SSL certificate management via Let's Encrypt.
  - Low predictable cost with zero platform lock-in.
- **Estimated Cost:**
  - VPS (2 vCPU / 4 GB RAM): ~$24 – $36 / month
  - Managed MySQL 8.4: ~$15 – $30 / month (or included on single VPS)
  - Laravel Forge management license: ~$12 / month
  - Offsite S3 backup storage: ~$2 / month
  - **Total Estimated Range:** **$38 – $78 / month** (Approx. RM 180 – RM 360 / month)

#### Option B: Laravel Cloud (Fastest Managed Deployment)
- **Architecture:** Purpose-built fully-managed serverless application platform designed specifically for Laravel.
- **Pros:**
  - Automated deployment pipelines, built-in queue runners, and scheduler.
  - Native MySQL database provisioning.
  - Zero server administration overhead.
- **Cons:**
  - Proprietary platform pricing.
- **Estimated Cost:**
  - Application compute: ~$25 – $45 / month
  - Managed Database: ~$25 – $50 / month
  - **Total Estimated Range:** **$50 – $95 / month** (Approx. RM 240 – RM 450 / month)

#### Option C: Enterprise Cloud (AWS Native — EC2 / RDS / ALB / S3)
- **Architecture:** AWS Elastic Compute Cloud (EC2) behind an Application Load Balancer (ALB), Amazon RDS for MySQL 8.4 Multi-AZ, and Amazon S3.
- **Pros:**
  - High availability, automated RDS snapshots, enterprise compliance, and IAM fine-grained security.
- **Cons:**
  - High operational complexity requiring specialized AWS cloud engineering.
  - Significantly higher monthly cost.
- **Estimated Cost:**
  - EC2 instance + ALB: ~$65 / month
  - Amazon RDS MySQL 8.4: ~$45 – $80 / month
  - CloudWatch & S3: ~$10 / month
  - **Total Estimated Range:** **$120 – $180 / month** (Approx. RM 560 – RM 850 / month)

### 3.3 Engineering Recommendation:
For the initial public launch, **Option A (DigitalOcean / AWS VPS via Laravel Forge)** provides the optimal balance of enterprise stability, ease of operational management, full MySQL 8.4 binary log compatibility, and cost efficiency.

---

## 4. Pre-Launch Go-Live Action Plan

Once company management resolves the 13 decisions above, the engineering team will execute the following sequenced cutover:

```
[ Phase 12 Approval ]
         │
         ▼
[ 1. Provision Cloud Infrastructure & MySQL 8.4 Database ]
         │
         ▼
[ 2. Configure Production DNS (A / CNAME Records) & Let's Encrypt TLS ]
         │
         ▼
[ 3. Configure Production Environment Variables (.env.production) ]
         │
         ▼
[ 4. Deploy Codebase & Run Database Migrations (migrate --force) ]
         │
         ▼
[ 5. Provision Super Admin Account & Seed Core Categories ]
         │
         ▼
[ 6. Connect Production Stripe API Keys & Register Production Webhook ]
         │
         ▼
[ 7. Activate Background Queue Daemon & Crontab Scheduler ]
         │
         ▼
[ 8. Execute Production Sanity Smoke Test with 1 MYR Test Transaction ]
         │
         ▼
[ 9. Public Launch Announcement ]
```

---

## 5. Executive Acknowledgment & Sign-Off

*(To be completed by Company Leadership)*

- **Decision Meeting Date:** _______________________________________
- **Executive Name:** ______________________________________________
- **Executive Title:** _____________________________________________
- **Approved Hosting Option:** `[ ] Option A` &nbsp;&nbsp; `[ ] Option B` &nbsp;&nbsp; `[ ] Option C`
- **Authorized Monthly Budget:** RM _______________________________

**Signature:** ____________________________________________________



## Current company decision register

The [Phase 13 company approval pack](phase-13-company-approval-pack.md) expands the register to sixteen explicit decisions, all PENDING. Previous hosting estimates/options are historical planning material, not current quotations, approved budgets or procurement instructions. Public deployment and live payments require separate actual approvals.
