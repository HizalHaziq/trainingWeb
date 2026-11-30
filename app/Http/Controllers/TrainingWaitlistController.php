<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingException;
use App\Models\TrainingSession;
use App\Models\TrainingWaitlistEntry;
use App\Services\CompanyPortalBookingService;
use App\Services\TrainingWaitlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TrainingWaitlistController extends Controller
{
    public function joinIndividual(Request $request, TrainingSession $session): RedirectResponse
    {
        $user = auth('individual')->user();
        if (! $user?->hasIndividualAccess()) {
            return redirect()->route('individual.sign-in')->with('status', 'Sign in to join the session waitlist.');
        }
        abort_unless(TrainingWaitlistEntry::isAvailable(), 503);

        try {
            TrainingWaitlistService::join($session, $user, 1);
        } catch (BookingException $exception) {
            return back()->with('waitlist_error', $exception->getMessage());
        }

        return back()->with('waitlist_status', 'You are on the waitlist for this session.');
    }

    public function joinCompany(Request $request, TrainingSession $session): RedirectResponse
    {
        abort_unless(TrainingWaitlistEntry::isAvailable(), 503);
        $coordinator = $request->attributes->get('company_coordinator');
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:'.CompanyPortalBookingService::participantLimit()]]);

        try {
            TrainingWaitlistService::join($session, $coordinator->user, (int) $data['quantity'], $coordinator);
        } catch (BookingException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', 'Your company is on the waitlist for the requested group.');
    }

    public function invitation(Request $request, TrainingWaitlistEntry $entry): RedirectResponse
    {
        $coordinator = $request->attributes->get('company_coordinator');
        if ($coordinator) {
            abort_unless($entry->company_id === $coordinator->company_id, 404);
        } else {
            $individual = auth('individual')->user();
            if (! $individual?->hasIndividualAccess()) {
                return redirect()->route('individual.sign-in')->with('status', 'Sign in, then reopen your waitlist invitation.');
            }
            abort_unless($entry->company_id === null && $entry->user_id === $individual->id, 404);
        }

        abort_unless($entry->offer_expires_at?->isFuture(), 410, 'This waitlist invitation has expired.');
        if ($coordinator) {
            return redirect()->route('company.trainings.register-session', $entry->training_session_id);
        }

        return redirect()->route('trainings.register', [$entry->session->training->slug, $entry->training_session_id]);
    }
}
