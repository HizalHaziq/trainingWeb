<?php

namespace App\Livewire;

use App\Http\Requests\CatalogueRequest;
use App\Models\Training;
use App\Models\TrainingCategory;
use App\Models\Venue;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class TrainingCatalogue extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $location = '';

    #[Url(except: 'upcoming')]
    public string $sort = 'upcoming';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'category', 'location', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'category', 'location', 'sort');
        $this->resetPage();
    }

    public function render(): View
    {
        $this->validate([
            'search' => ['string', 'max:120'],
            'category' => ['string', 'max:255'],
            'location' => ['string', 'max:255'],
            'sort' => (new CatalogueRequest)->rules()['sort'],
        ]);
        $city = $this->location;
        $upcoming = fn ($query) => $query->upcoming()
            ->when($city, fn ($query) => $query->whereHas('venue', fn ($query) => $query->where('city', $city)));
        $query = Training::published()->withPublicSessions($city)
            ->when(trim($this->search) !== '', fn ($query) => $query->where('title', 'like', '%'.addcslashes(trim($this->search), '\\%_').'%'))
            ->when($this->category, fn ($query) => $query->whereHas('category', fn ($query) => $query->where('slug', $this->category)))
            ->when($city, fn ($query) => $query->whereHas('sessions', $upcoming))
            ->withMin(['sessions as next_session_at' => $upcoming], 'starts_at');

        match ($this->sort) {
            'newest' => $query->orderByDesc('published_at')->orderByDesc('id'),
            'title' => $query->orderBy('title')->orderBy('id'),
            default => $query->orderByRaw('next_session_at IS NULL')->orderBy('next_session_at')->orderBy('title')->orderBy('id'),
        };

        return view('livewire.training-catalogue', [
            'trainings' => $query->paginate(9),
            'categories' => TrainingCategory::query()->where('is_active', true)
                ->whereHas('trainings', fn ($query) => $query->published())->orderBy('sort_order')->orderBy('name')->get(['id', 'slug', 'name']),
            'locations' => Venue::query()->whereHas('sessions', fn ($query) => $query->upcoming()
                ->whereHas('training', fn ($query) => $query->published()))->distinct()->orderBy('city')->pluck('city'),
        ]);
    }
}
