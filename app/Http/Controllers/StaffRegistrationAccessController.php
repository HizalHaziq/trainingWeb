<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use App\Services\RegistrationAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StaffRegistrationAccessController extends Controller
{
    public function show(Registration $registration): Response
    {
        $available = RegistrationAccessService::isAvailable();
        $credential = $available ? $registration->accessCredential : null;

        return response()->view('filament.registration-tracking-access', compact('registration', 'available', 'credential'));
    }

    public function update(Request $request, Registration $registration): RedirectResponse|Response
    {
        abort_unless(RegistrationAccessService::isAvailable(), 503, 'Registration tracking is pending database activation.');

        $data = $request->validate([
            'operation' => ['required', 'in:issue,revoke'],
            'revision' => ['present', 'nullable', 'uuid'],
            'case_reference' => ['required', 'regex:/\A[A-Za-z0-9][A-Za-z0-9_-]{2,63}\z/', 'not_regex:/\A(?:[0-9a-f]{8}(?:-[0-9a-f]{8}){5}|[0-9a-f]{48})\z/i'],
            'identity_verified' => ['accepted_if:operation,issue'],
        ]);

        $code = RegistrationAccessService::manage(
            $registration,
            $request->user(),
            $data['revision'],
            $data['case_reference'],
            $data['operation'] === 'revoke',
        );

        if ($code === null) {
            return redirect()->route('staff.registration-tracking.show', $registration)
                ->with('status', 'The private access code was revoked.');
        }

        return response()->view('filament.registration-tracking-access', [
            'registration' => $registration,
            'available' => true,
            'accessCode' => $code,
        ], 201);
    }
}
