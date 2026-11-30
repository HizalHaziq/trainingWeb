# End-to-end workflow diagrams

Main schema gates for the company portal and individual tracking passed on the audit date. Staging fails both gates. Stripe checkout is TEST only in the observed main configuration. Dashed arrows show conditions or optional workflow.

## 1. Overall system workflow

```mermaid
flowchart LR
    T["Training staff create and publish programme"] --> S["Schedule a dated session"]
    S --> B["Public booking or company roster booking"]
    B --> Q{"Requires staff review?"}
    Q -->|Sponsored| A["MIROS approval and capacity check"]
    Q -->|Self-sponsored| F{"Fee due?"}
    A -->|Approve| F
    A -->|Reject| X["Release seats"]
    F -->|Yes| P["Await verified payment"]
    F -->|Free or cleared| C["Confirmed seats"]
    P -->|Eligible settlement| C
    P -.->|Expiry or exception| R["Cancel or reconcile"]
    C --> D["Session concludes"]
    D --> E["Staff review each participant"]
    E --> G{"Certificate criteria met?"}
    G -->|Yes| H["Staff generates or uploads PDF"]
    G -->|No| I["Await review or resolve required criterion"]
    H --> J["Private PDF and public verification"]
```

## 2. Public individual registration

```mermaid
flowchart TD
    H["Home and catalogue"] --> P["Published programme"]
    P --> S["Choose an eligible dated session"]
    S --> W["Enter participants, sponsorship, terms and privacy"]
    W --> B{"Server checks deadline, fee and capacity"}
    B -->|Fail| E["Show error and remain on wizard"]
    B -->|Free self-sponsored| C["Confirm and commit seats"]
    B -->|Paid self-sponsored| A["Await payment, hold seats"]
    C --> V["Authorized confirmation"]
    A --> V
    V -.->|Single-person eligible booking and schema| K["One-time private code display"]
    K --> L["Reference and code unlock 15-minute status grant"]
    V -.->|Fee due and checkout permitted| T["Private checkout link"]
    L --> R["Status and certificate availability"]
    R -.->|Download requires separate authorization| M["My Certificates"]
```

## 3. Company registration and approval

```mermaid
flowchart TD
    G{"Portal schema ready?"} -->|No: staging| Z["Awaiting activation"]
    G -->|Yes: main| A["Apply with company and coordinator details"]
    A --> D{"Duplicate decision"}
    D -->|Strong match or existing login| X["Block and refer to MIROS"]
    D -->|No match or acknowledged possible match| P["Create pending company and primary coordinator"]
    P --> R["MIROS reviews company and representative"]
    R -->|Correction, rejection or inactive| E["Workspace blocked"]
    R -->|Verify company and approve representative| L["Company guard sign-in"]
    L --> M{"MFA enabled?"}
    M -->|Yes| T["Complete TOTP or recovery-code challenge"]
    M -->|No| W["Company workspace"]
    T --> W
```

## 4. Company portal annual training

```mermaid
flowchart LR
    C["Approved company coordinator"] --> R["Add or import active roster"]
    R --> S["Select published upcoming session"]
    S --> B["Select roster employees and accept terms"]
    B --> V{"Tenant, duplicate and capacity checks"}
    V -->|Fail| X["Show booking error"]
    V -->|Pass| A["Sponsored booking awaits approval"]
    A --> M["MIROS reviews and sets booking outcome"]
    M --> H["Same-company upcoming and history views"]
    H -.->|Issued for own sponsored booking| D["Private PDF or ZIP"]
    R -.->|Next cohort| S
```

## 5. MIROS registration approval

```mermaid
flowchart TD
    Q["Pending and awaiting-approval queue"] --> R["Review participant, sponsorship and capacity"]
    R --> D{"Decision"}
    D -->|Reject with reason| J["Rejected, release seats and cancel pending funds"]
    D -->|Approve| L{"Lock and recheck state, sponsor, hold and capacity"}
    L -->|Fail| X["Leave current state and show reason"]
    L -->|Pass and free or cleared| C["Confirmed and committed"]
    L -->|Pass and unpaid| P["Awaiting payment with renewed hold"]
    J --> A["Status history, audit and configured notice"]
    C --> A
    P --> A
```

