<?php

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Resources\AuditLogs\Pages\ManageAuditLogs;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $slug = 'audit-history';

    protected static ?string $navigationLabel = 'Activity History';

    protected static ?string $pluralModelLabel = 'Audit history';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'System Settings';

    protected static ?int $navigationSort = 4;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('user:id,name')->select(['id', 'event', 'user_id', 'subject_type', 'created_at']);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('created_at')
                ->label('Time (MYT)')
                ->dateTime('d M Y, H:i', timezone: config('training.display_timezone'))
                ->sortable(),
            TextColumn::make('event')
                ->label('Activity')
                ->searchable()
                ->sortable()
                ->weight('bold'),
            TextColumn::make('subject_type')
                ->label('Module / Record')
                ->badge()
                ->color('gray')
                ->formatStateUsing(fn (string $state): string => Str::headline(class_basename($state))),
            TextColumn::make('user.name')
                ->label('Performed by')
                ->placeholder('System or public visitor'),
        ])->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return ['index' => ManageAuditLogs::route('/')];
    }
}
