<x-public-layout title="Training feedback" description="Share feedback about your training experience.">
    <div class="mx-auto max-w-3xl py-10 px-4 sm:px-6 lg:px-8">
        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="mb-6 rounded-xl border border-[var(--color-success)] bg-[var(--color-success-soft)] p-4 text-sm text-[var(--color-success)] flex items-start gap-3" role="alert">
                <x-heroicon-o-check-circle class="size-5 shrink-0 text-[var(--color-success)] mt-0.5"/>
                <div>
                    <p class="font-bold">Evaluation Submitted</p>
                    <p class="mt-0.5 text-sm text-[var(--color-success)]">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 rounded-xl border border-[var(--color-error)] bg-[var(--color-error-soft)] p-4 text-sm text-[var(--color-error)] flex items-start gap-3" role="alert">
                <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-[var(--color-error)] mt-0.5"/>
                <div>
                    <p class="font-bold">Notice</p>
                    <p class="mt-0.5 text-sm text-[var(--color-error)]">{{ session('error') }}</p>
                </div>
            </div>
        @endif

        @if($isSubmitted)
            {{-- ALREADY SUBMITTED CARD --}}
            <div class="card-surface p-8 sm:p-12 text-center">
                <div class="mx-auto grid size-16 place-items-center rounded-2xl bg-[var(--color-success-soft)] text-[var(--color-success)] border border-[var(--color-success)]">
                    <x-heroicon-o-check-badge class="size-8" />
                </div>
                <h1 class="mt-6 text-2xl font-bold tracking-tight text-[var(--color-ink)]">Thank you for your feedback</h1>
                <p class="mt-2 text-sm text-[var(--color-muted)] max-w-lg mx-auto leading-relaxed">
                    Your evaluation for <strong class="text-[var(--color-ink)]">{{ $training->title }}</strong> was successfully recorded on 
                    {{ $evaluation->submitted_at?->format('d F Y, g:i A') ?? 'recently' }}.
                </p>
                <div class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-[var(--color-success-soft)] px-3 py-1 text-sm font-semibold text-[var(--color-success)]">
                    Average Score: {{ $evaluation->averageRating() }} / 5.0
                </div>

                <div class="mt-8 pt-6 border-t border-[var(--color-rule)] flex flex-wrap justify-center gap-4">
                    <a href="{{ route('certificates.my') }}" class="btn-primary text-sm">
                        My Certificates
                    </a>
                    <a href="{{ route('trainings.index') }}" class="btn-secondary text-sm">
                        Explore training programmes
                    </a>
                </div>
            </div>
        @else
            {{-- EVALUATION SUBMISSION FORM --}}
            <div class="card-surface p-6 sm:p-10">
                <div class="border-b border-[var(--color-rule)] pb-6">
                    <h1 class="mt-2 text-2xl sm:text-3xl font-bold tracking-tight text-[var(--color-ink)]">Tell us about your training</h1>
                    <p class="mt-1 text-sm text-[var(--color-muted)]">
                        Programme: <strong class="text-[var(--color-ink)]">{{ $training->title }}</strong> &bull;
                        Instructor: <strong class="text-[var(--color-ink)]">{{ $session->instructor?->name ?? 'Lead Trainer' }}</strong>
                    </p>
                </div>

                <form method="POST" action="{{ route('evaluations.submit', ['token' => $evaluation->token]) }}" class="mt-8 space-y-8" x-data="{
                    overall: {{ old('overall_rating', 5) }},
                    trainer: {{ old('trainer_rating', 5) }},
                    content: {{ old('content_rating', 5) }},
                    materials: {{ old('materials_rating', 5) }},
                    facilities: {{ old('facilities_rating', 5) }},
                    organization: {{ old('organization_rating', 5) }},
                    usefulness: {{ old('usefulness_rating', 5) }}
                }">
                    @csrf
                    @if($errors->any())
                        <div class="validation-summary" role="alert"><p class="font-bold">Please check your feedback:</p><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
                    @endif
                    <p class="text-sm text-[var(--color-muted)]">Rate each area from 1 (poor) to 5 (excellent). You can change a rating before you submit.</p>
                    <div class="space-y-6">
                        {{-- Helper macro for rating category --}}
                        @php
                            $ratingCategories = [
                                ['field' => 'overall', 'input' => 'overall_rating', 'title' => 'Overall Course Experience', 'desc' => 'Overall quality, pacing, and satisfaction with the course.'],
                                ['field' => 'trainer', 'input' => 'trainer_rating', 'title' => 'Trainer / Instructor Quality', 'desc' => 'Domain mastery, clarity of explanations, and engagement.'],
                                ['field' => 'content', 'input' => 'content_rating', 'title' => 'Course Content & Syllabus', 'desc' => 'Depth, structure, and relevance of curriculum.'],
                                ['field' => 'materials', 'input' => 'materials_rating', 'title' => 'Training Materials & Exercises', 'desc' => 'Usefulness of slides, documentation, and hands-on exercises.'],
                                ['field' => 'facilities', 'input' => 'facilities_rating', 'title' => 'Facilities & Platform', 'desc' => 'Venue comfort, technology platform, or virtual tools.'],
                                ['field' => 'organization', 'input' => 'organization_rating', 'title' => 'Coordination & Communication', 'desc' => 'Pre-course coordination, responsiveness, and scheduling.'],
                                ['field' => 'usefulness', 'input' => 'usefulness_rating', 'title' => 'Practical Impact & Relevance', 'desc' => 'Direct applicability to your work and professional development.'],
                            ];
                        @endphp

                        @foreach($ratingCategories as $cat)
                            <div role="group" aria-labelledby="rating-{{ $cat['field'] }}-title" class="border-b border-[var(--color-rule)] py-5">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        <h2 id="rating-{{ $cat['field'] }}-title" class="text-sm font-bold text-[var(--color-ink)]">{{ $cat['title'] }}</h2>
                                        <p class="text-sm text-[var(--color-muted)] mt-0.5">{{ $cat['desc'] }}</p>
                                    </div>

                                    <div class="flex items-center gap-1.5 self-start sm:self-auto">
                                        <input type="hidden" name="{{ $cat['input'] }}" :value="{{ $cat['field'] }}">
                                        @for($star = 1; $star <= 5; $star++)
                                            <button
                                                type="button"
                                                @click="{{ $cat['field'] }} = {{ $star }}"
                                                class="grid size-11 place-items-center rounded-lg border text-sm font-bold transition-colors"
                                                :class="{{ $cat['field'] }} >= {{ $star }} ? 'bg-[var(--color-accent)] text-[var(--color-accent-ink)] border-[var(--color-accent)]' : 'bg-[var(--color-surface)] text-[var(--color-muted)] border-[var(--color-rule)] hover:border-[var(--color-accent)]'"
                                                aria-label="{{ $cat['title'] }}: rating {{ $star }} of 5"
                                                :aria-pressed="{{ $cat['field'] }} === {{ $star }}"
                                            >
                                                {{ $star }}
                                            </button>
                                        @endfor
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Written Qualitative Feedback --}}
                    <div class="space-y-5 pt-4 border-t border-[var(--color-rule)]">
                        <div>
                            <label for="feedback_text" class="public-label">What worked well? (optional)</label>
                            <p class="text-sm text-[var(--color-muted)] mb-1.5">What did you find most valuable about this course and the trainer's approach?</p>
                            <textarea
                                id="feedback_text"
                                name="feedback_text"
                                rows="3"
                                class="public-input resize-y"
                                placeholder="Share what worked particularly well…"
                                @error('feedback_text') aria-invalid="true" aria-describedby="feedback-text-error" @enderror
                            >{{ old('feedback_text') }}</textarea>
                            @error('feedback_text')
                                <p id="feedback-text-error" class="mt-1 text-sm text-[var(--color-error)]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="suggestions_text" class="public-label">What could be improved? (optional)</label>
                            <p class="text-sm text-[var(--color-muted)] mb-1.5">How could we improve future sessions of this course?</p>
                            <textarea
                                id="suggestions_text"
                                name="suggestions_text"
                                rows="3"
                                class="public-input resize-y"
                                placeholder="Suggestions about topics, timing or materials…"
                                @error('suggestions_text') aria-invalid="true" aria-describedby="suggestions-text-error" @enderror
                            >{{ old('suggestions_text') }}</textarea>
                            @error('suggestions_text')
                                <p id="suggestions-text-error" class="mt-1 text-sm text-[var(--color-error)]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="rounded-xl border border-[var(--color-rule)] bg-[var(--color-paper-2)]/50 p-4 flex items-start gap-3">
                            <input
                                type="checkbox"
                                id="is_anonymous"
                                name="is_anonymous"
                                value="1"
                                class="mt-0.5 size-4 rounded border-[var(--color-rule)] text-[var(--color-accent)] focus:ring-[var(--color-accent)]/20"
                                {{ old('is_anonymous') ? 'checked' : '' }}
                            />
                            <div>
                                <label for="is_anonymous" class="text-sm font-bold text-[var(--color-ink)] cursor-pointer">Submit anonymously</label>
                                <p class="text-sm text-[var(--color-muted)]">Your responses will not show your name to trainers or in course reports.</p>
                            </div>
                        </div>
                    </div>

                    <div class="pt-6 border-t border-[var(--color-rule)] flex items-center justify-between gap-4">
                        <a href="{{ route('home') }}" class="btn-secondary text-sm">
                            Cancel
                        </a>
                        <button type="submit" class="button-primary text-sm px-6 py-2.5">
                            Submit feedback
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-public-layout>

