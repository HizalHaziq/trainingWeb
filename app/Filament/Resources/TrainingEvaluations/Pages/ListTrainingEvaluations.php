<?php

namespace App\Filament\Resources\TrainingEvaluations\Pages;

use App\Filament\Resources\TrainingEvaluations\TrainingEvaluationResource;
use App\Support\SafeCsv;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListTrainingEvaluations extends ListRecords
{
    protected static string $resource = TrainingEvaluationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Export Feedback (CSV)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(fn () => $this->exportCsv()),
        ];
    }

    protected function exportCsv(): StreamedResponse
    {
        $records = $this->getFilteredTableQuery()->with(['session.training', 'registrationParticipant.participant'])->get();

        return response()->streamDownload(function () use ($records) {
            $handle = fopen('php://output', 'w');
            SafeCsv::writeRow($handle, [
                'Session / Course',
                'Participant Name',
                'Is Anonymous',
                'Overall Rating',
                'Trainer Rating',
                'Content Rating',
                'Materials Rating',
                'Facilities Rating',
                'Organization Rating',
                'Usefulness Rating',
                'Feedback Text',
                'Suggestions Text',
                'Submitted At',
            ]);

            foreach ($records as $eval) {
                SafeCsv::writeRow($handle, [
                    $eval->session->training->title ?? 'N/A',
                    $eval->is_anonymous ? 'Anonymous' : ($eval->registrationParticipant?->participant?->full_name ?? 'Participant'),
                    $eval->is_anonymous ? 'Yes' : 'No',
                    $eval->overall_rating,
                    $eval->trainer_rating,
                    $eval->content_rating,
                    $eval->materials_rating,
                    $eval->facilities_rating,
                    $eval->organization_rating,
                    $eval->usefulness_rating,
                    $eval->feedback_text,
                    $eval->suggestions_text,
                    $eval->submitted_at?->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, 'course-evaluations-'.date('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
