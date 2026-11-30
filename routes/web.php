<?php

use App\Http\Controllers\BrochureController;
use App\Http\Controllers\CertificateVerificationController;
use App\Http\Controllers\CompanyPortal\CompanyAccountController;
use App\Http\Controllers\CompanyPortal\CompanyAuthController;
use App\Http\Controllers\CompanyPortal\CompanyCertificateController;
use App\Http\Controllers\CompanyPortal\CompanyDashboardController;
use App\Http\Controllers\CompanyPortal\CompanyEmployeeController;
use App\Http\Controllers\CompanyPortal\CompanyMfaController;
use App\Http\Controllers\CompanyPortal\CompanyTrainingController;
use App\Http\Controllers\CourseFeedbackController;
use App\Http\Controllers\IndividualAccountController;
use App\Http\Controllers\ParticipantCertificateController;
use App\Http\Controllers\PaymentCheckoutController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\RegistrationStatusController;
use App\Http\Controllers\StaffRegistrationAccessController;
use App\Http\Controllers\TrainingController;
use App\Http\Controllers\TrainingWaitlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/trainings', [TrainingController::class, 'index'])->name('trainings.index');
Route::prefix('my-training')->name('individual.')->group(function (): void {
    Route::get('/', [IndividualAccountController::class, 'dashboard'])->name('dashboard');
    Route::get('/sign-in', [IndividualAccountController::class, 'signIn'])->name('sign-in');
    Route::post('/sign-in', [IndividualAccountController::class, 'requestLink'])->middleware('throttle:5,10,individual-sign-in')->name('request-link');
    Route::get('/confirm/{token}', [IndividualAccountController::class, 'confirm'])->whereAlphaNumeric('token')->name('confirm');
    Route::post('/confirm/{token}', [IndividualAccountController::class, 'authenticate'])->whereAlphaNumeric('token')->middleware('throttle:10,1,individual-confirm')->name('authenticate');
    Route::patch('/profile', [IndividualAccountController::class, 'updateProfile'])->name('profile');
    Route::post('/sign-out', [IndividualAccountController::class, 'signOut'])->name('sign-out');
});
Route::get('/trainings/{slug}/brochure', [BrochureController::class, 'show'])->name('trainings.brochure');
Route::get('/training-preview/{training}/brochure', [BrochureController::class, 'preview'])
    ->middleware(['auth', 'can:update,training'])->name('trainings.preview-brochure');

// Phase 4 Registration Routes
Route::get('/trainings/{slug}/register/{session}', [TrainingController::class, 'register'])->name('trainings.register');
Route::post('/trainings/sessions/{session}/waitlist', [TrainingWaitlistController::class, 'joinIndividual'])
    ->middleware('throttle:5,1,waitlist-individual')->name('training-waitlist.join');
Route::get('/my-training/waitlist/{entry}', [TrainingWaitlistController::class, 'invitation'])->name('training-waitlist.invitation');
Route::get('/registration/confirmation/{reference}', [TrainingController::class, 'confirmation'])->name('trainings.registration-confirmation');
Route::get('/registration/status', [RegistrationStatusController::class, 'show'])->name('registration.status');
Route::post('/registration/status/access', [RegistrationStatusController::class, 'unlock'])->name('registration.status.access');
Route::get('/registration/status/result', [RegistrationStatusController::class, 'result'])->name('registration.status.result');
Route::get('/registration/status/verify', [ParticipantCertificateController::class, 'verifyEmail'])
    ->middleware('throttle:10,1,status-verify')->name('registration.status.verify');
Route::post('/registration/status/clear', [RegistrationStatusController::class, 'clearSession'])->name('registration.status.clear');

Route::middleware(['auth', 'can:manageTrackingAccess,registration'])
    ->prefix('admin/registration-tracking/{registration}')->name('staff.registration-tracking.')->group(function (): void {
        Route::get('/', [StaffRegistrationAccessController::class, 'show'])->name('show');
        Route::post('/', [StaffRegistrationAccessController::class, 'update'])->name('update');
    });

// Phase 6 Payment Gateway & Financial Routes
Route::get('/registration/payment/{reference}', [PaymentCheckoutController::class, 'show'])->name('payments.checkout');
Route::post('/registration/payment/{reference}/pay', [PaymentCheckoutController::class, 'initiate'])->name('payments.initiate');
Route::get('/registration/payment/{reference}/return', [PaymentCheckoutController::class, 'handleReturn'])->name('payments.return');
Route::get('/receipt/{number}/download', [PaymentCheckoutController::class, 'downloadReceipt'])->name('receipts.download');
Route::post('/payments/billplz/callback', [PaymentWebhookController::class, 'handleBillplz'])->name('payments.billplz.callback');
Route::post('/payments/stripe/webhook', [PaymentWebhookController::class, 'handleStripe'])->name('payments.stripe.webhook');
Route::get('/registration/payment/{reference}/cancel', [PaymentCheckoutController::class, 'cancel'])->name('payments.cancel');

