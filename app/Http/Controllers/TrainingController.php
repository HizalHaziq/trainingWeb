<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogueRequest;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Services\RegistrationAccessService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TrainingController extends Controller
{
    public function index(CatalogueRequest $request): View
    {
        return view('public.catalogue');
    }

    public function show(string $slug): View
    {
        return view('public.training', [
            'training' => Training::published()->withPublicSessions()->with(['images' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])->where('slug', $slug)->firstOrFail(),
            'preview' => false,
        ]);
    }

    public function preview(Training $training): View
    {
        return view('public.training', ['training' => $training->load([
            'category', 'images' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
            'sessions' => fn ($query) => $query->upcoming()->withReservedSeats()->with(['venue', 'instructor' => fn ($query) => $query->publicProfile()])->orderBy('starts_at'),
        ]), 'preview' => true]);
    }

    public function comingSoon(string $slug, Request $request): View
    {
        $training = Training::published()->where('slug', $slug)->firstOrFail();
        $session = null;
        if ($request->filled('session')) {
            abort_unless(is_scalar($request->query('session')) && ctype_digit((string) $request->query('session')), 404);
            $session = $training->sessions()->upcoming()->with('venue')->findOrFail($request->integer('session'));
        }

        return view('public.coming-soon', compact('training', 'session'));
    }

    public function register(string $slug, int|string $session): View
    {
        $training = Training::published()->where('slug', $slug)->firstOrFail();

        abort_unless(is_numeric($session), 404);

        /** @var TrainingSession $trainingSession */
        $trainingSession = $training->sessions()
            ->withReservedSeats()
            ->with(['venue', 'instructor'])
            ->findOrFail((int) $session);

        return view('public.register', [
            'training' => $training,
            'session' => $trainingSession,
        ]);
    }

    public function confirmation(string $reference, Request $request): View|RedirectResponse
    {
        $registration = Registration::where('reference', $reference)->first();

        $fromBooking = $request->session()->get('registration_confirmed_'.$reference) === true;
        if (! $registration || ! ($fromBooking || (auth()->check() && auth()->id() === $registration->user_id) || $request->hasValidSignature())) {
            return redirect()->route('registration.status')->with('error', 'Use your private access details to track your registration.');
        }

        $registration->load([
            'session.training',
            'session.venue',
            'company',
            'payments',
            'registrationParticipants.participant',
        ]);

        $individualTracking = RegistrationAccessService::isIndividual($registration);
        $trackingAvailable = $individualTracking && RegistrationAccessService::isAvailable();
        $accessCode = null;
        if ($fromBooking && $trackingAvailable && $request->isMethod('GET')) {
            $offerExpiresAt = $request->session()->pull('registration_tracking_offer_'.$reference);
            if ($offerExpiresAt > now()->timestamp) {
                $accessCode = RegistrationAccessService::issueForNewBooking($registration);
            }
        }

        return view('public.registration-confirmation', compact('registration', 'accessCode', 'individualTracking', 'trackingAvailable'));
    }
}
