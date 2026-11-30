<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\RegistrationParticipant;
use App\Models\Training;
use App\Models\TrainingEvaluation;
use App\Models\TrainingSession;
use Illuminate\Support\Str;

class CourseEvaluationService
{
    /**
     * Generate or retrieve an evaluation invitation for a participant.
     */
    public static function getOrCreateEvaluation(RegistrationParticipant $regPart): TrainingEvaluation
    {
        $regPart->loadMissing(['registration.session']);

        return TrainingEvaluation::query()->firstOrCreate(
            ['registration_participant_id' => $regPart->id],
            [
                'token' => Str::random(40),
                'training_session_id' => $regPart->registration->training_session_id,
                'overall_rating' => 5,
                'trainer_rating' => 5,
                'content_rating' => 5,
                'materials_rating' => 5,
                'facilities_rating' => 5,
                'organization_rating' => 5,
                'usefulness_rating' => 5,
            ]
        );
    }

    /**
     * Submit an evaluation form.
     *
     * @throws BookingException
     */
    public static function submit(
        string $token,
        array $data,
        ?string $ip = null,
        ?string $userAgent = null
    ): TrainingEvaluation {
        $evaluation = TrainingEvaluation::query()
            ->where('token', $token)
            ->first();

        if (! $evaluation) {
            throw new BookingException('The feedback invitation link is invalid or expired.');
        }

        if ($evaluation->submitted_at !== null) {
            throw new BookingException('Feedback for this course has already been submitted. Thank you for your participation.');
        }

        $evaluation->update([
            'overall_rating' => max(1, min(5, (int) ($data['overall_rating'] ?? 5))),
            'trainer_rating' => max(1, min(5, (int) ($data['trainer_rating'] ?? 5))),
            'content_rating' => max(1, min(5, (int) ($data['content_rating'] ?? 5))),
            'materials_rating' => max(1, min(5, (int) ($data['materials_rating'] ?? 5))),
            'facilities_rating' => max(1, min(5, (int) ($data['facilities_rating'] ?? 5))),
            'organization_rating' => max(1, min(5, (int) ($data['organization_rating'] ?? 5))),
            'usefulness_rating' => max(1, min(5, (int) ($data['usefulness_rating'] ?? 5))),
            'feedback_text' => ! empty($data['feedback_text']) ? trim($data['feedback_text']) : null,
            'suggestions_text' => ! empty($data['suggestions_text']) ? trim($data['suggestions_text']) : null,
            'is_anonymous' => ! empty($data['is_anonymous']),
            'submitted_at' => now(),
            'ip_address' => $ip,
            'user_agent' => $userAgent ? Str::limit($userAgent, 500) : null,
        ]);

        // Trigger re-evaluation of certificate eligibility now that evaluation is submitted
        $evaluation->loadMissing(['registrationParticipant']);
        if ($evaluation->registrationParticipant) {
            CertificateEligibilityService::syncCompletionRecord($evaluation->registrationParticipant);
        }

        return $evaluation;
    }

    /**
     * Aggregate evaluation metrics for a specific training session.
     */
    public static function getSessionAnalytics(TrainingSession $session): array
    {
        $evaluations = TrainingEvaluation::query()
            ->where('training_session_id', $session->id)
            ->whereNotNull('submitted_at')
            ->get();

        $totalResponses = $evaluations->count();
        $totalAttendees = $session->confirmedParticipantsCount();
        $responseRate = $totalAttendees > 0 ? round(($totalResponses / $totalAttendees) * 100, 1) : 0.0;

        if ($totalResponses === 0) {
            return [
                'total_responses' => 0,
                'total_attendees' => $totalAttendees,
                'response_rate' => 0.0,
                'average_overall' => 0.0,
                'average_trainer' => 0.0,
                'average_content' => 0.0,
                'average_materials' => 0.0,
                'average_facilities' => 0.0,
                'average_organization' => 0.0,
                'average_usefulness' => 0.0,
                'nps_score' => null,
            ];
        }

        return [
            'total_responses' => $totalResponses,
            'total_attendees' => $totalAttendees,
            'response_rate' => $responseRate,
            'average_overall' => round($evaluations->avg('overall_rating'), 2),
            'average_trainer' => round($evaluations->avg('trainer_rating'), 2),
            'average_content' => round($evaluations->avg('content_rating'), 2),
            'average_materials' => round($evaluations->avg('materials_rating'), 2),
            'average_facilities' => round($evaluations->avg('facilities_rating'), 2),
            'average_organization' => round($evaluations->avg('organization_rating'), 2),
            'average_usefulness' => round($evaluations->avg('usefulness_rating'), 2),
        ];
    }
}
