<?php

namespace App\Filament\Resources\Banners;

use App\Filament\Resources\Banners\Pages\CreateBanner;
use App\Filament\Resources\Banners\Pages\EditBanner;
use App\Filament\Resources\Banners\Pages\ListBanners;
use App\Models\Banner;
use App\Rules\SafePublicUrl;
use App\Support\TrainingImages;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'System Settings';

    protected static ?string $navigationLabel = 'Homepage Banners';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Homepage banner')->columns(2)->columnSpanFull()->schema([
                TextInput::make('title')->required()->maxLength(120)->columnSpanFull(),
                Textarea::make('description')->maxLength(500)->rows(3)->columnSpanFull(),
                TrainingImages::field('image_path', 'banners')->label('Banner image')->required()->columnSpanFull(),
                TextInput::make('alt_text')->label('Image description for accessibility')->required()->maxLength(255)->columnSpanFull(),
                Select::make('training_id')->label('Link to a programme (optional)')->relationship('training', 'title')->searchable()->preload()
                    ->helperText('Linked banners only display while the programme is public.'),
                TextInput::make('cta_label')->label('Button label')->maxLength(60),
                TextInput::make('cta_url')->label('Button URL (optional)')->maxLength(255)->rules([new SafePublicUrl])
                    ->helperText('Local paths or HTTPS URLs. A linked programme takes precedence.'),
                TextInput::make('sort_order')->integer()->minValue(0)->maxValue(1000000)->default(0)->required(),
                DateTimePicker::make('starts_at')->label('Publish from (MYT)')->timezone(config('training.display_timezone'))->seconds(false),
                DateTimePicker::make('expires_at')->label('Expires at (MYT)')->timezone(config('training.display_timezone'))->seconds(false)->after('starts_at'),
                Toggle::make('is_active')->label('Active')->default(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title')->searchable()->wrap(),
            IconColumn::make('is_active')->label('Active')->boolean(),
            TextColumn::make('training.title')->label('Linked programme')->placeholder('Custom link')->wrap(),
            TextColumn::make('starts_at')->label('Publish from (MYT)')->dateTime('d M Y, H:i', timezone: config('training.display_timezone'))->placeholder('Immediately'),
            TextColumn::make('expires_at')->label('Expiry (MYT)')->dateTime('d M Y, H:i', timezone: config('training.display_timezone'))->placeholder('No expiry'),
            TextColumn::make('sort_order')->sortable(),
        ])->filters([TernaryFilter::make('is_active')->label('Active')])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->reorderable('sort_order')->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return ['index' => ListBanners::route('/'), 'create' => CreateBanner::route('/create'), 'edit' => EditBanner::route('/{record}/edit')];
    }
}
