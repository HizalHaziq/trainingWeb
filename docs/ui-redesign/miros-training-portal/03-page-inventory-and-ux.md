# Actual page inventory and UX changes

Inventory is grounded in the existing `routes/web.php`, Filament resource `getPages()` definitions, custom pages, authentication classes, and Blade views. URL patterns below describe existing application routes; they do not create new endpoints. Protected downloads and callback endpoints are included as workflow dependencies, not standalone visual pages.

## Public and participant pages

| Route or view | Actual function |
|---|---|
| `/` | Homepage, training search, categories, featured programmes, upcoming sessions, registration guidance, help, contact. |
| `/trainings` | Livewire catalogue with existing search/category/other supported filters and sorting. |
| `/trainings/{slug}` | Published programme detail, objectives, requirements, media, brochure, instructors and sessions. |
| `/training-preview/{training}` | Authorized staff preview of unpublished training. |
| `/trainings/{slug}/brochure`; `/training-preview/{training}/brochure` | Published/authorized brochure delivery. |
| `/trainings/{slug}/register/{session}` | Actual four-step Livewire booking workspace. |
| `/trainings/{slug}/registration-coming-soon` | Registration-unavailable information for an existing programme. |
| `/registration/confirmation/{reference}` | Registration submission result and actual next steps. |
| `/registration/status` | Protected registration lookup and verified status/attendance/certificate information. |
| `/registration/status/request`, `/verify`, `/clear` | Existing request, access verification, and clear-session operations. |
| `/registration/payment/{reference}`; `/return`; `/cancel` | Existing payment information, return/status and cancellation presentation. External checkout remains unavailable in this preview. |
| `/registration/payment/{reference}/pay` | Existing payment initiation POST; it is not enabled as live checkout. |
| `/receipt/{number}/download` | Authorized receipt download. |
| `/verify-certificate/{verificationToken}` | Public certificate verification and invalid-token state. |
| `/my-certificates` | Verified participant certificate collection and secure-access request state. |
| `/my-certificates/request`; `/my-certificates/verify`; `/certificates/{number}/download` | Existing certificate access request, verification and authorized download. |
| `/training-feedback/{token}` | Existing feedback display and submission. |
| `/information/privacy`; `/information/terms` | Existing privacy/terms routes; preview wording remains explicit pending approved live policies. |
| Error views `403`, `404`, `419`, `429`, `500`, `503` | Existing recovery/error templates using shared branding and layout. |
| `/payments/billplz/callback`; `/payments/stripe/webhook` | Existing callback POST endpoints; no new integration or delivery enabled. |

There is no newly created participant account dashboard or public account-registration route. Participants register for training without creating a new account, and access private records through the existing verified lookup. Staff login is labeled as staff access to avoid suggesting a participant login that the application does not implement.

## Administration pages

| Group | Existing module and route shape |
|---|---|
| Staff access | `/admin/login`, existing password reset request/reset flow, `/admin` dashboard, existing logout action. |
| Training Management | `/admin/trainings` list/create/edit; session relation manager within programme edit; `/admin/training-categories` management; `/admin/instructors` list/create/edit; `/admin/venues` list/create/edit. |
| Registration Management | `/admin/registrations` list/view/edit with participant, payment and status-history relations; `/admin/participants` list/view/edit with registration/attendance relations; `/admin/companies` list/create/edit and registration relation, labeled Organizations. |
| Training Delivery | `/admin/attendance`; `/admin/completions`; `/admin/certificates` list/view; `/admin/training-evaluations` list/view, labeled Training feedback. |
| Administration | `/admin/payments` list/view and payment-attempt/refund relations, labeled Payment records; `/admin/reports`; `/admin/website-settings`; `/admin/banners` list/create/edit, labeled Website announcements. |
| Operational output | `/admin/attendance/print/{session}` retains staff authentication and existing attendance authorization. |

Resource create routes use `/create`; view/edit routes use the existing `/{record}` and `/{record}/edit` patterns where declared. Categories use the existing management page/modal actions. Not every resource exposes every CRUD operation. No Users and Permissions module or standalone assessment module was introduced; no F1-only assessment route was copied.

## Major-page review matrix

“Implementation inspected” below is source evidence, not a substitute for a rendered pass. Final screenshot names, browser journey results, and failures are recorded in [06-verification.md](06-verification.md).

