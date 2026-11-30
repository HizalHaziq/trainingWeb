<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Models\SiteSetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class ManageSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $title = 'Website & company settings';

    protected static ?string $navigationLabel = 'Website Settings';

    protected static ?string $slug = 'website-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'System Settings';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.manage-settings';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('banners.manage') ?? false;
    }

    public function mount(): void
    {
        $settings = SiteSetting::getCompanySettings();

        $this->form->fill([
            'company_name' => $settings['company.name'] ?? '',
            'company_email' => $settings['company.email'] ?? '',
            'company_phone' => $settings['company.phone'] ?? '',
            'company_location' => $settings['company.location'] ?? '',
            'company_footer' => $settings['company.footer'] ?? '',
            'company_logo' => $settings['company.logo'] ?? '',
            'social_linkedin' => $settings['company.social_links']['linkedin'] ?? '',
            'social_facebook' => $settings['company.social_links']['facebook'] ?? '',
            'social_twitter' => $settings['company.social_links']['twitter'] ?? '',
            'registration_instructions' => $settings['company.registration_instructions'] ?? '',
            'contact_info' => $settings['company.contact_info'] ?? '',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('General company identity')->columns(2)->schema([
                    TextInput::make('company_name')
                        ->label('Company brand name')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('company_logo')
                        ->label('Logo URL / image path')
                        ->maxLength(255)
                        ->placeholder('/images/logo.png'),
                    TextInput::make('company_email')
                        ->label('Primary contact email')
                        ->email()
                        ->required()
                        ->maxLength(255),
                    TextInput::make('company_phone')
                        ->label('Contact telephone number')
                        ->tel()
                        ->maxLength(32),
                    Textarea::make('company_location')
                        ->label('Office address')
                        ->maxLength(500)
                        ->columnSpanFull(),
                    Textarea::make('company_footer')
                        ->label('Website footer brand blurb')
                        ->maxLength(500)
                        ->columnSpanFull(),
                ]),

                Section::make('Social media channels')->columns(2)->schema([
                    TextInput::make('social_linkedin')
                        ->label('LinkedIn profile / company URL')
                        ->url()
                        ->maxLength(255),
                    TextInput::make('social_facebook')
                        ->label('Facebook page URL')
                        ->url()
                        ->maxLength(255),
                    TextInput::make('social_twitter')
                        ->label('Twitter / X profile URL')
                        ->url()
                        ->maxLength(255),
                ]),

                Section::make('Customer communications & instructions')->columns(1)->schema([
                    Textarea::make('registration_instructions')
                        ->label('Registration guidelines / instructions')
                        ->maxLength(1000)
                        ->helperText('Displayed during public registration and confirmation steps.'),
                    Textarea::make('contact_info')
                        ->label('Contact page assistance details')
                        ->maxLength(1000)
                        ->helperText('Displayed on public contact and assistance touchpoints.'),
                ]),
            ]);
    }

    public function save(): void
    {
        Gate::authorize('banners.manage');
        $state = array_map(fn (mixed $value): mixed => $value ?? '', $this->form->getState());

        DB::transaction(function () use ($state): void {
            SiteSetting::set('company.name', $state['company_name']);
            SiteSetting::set('company.email', $state['company_email']);
            SiteSetting::set('company.phone', $state['company_phone']);
            SiteSetting::set('company.location', $state['company_location']);
            SiteSetting::set('company.footer', $state['company_footer']);
            SiteSetting::set('company.logo', $state['company_logo']);
            SiteSetting::set('company.social_links', [
                'linkedin' => $state['social_linkedin'] ?? '',
                'facebook' => $state['social_facebook'] ?? '',
                'twitter' => $state['social_twitter'] ?? '',
            ]);
            SiteSetting::set('company.registration_instructions', $state['registration_instructions']);
            SiteSetting::set('company.contact_info', $state['contact_info']);

            AuditLog::create([
                'user_id' => auth()->id(),
                'event' => 'settings.updated',
                'subject_type' => SiteSetting::class,
                'subject_id' => 0,
                'metadata' => [
                    'updated_by' => auth()->user()?->name,
                    'company_name' => $state['company_name'],
                ],
            ]);
        });

        Notification::make()
            ->title('Settings saved successfully')
            ->body('Public website branding, contact information and instructions have been updated.')
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Save settings')
                ->color('primary')
                ->icon(Heroicon::OutlinedCheck)
                ->action(fn () => $this->save()),
        ];
    }
}
