<?php

namespace App\Filament\Resources\Participants;

use App\Filament\Resources\Participants\Pages\EditParticipant;
use App\Filament\Resources\Participants\Pages\ListParticipants;
use App\Filament\Resources\Participants\Pages\ViewParticipant;
use App\Filament\Resources\Participants\RelationManagers\RegistrationsRelationManager;
use App\Models\AuditLog;
use App\Models\Participant;
use App\Support\SafeCsv;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class ParticipantResource extends Resource
{
    protected static ?string $model = Participant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Registrations';

    protected static ?string $navigationLabel = 'Participants';

    protected static ?string $recordTitleAttribute = 'full_name';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Participant profile')->columns(2)->columnSpanFull()->schema([
                TextInput::make('full_name')
                    ->label('Full name (as per IC / Passport)')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required()
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label('Contact phone')
                    ->tel()
                    ->maxLength(30),
                TextInput::make('id_number')
                    ->label('Identification number (NRIC / Passport)')
                    ->helperText('Stored securely; masked by default on public and staff list screens.')
                    ->maxLength(64),
                TextInput::make('job_title')
                    ->label('Job title / designation')
                    ->maxLength(255),
                Select::make('company_id')
                    ->relationship('company', 'name')
                    ->label('Associated company')
                    ->searchable()
                    ->preload()
                    ->placeholder('None (Self-sponsored individual)'),
            ]),
            Section::make('Audit correction note')->columns(1)->columnSpanFull()->schema([
                Textarea::make('correction_reason')
                    ->label('Correction reason / audit note')
                    ->required()
                    ->maxLength(500)
                    ->helperText('State the business reason for modifying this participant record.'),
            ])->visibleOn('edit'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withDuplicateCounts())
            ->recordTitleAttribute('full_name')
            ->columns([
                TextColumn::make('full_name')
                    ->label('Participant name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (Participant $record): string => $record->job_title ?? '—'),

                TextColumn::make('email')
                    ->label('Contact details')
                    ->searchable()
                    ->copyable()
                    ->description(fn (Participant $record): ?string => $record->phone),

                TextColumn::make('phone')
                    ->label('Phone')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('id_number')
                    ->label('ID (Masked)')
                    ->formatStateUsing(fn (?string $state, Participant $record) => $record->maskedIdNumber() ?? '—')
                    ->fontFamily('mono')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('company.name')
                    ->label('Company')
                    ->searchable()
                    ->placeholder('Self-sponsored')
                    ->badge()
                    ->color(fn ($state) => $state ? 'info' : 'gray'),

                TextColumn::make('duplicates')
                    ->label('Duplicate check')
                    ->badge()
                    ->getStateUsing(function (Participant $record): string {
                        $dupes = $record->findDuplicates();

                        return $dupes['has_duplicates'] ? 'Potential duplicate' : 'Unique';
                    })
                    ->color(fn (string $state): string => $state === 'Potential duplicate' ? 'warning' : 'success'),

                TextColumn::make('registration_participants_count')
                    ->counts('registrationParticipants')
                    ->label('Enrolled sessions')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('company')
                    ->relationship('company', 'name')
                    ->label('Filter by company')
                    ->searchable()
                    ->preload(),

                Filter::make('potential_duplicates')
                    ->label('Potential duplicates only')
                    ->query(function (Builder $query): Builder {
                        return $query->where(fn (Builder $query): Builder => $query
                            ->whereIn('email', fn ($sub) => $sub->select('email')->from('participants')->groupBy('email')->havingRaw('count(*) > 1'))
                            ->orWhere(fn (Builder $query): Builder => $query->whereNotNull('id_number')->whereNotIn('id_number', ['', '0'])
                                ->whereIn('id_number', fn ($sub) => $sub->select('id_number')->from('participants')->groupBy('id_number')->havingRaw('count(*) > 1'))));
                    }),
            ])
            ->recordActions([
                ViewAction::make()->label('View Participant'),
                EditAction::make()->label('Edit'),
                Action::make('review_identity')
                    ->label('Review possible match')
                    ->authorize('update')
                    ->visible(fn (Participant $record): bool => $record->findDuplicates()['has_duplicates'])
                    ->schema([
                        Select::make('outcome')->required()->options([
                            'distinct' => 'Reviewed as separate people',
                            'unresolved' => 'More verification required',
                        ])->helperText('Both records and their existing access rights are preserved.'),
                    ])
                    ->action(function (Participant $record, array $data): void {
                        Gate::authorize('update', $record);
                        abort_unless(in_array($data['outcome'], ['distinct', 'unresolved'], true), 422);
                        AuditLog::create([
                            'user_id' => auth()->id(), 'event' => 'participant.identity_reviewed',
                            'subject_type' => Participant::class, 'subject_id' => $record->id,
                            'metadata' => ['outcome' => $data['outcome']],
                        ]);
                    }),
            ])
            ->toolbarActions([
                Action::make('export_csv')
                    ->authorize(fn (): bool => auth()->user()->can('reports.export'))
                    ->label('Export CSV')
                    ->color('gray')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(function (): StreamedResponse {
                        Gate::authorize('reports.export');
                        AuditLog::create([
                            'user_id' => auth()->id(),
                            'event' => 'participants.exported_csv',
                            'subject_type' => Participant::class,
                            'subject_id' => 0,
                        ]);

                        $filename = 'participants-directory-'.now()->format('Ymd-His').'.csv';

                        return response()->streamDownload(function () {
                            $handle = fopen('php://output', 'w');
                            SafeCsv::writeRow($handle, ['ID', 'Full Name', 'Email', 'Phone', 'Masked ID', 'Job Title', 'Company', 'Registrations Count', 'Created At']);

                            Participant::with(['company'])->withCount('registrationParticipants')->chunk(100, function ($participants) use ($handle) {
                                foreach ($participants as $p) {
                                    SafeCsv::writeRow($handle, [
                                        $p->id,
                                        $p->full_name,
                                        $p->email,
                                        $p->phone ?? '',
                                        $p->maskedIdNumber() ?? '',
                                        $p->job_title ?? '',
                                        $p->company?->name ?? 'Self-sponsored',
                                        $p->registration_participants_count,
                                        $p->created_at->format('Y-m-d H:i'),
                                    ]);
                                }
                            });

                            fclose($handle);
                        }, $filename, ['Content-Type' => 'text/csv']);
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RegistrationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListParticipants::route('/'),
            'view' => ViewParticipant::route('/{record}'),
            'edit' => EditParticipant::route('/{record}/edit'),
        ];
    }
}
