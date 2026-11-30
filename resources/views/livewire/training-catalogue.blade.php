<div>
    <form method="get" action="{{ route('trainings.index') }}" wire:submit="$refresh" class="catalogue-filters" aria-label="Filter training programmes">
        <div class="filter-heading"><h2>Find a training programme</h2><button type="button" wire:click="clearFilters" class="text-link min-h-11">Reset all filters</button></div>
        <div class="filter-fields">
            <div><label for="catalogue-search" class="form-label">Course name or topic</label><input id="catalogue-search" name="q" type="search" wire:model.live.debounce.350ms="search" maxlength="120" placeholder="Search programme name or topic" class="form-input" @error('search') aria-invalid="true" aria-describedby="search-error" @enderror>@error('search')<p id="search-error" class="field-error">{{ $message }}</p>@enderror</div>
            <div><label for="category-filter" class="form-label">Category</label><select id="category-filter" name="category" wire:model.live="category" class="form-input" @error('category') aria-invalid="true" aria-describedby="category-filter-error" @enderror><option value="">All categories</option>@foreach($categories as $option)<option value="{{ $option->slug }}">{{ $option->name }}</option>@endforeach</select>@error('category')<p id="category-filter-error" class="field-error">{{ $message }}</p>@enderror</div>
            <div><label for="location-filter" class="form-label">Location</label><select id="location-filter" name="location" wire:model.live="location" class="form-input" @error('location') aria-invalid="true" aria-describedby="location-filter-error" @enderror><option value="">All locations</option>@foreach($locations as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach</select>@error('location')<p id="location-filter-error" class="field-error">{{ $message }}</p>@enderror</div>
            <button type="submit" class="btn-primary">Search programmes</button>
        </div>
    </form>
    <div class="catalogue-results-heading">
        <p aria-live="polite">@if($trainings->total())Showing <strong class="tabular-nums">{{ $trainings->firstItem() }}–{{ $trainings->lastItem() }}</strong> of <strong>{{ $trainings->total() }}</strong> programmes @else 0 programmes found @endif</p>
        <div class="catalogue-sort"><label for="sort-filter" class="form-label">Sort by</label><select id="sort-filter" name="sort" wire:model.live="sort" class="form-input" @error('sort') aria-invalid="true" aria-describedby="sort-filter-error" @enderror><option value="upcoming">Upcoming sessions</option><option value="newest">Newest programmes</option><option value="title">Programme title</option></select></div>
    </div>
    @error('sort')<p id="sort-filter-error" class="field-error">{{ $message }}</p>@enderror
    <div wire:loading.flex class="mb-4 hidden items-center gap-2 text-[var(--color-accent)]" role="status">Updating programmes…</div>
    <div wire:loading.class="opacity-60" class="course-grid">
        @forelse($trainings as $training)<x-training-card :training="$training" wire:key="training-{{ $training->id }}"/>
        @empty<div class="catalogue-empty"><h2>No programmes found</h2><p class="mt-3">Try another programme name, choose a different category or clear your filters. Published programmes will appear here when available.</p><button type="button" wire:click="clearFilters" class="btn-primary mt-5">Clear filters</button></div>@endforelse
    </div>
    <div class="mt-8">{{ $trainings->onEachSide(1)->links() }}</div>
    <p class="mt-6 text-sm text-[var(--color-muted)]">Fees are in Malaysian Ringgit (MYR). Choose a course to review its dates, availability and entry requirements.</p>
</div>
