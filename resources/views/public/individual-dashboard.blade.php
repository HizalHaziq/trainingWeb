<x-public-layout title="My Training" :noindex="true" :local-assets-only="true">
    <div class="page-container max-w-5xl! space-y-8 py-9 sm:py-14">
        <header class="portal-page-heading">
            <h1>My Training</h1>
            <p>Your upcoming sessions and past bookings.</p>
            <div class="mt-4 flex flex-wrap items-center gap-4">
                <a class="btn-primary min-h-12" href="{{ route('trainings.index') }}">Find training</a>
                <form method="POST" action="{{ route('individual.sign-out') }}">
                    @csrf
                    <button type="submit" class="btn-secondary min-h-12">Sign out</button>
                </form>
            </div>
        </header>

        @if(session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        <section aria-labelledby="my-bookings">
            <h2 id="my-bookings" class="mb-4 text-xl font-bold">Bookings and payments</h2>
            <ul class="divide-y divide-[var(--color-rule)] rounded border border-[var(--color-rule)] bg-[var(--color-surface)]">
                @forelse($bookings as $booking)
                    <li class="space-y-2 p-4 sm:p-5">
                        <h3 class="text-lg font-semibold">{{ $booking->session?->training?->title ?? 'Training booking' }}</h3>
                        <p>{{ $booking->reference }} · {{ $booking->statusLabel() }} · {{ $booking->totalFeeLabel() }}</p>
                        @if($booking->session)
                            <p>{{ $booking->session->starts_at->timezone(config('training.display_timezone'))->format('d M Y, H:i') }} MYT</p>
                        @endif
                        <div class="flex flex-wrap items-center gap-x-5">
                            @if($booking->isAwaitingPayment())
                                <a href="{{ route('payments.checkout', $booking->reference) }}" class="inline-flex min-h-11 items-center underline">View payment options</a>
                            @endif
                            @foreach($booking->payments as $payment)
                                <span>{{ str($payment->status->value)->headline() }}{{ $payment->isSandbox() ? ' · Test payment' : '' }}</span>
                                @if($payment->receipt)
                                    <a href="{{ route('receipts.download', $payment->receipt->number) }}" class="inline-flex min-h-11 items-center underline">Download receipt</a>
                                @endif
                            @endforeach
                            @foreach($booking->registrationParticipants as $attendee)
                                @if($attendee->attendance)
                                    <span>Attendance {{ str($attendee->attendance->status->value)->headline() }}</span>
                                @endif
                                @if($attendee->certificate && !$attendee->certificate->revoked_at)
                                    <a href="{{ route('certificates.download', $attendee->certificate->number) }}" class="inline-flex min-h-11 items-center underline">Download certificate</a>
                                @endif
                                @if($attendee->evaluation && !$attendee->evaluation->isSubmitted())
                                    <a href="{{ route('evaluations.feedback', $attendee->evaluation->token) }}" class="inline-flex min-h-11 items-center underline">Give feedback</a>
                                @endif
                            @endforeach
                        </div>
                    </li>
                @empty
                    <li class="p-5">You don’t have any bookings yet.</li>
                @endforelse
            </ul>
            {{ $bookings->links() }}
        </section>

        <section aria-labelledby="individual-profile" class="max-w-md">
            <h2 id="individual-profile" class="mb-3 text-xl font-bold">Profile</h2>
            <p class="mb-3 break-all">{{ $user->email }}</p>
            <form method="POST" action="{{ route('individual.profile') }}" class="grid gap-3">
                @csrf
                @method('PATCH')
                <label for="individual-name" class="form-label">Full name</label>
                <input id="individual-name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name" class="form-input min-h-12">
                @error('name')<p role="alert">{{ $message }}</p>@enderror
                <button type="submit" class="btn-secondary min-h-12 justify-self-start">Save profile</button>
            </form>
        </section>
    </div>
</x-public-layout>
