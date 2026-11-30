<?php

namespace App\Enums;

enum TrainingCompletionStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case AwaitingReview = 'awaiting_review';
    case Completed = 'completed';
    case NotCompleted = 'not_completed';
    case FailedAssessment = 'failed_assessment';
    case Exempted = 'exempted';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Not Started',
            self::InProgress => 'In Progress',
            self::AwaitingReview => 'Awaiting Review',
            self::Completed => 'Completed',
            self::NotCompleted => 'Not Completed',
            self::FailedAssessment => 'Failed Assessment',
            self::Exempted => 'Exempted',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NotStarted => 'gray',
            self::InProgress => 'info',
            self::AwaitingReview => 'warning',
            self::Completed => 'success',
            self::NotCompleted => 'danger',
            self::FailedAssessment => 'danger',
            self::Exempted => 'purple',
        };
    }
}