## 6. Payment processing

```mermaid
flowchart TD
    A["Authorized checkout for eligible registration"] --> G{"Provider gate"}
    G -->|Open locally| S["Stripe TEST hosted checkout"]
    G -->|Disabled| X["Show unavailable message"]
    S --> P["Signed event or reconciliation fetch"]
    S -.->|Browser return| R["Read local payment status"]
    P --> I{"Identity, amount, MYR and fulfilment verified?"}
    I -->|Successful and eligible| C["Record settlement and commit seats"]
    I -->|Funds received but exception| E["Preserve funds, flag finance review"]
    I -->|Unpaid, failed or expired| N["Record attempt state and apply hold rules"]
    C --> T["Private test receipt and configured notices"]
    E --> F["Finance review or authorized refund"]
    A -.->|Other configurations| B["Legacy Billplz or local simulation"]
```

## 7. Training completion

```mermaid
flowchart TD
    A["Confirmed booking"] --> R["Participant completion review"]
    R -->|Optional sync| S["Awaiting review"]
    S --> D{"Staff completion decision"}
    R --> D
    D -->|Mark not completed| N["Clear approval and block eligibility"]
    D -->|Approve| C["Completed with approval metadata"]
    C --> G{"Session concluded and other eligibility criteria pass?"}
    G -->|Yes| E["Eligible for staff certificate action"]
    G -->|No| X["Show outstanding criteria"]
    R -.->|Finalize after session| L["Lock records"]
    L -.->|Reopen with reason| R
```

## 8. Certificates

```mermaid
flowchart TD
    A["Authorized staff and eligible participant"] --> M{"Issuance method"}
    M -->|Generate| P["Number, snapshot, template and QR"]
    M -->|Upload| Q["Validate static PDF and scan if available"]
    P --> S["Atomic private storage and integrity check"]
    Q --> S
    S --> C["Valid credential and audit"]
    C --> V["Public token verification with masked name"]
    C --> D{"Private download authorization"}
    D -->|Participant email or signed access| E["Private individual PDF"]
    D -->|Sponsoring company| Z["PDF or ZIP"]
    D -->|Authorized staff| F["Staff download"]
    C -.->|Authorized revocation| R["Record revoked state and preserve original"]
    R --> V
```

## 9. Employee removal

```mermaid
flowchart TD
    A["Authorized coordinator opens active roster"] --> B["Delete Employee dialog"]
    B -->|Download authorized historical files| C["PDF or ZIP, roster unchanged"]
    B -->|Cancel| D["Close modal"]
    B -->|Confirm removal| E["Recheck tenant and ability"]
    E --> F["Archive link as former, audit actor and reason"]
    F --> G["Retain participant, bookings and sponsored certificates"]
    G --> H["Former Employees"]
    H -.->|Primary coordinator or MIROS explicit restore| I["Active again"]
    H -.->|Matched add flow also reactivates| I
```

## 10. Role and permission structure

```mermaid
flowchart TB
    U["Users and public workflow"] --> A["Public booking / private tracking"]
    U --> W["Web guard and Spatie permissions"]
    U --> C["Company guard + verified tenant + MFA when enabled"]
    W --> S["Super administrator: operational and system authority"]
    W --> T["Training administrator: schedule, completion, certificates"]
    W --> R["Registration staff: registrations and companies"]
    W --> F["Finance staff: payments, reconciliation, refunds"]
    W --> P["Participant role: zero staff grants"]
    C --> CP["Primary: roster, bookings, PDFs, profile and coordinators"]
    C --> CO["Coordinator: roster, bookings and PDFs"]
    C --> CV["Certificate viewer: authorized PDFs and workspace reads"]
    R -.->|Companies management permission| C
    S -.->|Companies management permission| C
```

Source and status references for each flow appear in [public workflow](03-PUBLIC-AND-INDIVIDUAL-WORKFLOW.md), [company portal](04-COMPANY-REGISTRATION-AND-PORTAL.md), [administration](05-MIROS-ADMIN-WORKFLOWS.md), [state transitions](06-BOOKING-PAYMENT-AND-STATE-TRANSITIONS.md) and [certificates](07-TRAINING-COMPLETION-AND-CERTIFICATES.md).
