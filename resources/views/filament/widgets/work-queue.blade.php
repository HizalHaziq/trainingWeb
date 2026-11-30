<x-filament-widgets::widget>
    @php
        $summaryLabels = ['Upcoming sessions', 'Participant records'];
        $actionRequiredItems = collect($items)->filter(fn (array $item): bool => $item['count'] > 0 && ! in_array($item['label'], $summaryLabels, true));
    @endphp
    <section aria-labelledby="work-queue-title" class="work-queue">
        <div class="work-queue-tasks !mt-0 !pt-0 !border-t-0 mb-5">
            <div class="work-queue-tasks-header">
                <h2 id="work-queue-title">What needs your attention today</h2>
                <span class="work-queue-tasks-hint">Direct links to pending items for your staff role</span>
            </div>
            <ul>
                @foreach($actionRequiredItems as $item)
                    <li>
                        <a href="{{ $item['url'] }}">
                            <span class="work-task-dot" aria-hidden="true"></span>
                            <span>{{ $item['label'] }}</span>
                            <span class="work-task-count">({{ number_format($item['count']) }})</span>
                        </a>
                    </li>
                @endforeach
                @if(($pendingCoordinatorsCount ?? 0) > 0)
                    <li>
                        <a href="{{ route('filament.admin.resources.companies.index') }}">
                            <span class="work-task-dot" aria-hidden="true"></span>
                            <span>Company coordinator requests awaiting approval</span>
                            <span class="work-task-count">({{ number_format($pendingCoordinatorsCount) }})</span>
                        </a>
                    </li>
                @endif
                @if(($resolutionBookingsCount ?? 0) > 0)
                    <li>
                        <a href="{{ route('filament.admin.resources.registrations.index') }}">
                            <span class="work-task-dot" aria-hidden="true"></span>
                            <span>Bookings flagged for exception resolution</span>
                            <span class="work-task-count">({{ number_format($resolutionBookingsCount) }})</span>
                        </a>
                    </li>
                @endif
                @if($actionRequiredItems->isEmpty() && ($pendingCoordinatorsCount ?? 0) === 0 && ($resolutionBookingsCount ?? 0) === 0 && $scheduleChanges->isEmpty() && $deliveryFailures->isEmpty())
                    <li class="work-task-empty">No pending items in the queues above.</li>
                @endif
            </ul>
        </div>

        @if($scheduleChanges->isNotEmpty() || $deliveryFailures->isNotEmpty())
            <div class="mb-5 grid gap-4 lg:grid-cols-2">
                @if($scheduleChanges->isNotEmpty())
                    <section aria-label="Schedule changes awaiting follow-up" class="rounded-xl border border-[var(--color-rule)] bg-[var(--color-paper-2)] p-4 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-semibold text-[var(--color-ink)]">Schedule changes awaiting follow-up</h3>
                            <span class="work-metric-badge">Training Admin</span>
                        </div>
                        <p class="mt-1 text-xs text-[var(--color-muted)]">Contact affected bookings and record the follow-up outcome on the session.</p>
                        <ul class="mt-3 divide-y divide-[var(--color-rule)]">
                            @foreach($scheduleChanges as $change)
                                @php
                                    $affectedCount = count($change->metadata['affected_registration_ids'] ?? []);
                                    $programmeTitle = $scheduleSessionTitles[$change->subject_id] ?? ('Session #'.$change->subject_id);
                                @endphp
                                <li class="py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <div>
                                        <a class="font-semibold underline text-[var(--color-ink)]" href="{{ \App\Filament\Resources\TrainingSessions\TrainingSessionResource::getUrl('view', ['record' => $change->subject_id]) }}">
                                            {{ $programmeTitle }} (Session #{{ $change->subject_id }} · change #{{ $change->id }})
                                        </a>
                                        <span class="block text-[var(--color-muted)]">{{ $affectedCount }} booking(s) affected · {{ $change->metadata['reason'] ?? 'Schedule updated' }}</span>
                                    </div>
                                    <span class="tabular-nums text-[var(--color-muted)]">{{ $change->created_at->timezone(config('training.display_timezone'))->format('d M Y H:i') }} MYT</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if($deliveryFailures->isNotEmpty())
                    <section aria-label="Mail delivery failures" class="rounded-xl border border-[var(--color-rule)] bg-[var(--color-paper-2)] p-4 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-semibold text-[var(--color-ink)]">Recent mail delivery &amp; outbox alerts</h3>
                            <span class="work-metric-badge">Super Admin</span>
                        </div>
                        <p class="mt-1 text-xs text-[var(--color-muted)]">MIROS IT can investigate these outbox records. The scheduler retries eligible failures and stale pending items.</p>
                        <ul class="mt-3 divide-y divide-[var(--color-rule)]">
                            @foreach($deliveryFailures as $failure)
                                <li class="py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="font-medium text-[var(--color-ink)]">
                                        #{{ $failure->id }} · {{ str($failure->notification_type)->replace('_', ' ')->title() }}
                                        <span class="text-[var(--color-muted)]">({{ $failure->status ?? 'failed' }} · {{ $failure->attempts }} attempt(s))</span>
                                    </span>
                                    <span class="tabular-nums text-[var(--color-muted)]">{{ $failure->updated_at->timezone(config('training.display_timezone'))->format('d M Y H:i') }} MYT</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        @endif

        <div class="work-queue-heading pt-4 border-t border-[var(--color-rule)]">
            <div>
                <h3 class="text-base font-semibold text-[var(--color-ink)]">Operational overview</h3>
                <p>Click any card below to open the corresponding records.</p>
            </div>
        </div>

        <ul class="work-queue-counts">
            @foreach($items as $item)
                @php
                    $isActionable = ! in_array($item['label'], $summaryLabels, true);
                    $needsAttention = $isActionable && $item['count'] > 0;
                @endphp
                <li @class(['work-metric-card', 'work-metric-attention' => $needsAttention])>
                    <div class="work-metric-top">
                        <h3 class="work-metric-title"><a href="{{ $item['url'] }}">{{ $item['label'] }}</a></h3>
                        @if($needsAttention)
                            <span class="work-metric-badge">Action required</span>
                        @endif
                    </div>
                    <p class="work-count">{{ number_format($item['count']) }}</p>
                    <p class="work-description">{{ $item['description'] }}</p>
                </li>
            @endforeach
        </ul>
    </section>
</x-filament-widgets::widget>