// Phase 7 Digital Certificates & Course Evaluation Routes
Route::get('/verify-certificate/{verificationToken}', [CertificateVerificationController::class, 'verify'])->name('certificates.verify');
Route::get('/my-certificates', [ParticipantCertificateController::class, 'index'])->name('certificates.my');
Route::post('/my-certificates/request', [ParticipantCertificateController::class, 'requestLookup'])->name('certificates.my.request');
Route::get('/my-certificates/verify', [ParticipantCertificateController::class, 'verifyEmail'])
    ->middleware('throttle:10,1,certificates-verify')->name('certificates.my.verify');
Route::post('/my-certificates/clear', [ParticipantCertificateController::class, 'clearSession'])->name('certificates.my.clear');
Route::get('/certificates/{number}/download', [ParticipantCertificateController::class, 'download'])->name('certificates.download');

Route::get('/training-feedback/{token}', [CourseFeedbackController::class, 'show'])->name('evaluations.feedback');
Route::post('/training-feedback/{token}', [CourseFeedbackController::class, 'submit'])->name('evaluations.submit');

Route::get('/trainings/{slug}/registration-coming-soon', [TrainingController::class, 'comingSoon'])->name('trainings.registration-coming-soon');
Route::get('/trainings/{slug}', [TrainingController::class, 'show'])->name('trainings.show');
Route::get('/training-preview/{training}', [TrainingController::class, 'preview'])
    ->middleware(['auth', 'can:update,training'])->name('trainings.preview');
Route::get('/information/{page}', [PublicSiteController::class, 'information'])->name('information');