| Major page | Previous issue | Implemented change | Benefit | Evidence | Remaining limitation |
|---|---|---|---|---|---|
| Homepage | Generic company identity and demonstration content competed with useful tasks. | MIROS text wordmark, strong training-discovery message, catalogue/date actions, search, data-driven opportunities, three-step guidance, help and contact. | First-time visitors can see what to do and where to return. | `public/home.blade.php`, shared header/layout inspected; final home captures in verification report. | Synthetic fixture programmes are not approved MIROS offerings. |
| Navigation/footer | Public and staff tasks were easy to confuse; identity varied. | Clear Home, Training Programmes, Training Schedule, My Registrations and Help navigation; explicit Staff login; participant support links. | Fewer navigation decisions; returning participants find their records. | `portal-header.blade.php`, `public-layout.blade.php`; mobile-menu journey in final evidence. | Certificate and registration access still need the existing verified process. |
| Programme catalogue | Discovery controls and results needed stronger hierarchy and consistent cards. | Shared search/filter controls, programme card typography, readable fee/date metadata, responsive grids and empty-state guidance. | Easier comparison and recovery from no matching results. | `livewire/training-catalogue.blade.php`, `training-card.blade.php`; catalogue captures/search journey. | Only existing filters/availability logic supported. |
| Programme details | Dates, requirements and registration actions competed with long content. | Shared branded layout; structured programme facts, session choices, clear registration action and retained media/brochure content. | Participants can judge suitability before starting. | `public/training.blade.php`, `training-media.blade.php`; detail captures. | Completeness depends on approved programme content. |
| Booking form | Existing steps and field errors needed clearer feedback, especially on mobile. | Actual four-step progress, field grouping, associated labels/errors, mobile input hints, step-heading focus and loading/submission feedback. | Reduces uncertainty and accidental repeat actions. | `livewire/public-training-registration.blade.php`; valid/invalid booking journeys. | Backend seat holds, validation and concurrency remain unchanged; no invented five-step flow. |
| Confirmation | A successful submit could be mistaken for confirmed attendance. | Visible reference, actual status and next-step instructions; unavailable payment/email states stay accurate. | Participants know whether further review/action is required. | `public/registration-confirmation.blade.php`; actual submitted-booking capture. | No promise of external notification delivery. |
| My Registrations | Lookup, status, attendance and certificate actions needed clearer explanation. | Secure-access form, actual status explanations, date/next-action emphasis, linked certificate navigation and clear session controls. | Returning participants can understand their booking. | `public/registration-status.blade.php`; verified synthetic lookup journey. | SMTP is deferred; external inbox access is intentionally unavailable. |
| My Certificates | Empty collections and eligibility were easy to misinterpret. | Explicit issued-certificate guidance, empty state, secure lookup notice, meaningful PDF/verification links. | Explains why a certificate may not appear. | `public/my-certificates.blade.php`; collection/empty captures. | No reissue or eligibility-rule changes. |
| Certificate verification | Trust information needed consistent visual hierarchy. | Shared branded validation presentation, semantic status and clear document facts. | Easier verification without exposing additional participants. | `public/certificate-verify*.blade.php`; valid/invalid-token evidence. | Historical files and cryptographic integrity remain existing backend responsibilities. |
| Payment information | Generic payment wording could imply active checkout. | Clear unavailable-online-payment presentation; retained local record/status information. | Users are not sent into a fictitious live-payment promise. | `public/payment-checkout.blade.php`, `payment-return.blade.php`; disabled-payment check. | No external gateway E2E test or activation. |
| Privacy, terms and help | Development wording was mixed with important operational truth. | Plain preview-specific notices, conditional email/payment availability, concise booking FAQs, existing privacy/terms routes. | More useful guidance while preserving truthful disclosures. | Homepage FAQ and `public/information.blade.php` inspected. | Organization must approve live legal/privacy content and contact details. |
| Staff login/reset | Generic identity and participant/staff ambiguity. | MIROS staff branding, shared typography, explicit staff-access wording. | Clear entry point for authorized administrators. | `filament/brand.blade.php`, auth presentation; login/logout journey. | Authentication/password policies unchanged. |
| Staff dashboard | Split theme and unclear task grouping. | Supported Filament gold/black theme, readable work queue and quick actions, organized sidebar. | Staff can see operational next steps. | `AdminPanelProvider.php`, theme and widget views; dashboard desktop/mobile captures. | Widgets reflect existing role permissions/data. |
| Training management | Broad modules and sessions needed coherent location. | Training Management grouping; Training programmes and Categories labels; filters above tables. | Staff find programmes and related sessions predictably. | Resource label/config review; training table/form journey. | No new standalone session module. |
| Registration management | Terminology and dense tables slowed scanning. | Registrations, Participants and Organizations grouped together; wrapping/placeholder conventions and visible filters. | Faster lookup with clear operational labels. | Scoped PHP review; registration table/detail/action evidence. | Existing approval and object authorization retained. |
| Attendance/completions | Custom operational views did not share the public/staff design language. | Shared tokens, form/table refinements, clear Training Delivery grouping. | Consistent operation during delivery. | Custom page/theme source; attendance and completion captures/actions. | F1 assessment policy and business logic untouched. |
| Certificates/feedback/reports/settings | Fragmented navigation and inconsistent labels. | Training Delivery/Administration placement and clear record-based labels. | Relevant information is easier to locate. | Resource/config review; relevant admin captures. | Only existing modules and actions are available. |
| Errors/email templates | Generic product identity persisted outside main pages. | Shared presentation branding and recovery language; email layout copy only. | Consistent experience across unusual states. | Error/email layout inspection and any explicit captures in final evidence. | No email is delivered; email rendering is not delivery verification. |

## Actual state vocabulary

The existing registration enum contains `pending`, `awaiting_payment`, `awaiting_approval`, `confirmed`, `rejected`, `cancelled`, and `completed`. Presentation uses these real states; it does not reduce or remap backend transitions. Attendance/completion/certificate status remains whatever existing records and rules establish.
