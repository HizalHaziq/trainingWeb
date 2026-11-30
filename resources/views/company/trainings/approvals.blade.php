<x-company-layout title="Booking approvals" :coordinator="$coordinator" :company="$company">
    <ul class="max-w-3xl divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white dark:divide-slate-700 dark:border-slate-700 dark:bg-slate-900">
        @forelse($bookings as $booking)
            <li class="flex flex-wrap items-center justify-between gap-4 p-4 sm:p-5">
                <div>
                    <h2 class="font-semibold">{{ $booking->session->training->title }}</h2>
                    <p class="mt-1 text-sm">{{ $booking->reference }} · {{ $booking->seat_count }} participant(s) · {{ $booking->totalFeeLabel() }}</p>
                    <p class="mt-1 text-sm">Submitted by {{ $booking->user?->name }} · Hold ends {{ $booking->reservation_expires_at->timezone(config('training.display_timezone'))->format('d M Y, H:i') }} MYT</p>
                </div>
                <a href="{{ route('company.registrations.payment', $booking->reference) }}" class="inline-flex min-h-11 items-center font-semibold underline">Review booking</a>
            </li>
        @empty
            <li class="p-5">There are no company bookings awaiting approval.</li>
        @endforelse
    </ul>
    {{ $bookings->links() }}
</x-company-layout>
