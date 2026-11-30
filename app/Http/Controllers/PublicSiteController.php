<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Training;
use App\Models\TrainingCategory;
use App\Models\TrainingSession;
use Illuminate\Contracts\View\View;

class PublicSiteController extends Controller
{
    public function home(): View
    {
        return view('public.home', [
            'banners' => Banner::visible()->with('training')->orderBy('sort_order')->orderBy('id')->get(),
            'featured' => Training::published()->where('is_featured', true)->withPublicSessions()->latest('published_at')->limit(3)->get(),
            'categories' => TrainingCategory::query()->where('is_active', true)
                ->withCount(['trainings' => fn ($query) => $query->published()])
                ->having('trainings_count', '>', 0)->orderBy('sort_order')->orderBy('name')->get(),
            'sessions' => TrainingSession::upcoming()->whereHas('training', fn ($query) => $query->published())
                ->withReservedSeats()->with(['training.category', 'venue'])->orderBy('starts_at')->limit(4)->get(),
        ]);
    }

    public function information(string $page): View
    {
        abort_unless(in_array($page, ['privacy', 'terms'], true), 404);

        return view('public.information', ['page' => $page]);
    }
}
