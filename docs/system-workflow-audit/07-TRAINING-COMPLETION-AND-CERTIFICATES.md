# Training completion and certificates

Attendance Management is retired. The current routes exclude the attendance panel and check-in. Legacy attendance fields, models and tables remain for historical compatibility. The completion service does not read attendance for eligibility. The main read-only browser returned 404 for /admin/attendance, and the isolated retirement tests exercised removed endpoints and report denial. [Completion evaluator](../../app/Services/CertificateEligibilityService.php#L44) · [PostAuditAttendanceControlsTest](../../tests/Feature/PostAuditAttendanceControlsTest.php)

## Completion and eligibility

Open /admin/completions in Filament. certificates.view opens the page. certificates.manage is required for approval, marking not completed, synchronization, issue/upload, finalization and reopening. A training administrator or super administrator has this permission by default. Viewing the page does not sync historical records. Participants appear through confirmed/completed registrations for the chosen session.

| Current state | Action or trigger | Next state | Authorized actor | Conditions |
| --- | --- | --- | --- | --- |
| — | Explicit sync for participant/session | awaiting_review | Certificate-managing staff | Confirmed/completed bookings are selected by batch sync. Locked/finalized record protection. |
| not_started, in_progress, awaiting_review, not_completed or other unlocked state | Approve completion | completed | Certificate-managing staff | Qualifying registration and unlocked record. This approval operation does not require a concluded session. Issuance still does. |
| Existing unlocked record or no review record | Mark Not Completed | not_completed | Certificate-managing staff | Clears approval and blocks eligibility. The service can record supplied notes. |
| failed_assessment, exempted and other persisted completion states | Sync or evaluate | Existing status preserved | Staff/service | Sync recalculates criteria and preserves explicit statuses. An exemption must be approved. No distinct assessment/exemption entry flow was found in the completion page. The service can accept an authorized exempted decision. |
| Existing completion | Finalize | Status unchanged, locked | Certificate-managing staff | Session end passed. Session becomes completed and rows lock. |
| Locked/finalized | Reopen | Status unchanged, unlocked | Certificate-managing staff | Requires reason. Reopening records actor and time. |
| Locked/finalized | Approve or mark not completed | Prohibited | Staff | Reopen first. |

[TrainingCompletionStatus](../../app/Enums/TrainingCompletionStatus.php#L5) · [ManageTrainingCompletions](../../app/Filament/Pages/ManageTrainingCompletions.php#L70) · [CertificateEligibilityService::syncCompletionRecord, approveCompletion and markNotCompleted](../../app/Services/CertificateEligibilityService.php#L178)

Eligibility requires a past end timestamp and a closed/completed or finalized session, a confirmed/completed registration, explicitly approved completed/exempted participant, financial clearance, assessment when required, and course feedback when the session requires it. Assessment requires a configured threshold and a valid passing score or approved exemption. The financial predicate accepts a recorded clearance, a company sponsorship, or confirmed/completed status. It does not itself require a succeeded payment row. The registration state is checked separately. A pre-existing certificate prevents normal issuance. The same staff permission covers completion approval and issuance, with no independent second reviewer requirement. Removing attendance did not remove the eligibility gates. [CertificateEligibilityService::evaluate](../../app/Services/CertificateEligibilityService.php#L44)

## Method A. System-generated PDF

1. Select an eligible participant, then **Issue Certificate** in Completions or the authorized certificates administration flow. Batch issue evaluates candidates individually. Service authorization checks certificates.manage and locks the session, programme, registration and participant before reevaluating.
2. Generate a unique sequence by year, in the CERT-year-six digits format. Store certificate state, approval, completion, registration participant and issuance snapshots. A verification UUID gives the public verification path. The generated PDF builds its layout from participant, programme, session, instructor and signatory snapshots and embeds the verification QR.
3. Stage the PDF on the private local disk, check size/hash and publish without overwriting. Record hash and storage metadata. If the database transaction fails, remove the uncommitted artifact. Audit the issuance and send the notification after commit.
4. The download controller checks its own authorization and the PDF service checks existence and stored integrity before streaming. Public QR verification is a separate masked-data view.

[CertificateEligibilityService::issueCertificate](../../app/Services/CertificateEligibilityService.php#L399) · [CertificateNumberService](../../app/Services/CertificateNumberService.php#L15) · [CertificatePdfService::generatePdf and storePdf](../../app/Services/CertificatePdfService.php#L21) · [Certificates admin](../../app/Filament/Resources/Certificates/Pages/ListCertificates.php)

## Method B. Manual PDF upload

1. Use **Upload Manual PDF** on the authorized completion surface and choose the participant. The service enforces the same eligibility and one-certificate rule as generation. Optional metadata includes a unique certificate number, issuance date, expiry and notes. A supplied number is validated, otherwise use the shared sequence.
2. SafePdf requires a genuine static PDF up to 5 MB and between one and 100 pages, with syntax, MIME and extension checks. It rejects encryption, scripts, forms, prohibited document features and attachments. It requires successful pdfinfo and pdfdetach checks.
3. MalwareScanService runs a configured scanner or detects ClamAV at approved default paths. Detection of malware or a scanner execution error rejects the file. When no scanner exists, the upload can proceed with scanner_unavailable recorded. Main had Poppler available and no scanner identified.
4. The service checks storage integrity, atomically publishes the original bytes privately, records source/uploader/date and metadata where the schema supports them, records audit and sends the issuance notice after commit. Upload does not rewrite the supplied PDF to insert a verification QR. The application still creates the verification token and web record. Staff must arrange verification details on the supplied file if needed.

[Manual issuance](../../app/Services/CertificateEligibilityService.php#L554) · [SafePdf](../../app/Rules/SafePdf.php#L13) · [MalwareScanService](../../app/Services/MalwareScanService.php#L24) · [Uploaded file publication](../../app/Services/CertificatePdfService.php#L310) · [Source metadata schema check](../../app/Models/Certificate.php#L80)

## Access, revocation and status

| Current state | Action or trigger | Next state | Authorized actor | Conditions |
| --- | --- | --- | --- | --- |
| — | Generate or upload | valid | Certificate-managing staff | Eligibility and unique issuance. |
| valid | Expiry date passes | Effectively expired | Time | Predicate checks expires_at even if stored status is still valid. |
| valid or expired | Revoke | revoked | Certificate-managing staff | Reason required. Original PDF must pass integrity check. A separately stored revocation rendition and audit preserve the original. |
| revoked | Repeated revocation | revoked | Certificate-managing staff | Idempotent return. |
| Any existing certificate | Replace or reissue | Prohibited on current design | Staff | Service holds the existing certificate and file. Version fields exist but uniqueness and service gates block routine reissue. |

- The public QR route /verify-certificate/{verificationToken} shows valid/expired/revoked status and limited course/credential metadata with a masked name, including revocation information when applicable. Unknown tokens show a lookup-failure view. Verification does not grant download.
- /my-certificates offers a short-lived email link and a 30-minute certificate session grant. Downloads can use verified participant/registration-owner email, an authorized active account, an expiring signed link or certificates.view. The individual tracking grant remains status-only. The current local array transport cannot deliver lookup links.
- An approved company portal user downloads by sponsoring registration. Former roster state leaves rights to historical sponsored certificates in place. One PDF or a ZIP can be requested. A revoked file is blocked for companies. Expired unrevoked historical downloads can still exist. “Download All Valid” and the employee shortcut filter by stored status and revocation marker, which can differ from date-based validity. The common PDF service may serve the revocation rendition to an otherwise authorized individual/staff user.

[Certificate model](../../app/Models/Certificate.php#L176) · [Revocation service](../../app/Services/CertificateEligibilityService.php#L763) · [Public verification](../../app/Http/Controllers/CertificateVerificationController.php#L18) · [Individual access](../../app/Http/Controllers/ParticipantCertificateController.php#L58) · [Company download ownership](../../app/Services/CompanyCertificateAccessService.php#L77) · [Company list filters](../../app/Http/Controllers/CompanyPortal/CompanyCertificateController.php#L22)

Related tests include [PostAuditCompletionLifecycleTest](../../tests/Feature/PostAuditCompletionLifecycleTest.php) · [PostAuditCertificateVersioningTest](../../tests/Feature/PostAuditCertificateVersioningTest.php) · [CertificateAndEvaluationTest](../../tests/Feature/CertificateAndEvaluationTest.php) · [ManualCertificateUploadTest](/run/media/hizal/3580ab09-4896-4a71-8c51-18b81d10ec1a/@home/hizal/trainingWeb/tests/Feature/ManualCertificateUploadTest.php) (workspace test) · [Runtime](10-ACTIVATION-AND-RUNTIME-STATUS.md).