// Company Portal Authentication & Account Onboarding
Route::prefix('company')->name('company.')->group(function (): void {
    Route::get('/', fn () => redirect()->route('company.dashboard'))->name('index');
    Route::get('/login', [CompanyAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [CompanyAuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [CompanyAuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [CompanyAuthController::class, 'register'])->name('register.submit');
    Route::get('/register/pending', [CompanyAuthController::class, 'showPendingApproval'])->name('register.pending');
    Route::get('/recovery', [CompanyAuthController::class, 'showRecovery'])->name('recovery');
    Route::post('/recovery', [CompanyAuthController::class, 'submitRecovery'])->name('recovery.submit');
    Route::post('/logout', [CompanyAuthController::class, 'logout'])->name('logout');

    // MFA Challenge (authenticated on company guard, pre-MFA completion)
    Route::middleware('company.auth:mfa')->group(function (): void {
        Route::get('/mfa-challenge', [CompanyMfaController::class, 'showChallenge'])->name('mfa.challenge');
        Route::post('/mfa-challenge', [CompanyMfaController::class, 'verifyChallenge'])->name('mfa.verify');
    });

    // Authenticated & Approved Company Portal Workspace
    Route::middleware('company.auth:verified')->group(function (): void {
        Route::get('/dashboard', [CompanyDashboardController::class, 'index'])->name('dashboard');

        // Employee Management
        Route::get('/employees', [CompanyEmployeeController::class, 'index'])->name('employees.index');
        Route::get('/employees/former', [CompanyEmployeeController::class, 'former'])->name('employees.former');
        Route::get('/employees/create', [CompanyEmployeeController::class, 'create'])
            ->middleware('company.ability:manage_employees')->name('employees.create');
        Route::post('/employees', [CompanyEmployeeController::class, 'store'])
            ->middleware('company.ability:manage_employees')->name('employees.store');
        Route::post('/employees/import-csv', [CompanyEmployeeController::class, 'importCsv'])
            ->middleware('company.ability:manage_employees')->name('employees.import-csv');
        Route::get('/employees/{employee}', [CompanyEmployeeController::class, 'show'])->name('employees.show');
        Route::get('/employees/{employee}/edit', [CompanyEmployeeController::class, 'edit'])
            ->middleware('company.ability:manage_employees')->name('employees.edit');
        Route::put('/employees/{employee}', [CompanyEmployeeController::class, 'update'])
            ->middleware('company.ability:manage_employees')->name('employees.update');
        Route::delete('/employees/{employee}', [CompanyEmployeeController::class, 'destroy'])
            ->middleware('company.ability:manage_employees')->name('employees.destroy');
        Route::post('/employees/{employee}/restore', [CompanyEmployeeController::class, 'restore'])
            ->middleware('company.ability:manage_coordinators')->name('employees.restore');
        Route::get('/employees/{employee}/certificates/download', [CompanyEmployeeController::class, 'downloadCertificates'])
            ->middleware('company.ability:download_certificates')->name('employees.certificates.download');

        // Training Management
        Route::get('/registrations/{reference}/payment', [CompanyTrainingController::class, 'payment'])
            ->name('registrations.payment');
        Route::post('/registrations/{reference}/payment', [CompanyTrainingController::class, 'checkout'])
            ->middleware('throttle:5,1,company-checkout')->name('registrations.checkout');
        Route::get('/approvals', [CompanyTrainingController::class, 'approvals'])->name('registrations.approvals');
        Route::post('/registrations/{reference}/decision', [CompanyTrainingController::class, 'decide'])
            ->middleware('throttle:10,1,company-decision')->name('registrations.decision');
        Route::get('/registrations/{reference}/invoice', [CompanyTrainingController::class, 'invoice'])
            ->name('registrations.invoice');
        Route::get('/registrations/{reference}/receipt', [CompanyTrainingController::class, 'receipt'])
            ->name('registrations.receipt');
        Route::post('/registrations/{reference}/substitute', [CompanyTrainingController::class, 'substitute'])
            ->middleware(['company.ability:register_training', 'throttle:10,1,company-substitute'])->name('registrations.substitute');
        Route::post('/registrations/{reference}/participants/{attendee}/withdrawal', [CompanyTrainingController::class, 'requestWithdrawal'])
            ->middleware(['company.ability:register_training', 'throttle:10,1,company-withdrawal'])->name('registrations.withdrawal');
        Route::get('/trainings', [CompanyTrainingController::class, 'index'])->name('trainings.index');
        Route::post('/trainings/{session}/waitlist', [TrainingWaitlistController::class, 'joinCompany'])
            ->middleware(['company.ability:register_training', 'throttle:5,1,waitlist-company'])->name('waitlist.join');
        Route::get('/waitlist/{entry}', [TrainingWaitlistController::class, 'invitation'])
            ->middleware('company.ability:register_training')->name('waitlist.invitation');
        Route::get('/trainings/register', [CompanyTrainingController::class, 'showRegister'])
            ->middleware('company.ability:register_training')->name('trainings.register');
        Route::get('/trainings/{session}/register', [CompanyTrainingController::class, 'showRegister'])
            ->middleware('company.ability:register_training')->name('trainings.register-session');
        Route::post('/trainings/register', [CompanyTrainingController::class, 'storeRegistration'])
            ->middleware('company.ability:register_training')->name('trainings.register.submit');
        Route::get('/registrations/upcoming', [CompanyTrainingController::class, 'upcoming'])->name('registrations.upcoming');
        Route::get('/registrations/history', [CompanyTrainingController::class, 'history'])->name('registrations.history');

        // Certificates
        Route::get('/certificates', [CompanyCertificateController::class, 'index'])->name('certificates.index');
        Route::get('/certificates/downloads', [CompanyCertificateController::class, 'index'])->name('certificates.downloads');
        Route::get('/certificates/{certificate}/download', [CompanyCertificateController::class, 'download'])
            ->middleware('company.ability:download_certificates')->name('certificates.download');
        Route::post('/certificates/download-zip', [CompanyCertificateController::class, 'downloadZip'])
            ->middleware('company.ability:download_certificates')->name('certificates.download-zip');

        // Company Account
        Route::get('/profile', [CompanyAccountController::class, 'profile'])->name('profile');
        Route::put('/profile', [CompanyAccountController::class, 'updateProfile'])
            ->middleware('company.ability:edit_profile')->name('profile.update');
        Route::get('/coordinators', [CompanyAccountController::class, 'coordinators'])
            ->middleware('company.ability:manage_coordinators')->name('coordinators');
        Route::post('/coordinators', [CompanyAccountController::class, 'storeCoordinator'])
            ->middleware('company.ability:manage_coordinators')->name('coordinators.store');
        Route::post('/coordinators/{target}/suspend', [CompanyAccountController::class, 'suspendCoordinator'])
            ->middleware('company.ability:manage_coordinators')->name('coordinators.suspend');
        Route::put('/coordinators/{target}/booking-permissions', [CompanyAccountController::class, 'updateBookingPermissions'])
            ->middleware('company.ability:manage_coordinators')->name('coordinators.booking-permissions');
        Route::get('/settings', [CompanyAccountController::class, 'settings'])->name('settings');
        Route::put('/settings/password', [CompanyAccountController::class, 'updatePassword'])->name('settings.password');
        Route::post('/settings/mfa/begin', [CompanyMfaController::class, 'beginSetup'])->name('settings.mfa.begin');
        Route::post('/settings/mfa/confirm', [CompanyMfaController::class, 'confirmSetup'])->name('settings.mfa.confirm');
        Route::post('/settings/mfa/disable', [CompanyMfaController::class, 'disableMfa'])->name('settings.mfa.disable');
    });
});
