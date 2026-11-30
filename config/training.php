<?php

use App\Enums\StaffRole;

return [
    'pdfinfo_binary' => env('PDFINFO_BINARY', 'pdfinfo'),
    'pdfdetach_binary' => env('PDFDETACH_BINARY', 'pdfdetach'),
    'malware_scanner_binary' => env('MALWARE_SCANNER_BINARY', ''),
    'display_timezone' => 'Asia/Kuala_Lumpur',
    'currency' => 'MYR',
    'demo_site' => (bool) env('SITE_DEMO_MODE', env('APP_ENV') !== 'production'),
    'payment_mode' => env('PAYMENT_MODE', env('APP_ENV') === 'production' ? 'disabled' : 'simulated'),
    'seat_hold_duration_minutes' => (int) env('SEAT_HOLD_DURATION_MINUTES', 15),
    'company_approval_hold_hours' => (int) env('COMPANY_APPROVAL_HOLD_HOURS', 48),
    'company_approval_expiry_from' => env('COMPANY_APPROVAL_EXPIRY_FROM'),
    'max_group_participants' => (int) env('MAX_GROUP_PARTICIPANTS', 10),
    'max_company_bulk_participants' => (int) env('MAX_COMPANY_BULK_PARTICIPANTS', 20),
    'employee_substitution_enabled' => (bool) env('TRAINING_ALLOW_EMPLOYEE_SUBSTITUTION', false),
    'employee_substitution_cutoff_hours' => (int) env('TRAINING_EMPLOYEE_SUBSTITUTION_CUTOFF_HOURS', 48),
    'verification_token_lifetime_minutes' => (int) env('VERIFICATION_TOKEN_LIFETIME_MINUTES', 30),
    'role_permissions' => [
        StaffRole::SuperAdministrator->value => [
            'admin.access', 'dashboard.view', 'staff.manage', 'audit.view', 'settings.manage',
            'trainings.view', 'trainings.manage', 'categories.view', 'categories.manage',
            'sessions.view', 'sessions.manage', 'venues.view', 'venues.manage',
            'instructors.view', 'instructors.manage', 'banners.view', 'banners.manage',
            'registrations.view', 'registrations.manage', 'participants.view', 'participants.manage',
            'companies.view', 'companies.manage',
            'certificates.view', 'certificates.manage', 'payments.view', 'payments.reconcile',
            'refunds.manage', 'reports.export',
        ],
        StaffRole::TrainingAdministrator->value => [
            'admin.access', 'dashboard.view', 'trainings.view', 'trainings.manage',
            'categories.view', 'categories.manage', 'sessions.view', 'sessions.manage',
            'venues.view', 'venues.manage', 'instructors.view', 'instructors.manage',
            'banners.view', 'banners.manage',
            'certificates.view', 'certificates.manage',
        ],
        StaffRole::RegistrationStaff->value => [
            'admin.access', 'dashboard.view', 'trainings.view', 'sessions.view',
            'registrations.view', 'registrations.manage', 'participants.view', 'participants.manage',
            'companies.view', 'companies.manage', 'reports.export',
        ],
        StaffRole::FinanceStaff->value => [
            'admin.access', 'dashboard.view', 'payments.view', 'payments.reconcile',
            'refunds.manage', 'reports.export',
        ],
        StaffRole::Participant->value => [],
    ],
];
