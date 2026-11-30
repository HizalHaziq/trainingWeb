<?php

namespace App\Http\Controllers\CompanyPortal;

use App\Enums\CompanyCoordinatorRole;
use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateCompanyCoordinator;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Models\Registration;
use App\Services\CompanyAccountService;
use App\Services\TotpService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CompanyAccountController extends Controller
{
    public function profile(Request $request): View
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');

        return view('company.account.profile', [
            'coordinator' => $coordinator,
            'company' => $coordinator->company,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        /** @var Company $company */
        $company = $coordinator->company;

        $validated = $request->validate([
            'contact_person' => ['required', 'string', 'min:2', 'max:255'],
            'billing_email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'min:7', 'max:32'],
            'billing_address' => ['nullable', 'string', 'max:1000'],
        ]);

        // Legal name & SSM registration number remain staff-governed so companies cannot rename themselves into another verified entity.
        $company->update($validated);

        AuditLog::create([
            'user_id' => $coordinator->user_id,
            'event' => 'company_portal.profile_updated',
            'subject_type' => Company::class,
            'subject_id' => $company->id,
            'metadata' => [
                'contact_person' => $validated['contact_person'],
                'billing_email' => $validated['billing_email'],
            ],
        ]);

        return redirect()->route('company.profile')
            ->with('status', 'Company contact details have been updated. Historical registrations and certificates retain their original snapshot records.');
    }

    public function coordinators(Request $request): View
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        $company = $coordinator->company;

        $coordinators = $company->coordinators()
            ->with(['user', 'verifiedByUser'])
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get();

        return view('company.account.coordinators', [
            'coordinator' => $coordinator,
            'company' => $company,
            'coordinators' => $coordinators,
        ]);
    }

    public function storeCoordinator(Request $request): RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'position' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['nullable', 'string', 'max:32'],
            'role' => ['required', 'in:'.implode(',', [
                CompanyCoordinatorRole::Coordinator->value,
                CompanyCoordinatorRole::CertificateViewer->value,
            ])],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        try {
            CompanyAccountService::addCoordinator(
                company: $coordinator->company,
                data: $validated,
                actor: $coordinator->user,
                staffApproved: false,
            );
        } catch (BookingException $exception) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => $exception->getMessage()]);
        }

        return redirect()->route('company.coordinators')
            ->with('status', 'Coordinator request submitted. An authorized MIROS officer will verify and approve the new coordinator before they can sign in.');
    }

    public function updateBookingPermissions(Request $request, CompanyCoordinator $target): RedirectResponse
    {
        $coordinator = $request->attributes->get('company_coordinator');
        abort_unless(Registration::supportsCompanyApproval(), 503);
        abort_unless($target->company_id === $coordinator->company_id, 404);
        $request->validate([
            'approve' => ['sometimes', 'accepted'],
            'billing' => ['sometimes', 'accepted'],
            'self_approve' => ['sometimes', 'accepted'],
        ]);

        DB::transaction(function () use ($request, $coordinator, $target): void {
            $manager = CompanyCoordinator::activeForActor($coordinator->user, $coordinator->company_id);
            abort_unless($manager?->role->canManageCoordinators(), 403);
            $member = CompanyCoordinator::where('company_id', $manager->company_id)
                ->approved()->whereKey($target->id)->lockForUpdate()->firstOrFail();
            $approve = $request->boolean('approve') || $member->role->canManageCoordinators();
            $permissions = [
                'approve' => $approve,
                'billing' => $request->boolean('billing') || $member->role->canManageCoordinators(),
                'self_approve' => $approve && $request->boolean('self_approve'),
            ];
            $member->update(['booking_permissions' => $permissions]);

            AuditLog::create([
                'user_id' => $manager->user_id,
                'event' => 'company_portal.booking_permissions_updated',
                'subject_type' => CompanyCoordinator::class,
                'subject_id' => $member->id,
                'metadata' => $permissions,
            ]);
        }, 5);

        return back()->with('status', 'Booking permissions updated.');
    }

    public function suspendCoordinator(Request $request, CompanyCoordinator $target): RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');

        abort_unless((int) $target->company_id === (int) $coordinator->company_id, 403);

        if ((int) $target->id === (int) $coordinator->id) {
            return back()->with('error', 'You cannot suspend your own active Primary Coordinator account.');
        }

        try {
            CompanyAccountService::suspendCoordinator($target, $coordinator->user, 'Suspended by Primary Coordinator via Company Portal.');
        } catch (BookingException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('company.coordinators')
            ->with('status', 'Coordinator access has been suspended.');
    }

    public function settings(Request $request): View
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        $pendingSecret = (string) $request->session()->get('company_portal_mfa_pending_secret', '');

        $qrDataUri = null;
        if ($pendingSecret !== '' && ! $coordinator->hasMfaEnabled()) {
            $uri = TotpService::provisioningUri($coordinator->user->email, $pendingSecret);
            $qrDataUri = TotpService::qrCodeDataUri($uri);
        }

        return view('company.account.settings', [
            'coordinator' => $coordinator,
            'company' => $coordinator->company,
            'pendingMfaSecret' => $pendingSecret !== '' && ! $coordinator->hasMfaEnabled() ? $pendingSecret : null,
            'pendingMfaQr' => $qrDataUri,
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        if (! Hash::check($validated['current_password'], $coordinator->user->password)) {
            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }

        $revision = DB::transaction(function () use ($coordinator, $validated): int {
            $user = $coordinator->user()->lockForUpdate()->firstOrFail();
            abort_unless(Hash::check($validated['current_password'], $user->password), 409);
            $user->forceFill(['password' => Hash::make($validated['password']), 'remember_token' => Str::random(60)])->save();

            return AuditLog::create([
                'user_id' => $user->id,
                'event' => 'company_account.password_changed',
                'subject_type' => CompanyCoordinator::class,
                'subject_id' => $coordinator->id,
                'metadata' => ['company_id' => $coordinator->company_id],
            ])->id;
        });
        $request->session()->regenerate();
        $request->session()->put(AuthenticateCompanyCoordinator::REVISION_SESSION_KEY, $revision);

        return redirect()->route('company.settings')
            ->with('status', 'Your password has been updated successfully.');
    }
}
