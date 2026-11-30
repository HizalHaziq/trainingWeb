<?php

namespace App\Http\Controllers;

use App\Models\Training;
use App\Support\Brochures;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrochureController extends Controller
{
    public function show(string $slug): StreamedResponse
    {
        return $this->download(Training::published()->where('slug', $slug)->firstOrFail());
    }

    public function preview(Training $training): StreamedResponse
    {
        return $this->download($training);
    }

    private function download(Training $training): StreamedResponse
    {
        abort_unless(Brochures::exists($training->brochure_path), 404);

        return Storage::disk('local')->download($training->brochure_path, $training->slug.'-brochure.pdf', [
            'Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }
}
