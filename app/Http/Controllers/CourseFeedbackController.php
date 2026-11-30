<?php

namespace App\Http\Controllers;

use App\Exceptions\BookingException;
use App\Models\TrainingEvaluation;
use App\Services\CourseEvaluationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CourseFeedbackController extends Controller
{
    /**
     * Show the course evaluation / feedback form.
     */
    public function show(string $token): View
    {
        $evaluation = TrainingEvaluation::query()
            ->with([
                'session.training',
                'session.instructor',
                'session.venue',
                'registrationParticipant.participant',
            ])
            ->where('token', $token)
            ->first();

        if (! $evaluation) {
            abort(404, 'Evaluation link is invalid or has expired.');
        }

        return view('public.course-feedback', [
            'evaluation' => $evaluation,
            'session' => $evaluation->session,
            'training' => $evaluation->session->training,
            'isSubmitted' => $evaluation->isSubmitted(),
        ]);
    }

    /**
     * Submit participant feedback.
     */
    public function submit(Request $request, string $token): RedirectResponse
    {
        $validated = $request->validate([
            'overall_rating' => ['required', 'integer', 'between:1,5'],
            'trainer_rating' => ['required', 'integer', 'between:1,5'],
            'content_rating' => ['required', 'integer', 'between:1,5'],
            'materials_rating' => ['required', 'integer', 'between:1,5'],
            'facilities_rating' => ['required', 'integer', 'between:1,5'],
            'organization_rating' => ['required', 'integer', 'between:1,5'],
            'usefulness_rating' => ['required', 'integer', 'between:1,5'],
            'feedback_text' => ['nullable', 'string', 'max:2000'],
            'suggestions_text' => ['nullable', 'string', 'max:2000'],
            'is_anonymous' => ['nullable', 'boolean'],
        ]);

        try {
            CourseEvaluationService::submit(
                token: $token,
                data: $validated,
                ip: $request->ip(),
                userAgent: $request->userAgent()
            );

            return redirect()
                ->route('evaluations.feedback', ['token' => $token])
                ->with('success', 'Thank you! Your course evaluation has been successfully submitted.');
        } catch (BookingException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
