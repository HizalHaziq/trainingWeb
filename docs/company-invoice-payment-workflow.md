# Individual and company booking workflows

## Individual customers

Open **My Training** and request a sign-in link. The first verified sign-in creates an individual account. Choose a training from the catalogue and use the account email for the primary participant. The dashboard shows upcoming and historical bookings, payment attempts, receipts, attendance when recorded, certificates, and available evaluation links. The profile form edits the account name. The email remains the verified sign-in identity.

Paid account bookings use Stripe Checkout. The hosted payment page collects the billing address. The portal confirms payment after receiving provider-verified evidence and makes the receipt available from the booking. Individual bookings keep the existing 15-minute seat hold. Existing guest tracking and payment links continue to follow their original workflow. [Stripe Checkout Session parameters](https://docs.stripe.com/api/checkout/sessions/create#checkout_session_create-billing_address_collection)

## Company coordinators and approvers

1. Register or sign in through the Company Portal. MIROS continues to verify company and coordinator access.
2. Maintain the employee roster and company billing information. The primary coordinator can assign **Approve company bookings** and **Pay invoices and download receipts** independently of the existing coordinator role. A primary coordinator can also grant **Allow approving bookings they submit** explicitly. Each change is audited.
3. Choose a session and select 1–20 employees. The form and booking service apply the booking limit and current capacity. The booking holds all requested seats for the existing 48-hour company approval window, unless the hold expires.
4. Open **Booking approvals** with an authorized company account. Review the attendee list, schedule, and total. Approve or reject the booking. Rejections require a reason. Staff retain oversight and cancellation tools.
5. An approved booking has one invoice with a unique reference, a frozen billing and price snapshot, and a PDF download. The billing contact can open Stripe test checkout when configured. A verified settlement confirms the booking, marks the invoice paid and produces one receipt. A fee-exempt booking receives a no-payment-due invoice after approval.

New company submissions from the public booking form go to the Company Portal. After sign-in and any required MFA, eligible coordinators return to their selected training session. Existing sponsorship records retain their original status, payment records and tracking links.

## Waitlist and withdrawals

Individuals can join the waitlist for a full eligible session. Company coordinators can request a group quantity that exceeds current availability and fits the session’s total capacity. Staff open the training session’s **Waitlist** tab and select **Send invitation** after enough seats become available. Staff choose the offer validity within the session deadline. Customers reopen the booking flow from the invitation. The booking transaction checks capacity for the entire group.

For confirmed upcoming corporate bookings, coordinators can request a participant withdrawal from **Booking details**. Staff open the registration and choose **More → Review participant withdrawal**. They can approve the request and release the seat, or decline the request with a reason. The original participant row, invoice and payment are preserved. Withdrawal of the last active participant closes the booking. Finance retains the decision on refunds. Session rescheduling and whole-booking cancellation remain staff workflows.
