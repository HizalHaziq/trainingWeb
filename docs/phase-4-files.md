# Phase 4 file manifest

This manifest records all new and modified files implemented during **Phase 4 — Participant Registration & Seat Booking System** on 28 October 2026.

## Created Files (40)

### 1. Migrations & Database (2)
- `database/backups/company_training_phase3_backup.sql` (Pre-migration MySQL database backup)
- `database/migrations/2026_10_28_080000_create_phase_four_registration_and_reservation_tables.php`

### 2. Enums, Models & Exceptions (6)
- `app/Enums/ReservationStatus.php`
- `app/Exceptions/BookingException.php`
- `app/Models/SeatReservation.php`
- `app/Models/RegistrationVerificationToken.php`
- `app/Models/RegistrationStatusHistory.php`
- `app/Models/NotificationOutbox.php`

### 3. Core Business Services (3)
- `app/Services/BookingService.php`
- `app/Services/NotificationService.php`
- `app/Services/RegistrationStatusService.php`

### 4. Mailables (7)
- `app/Mail/RegistrationReceivedMail.php`
- `app/Mail/RegistrationConfirmedMail.php`
- `app/Mail/RegistrationRejectedMail.php`
- `app/Mail/RegistrationCancelledMail.php`
- `app/Mail/PendingPaymentInstructionsMail.php`
- `app/Mail/RegistrationStatusVerificationMail.php`
- `app/Mail/SessionCancelledOrPostponedMail.php`

### 5. Email Templates (8)
- `resources/views/emails/layout.blade.php`
- `resources/views/emails/registration-received.blade.php`
- `resources/views/emails/registration-confirmed.blade.php`
- `resources/views/emails/registration-rejected.blade.php`
- `resources/views/emails/registration-cancelled.blade.php`
- `resources/views/emails/pending-payment.blade.php`
- `resources/views/emails/registration-status-verification.blade.php`
- `resources/views/emails/session-cancelled-postponed.blade.php`

### 6. Public Controllers, Livewire Components & Views (5)
- `app/Livewire/PublicTrainingRegistration.php`
- `resources/views/livewire/public-training-registration.blade.php`
- `resources/views/public/register.blade.php`
- `resources/views/public/registration-confirmation.blade.php`
- `resources/views/public/registration-status.blade.php`
- `app/Http/Controllers/RegistrationStatusController.php`

### 7. Filament 5 Admin Resources & Relation Managers (12)
- `app/Filament/Resources/Registrations/RegistrationResource.php`
- `app/Filament/Resources/Registrations/Pages/ListRegistrations.php`
- `app/Filament/Resources/Registrations/Pages/ViewRegistration.php`
- `app/Filament/Resources/Registrations/Pages/EditRegistration.php`
- `app/Filament/Resources/Registrations/RelationManagers/ParticipantsRelationManager.php`
- `app/Filament/Resources/Registrations/RelationManagers/PaymentsRelationManager.php`
- `app/Filament/Resources/Companies/CompanyResource.php`
- `app/Filament/Resources/Companies/Pages/ListCompanies.php`
- `app/Filament/Resources/Companies/Pages/CreateCompany.php`
- `app/Filament/Resources/Companies/Pages/EditCompany.php`
- `app/Filament/Resources/Companies/RelationManagers/RegistrationsRelationManager.php`
- `app/Filament/Resources/Companies/RelationManagers/ParticipantsRelationManager.php`

### 8. Artisan Console Commands (2)
- `app/Console/Commands/ExpireReservations.php`
- `app/Console/Commands/SimulatePaymentCommand.php`

### 9. Automated Feature Tests (5)
- `tests/Feature/RegistrationBookingTest.php`
- `tests/Feature/RegistrationLifecycleAndConcurrencyTest.php`
- `tests/Feature/RegistrationStatusAndNotificationTest.php`
- `tests/Feature/RegistrationAdministrationTest.php`
- `tests/Feature/PhaseFourDataPreservationTest.php`

### 10. Documentation (2)
- `docs/phase-4-files.md`
- `docs/phase-4-report.md`

---

## Modified Files (8)

- `app/Enums/RegistrationStatus.php` (Added `Rejected = 'rejected'`)
- `app/Models/Registration.php` (Added relations, fillables, helpers for reservations, payments, and histories)
- `app/Models/Company.php` (Added `contact_person` to fillables)
- `app/Models/Participant.php` (Added `id_number` to fillables)
- `app/Models/TrainingSession.php` (Added `seatReservations()`, `isAcceptingRegistrations()`, `registrationIneligibilityReason()`, and optimized `availableSeats()` to maintain eager query counts)
- `config/training.php` (Added hold timeouts, company hold duration, and group registration size limit)
- `routes/console.php` (Registered minute schedule for `reservations:expire`)
- `routes/web.php` (Added public registration, confirmation, status lookup and token verification routes)
- `resources/views/public/training.blade.php` (Updated schedule cards to show dynamic "Register Now" buttons and capacity badges)
- `resources/views/components/public-layout.blade.php` (Added "Registration status" navigation link)

