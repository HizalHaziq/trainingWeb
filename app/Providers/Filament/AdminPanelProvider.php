<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Auth\RequestPasswordReset;
use App\Filament\Pages\Dashboard;
use App\Http\Middleware\RequireCurrentStaffAccess;
use Filament\Enums\ThemeMode;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        Table::configureUsing(function (Table $table): void {
            $table
                ->filtersLayout(FiltersLayout::Dropdown)
                ->filtersFormColumns(2)
                ->defaultPaginationPageOption(10)
                ->paginated([10, 25, 50])
                ->recordActionsColumnLabel(__('Actions'));
        });

        TextColumn::configureUsing(function (TextColumn $column): void {
            $column->wrap()->placeholder('Not provided');
        });
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->databaseTransactions()
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->font('Source Sans 3', provider: LocalFontProvider::class)
            ->darkMode()
            ->defaultThemeMode(ThemeMode::Light)
            ->sidebarWidth('16.5rem')
            ->collapsibleNavigationGroups(true)
            ->navigationGroups([
                NavigationGroup::make('Training Management')->collapsible(false),
                NavigationGroup::make('Registrations')->collapsible(false),
                NavigationGroup::make('Results & Finance')->collapsible(false),
                NavigationGroup::make('System Settings')->collapsible(true),
            ])
            ->login(Login::class)
            ->passwordReset(RequestPasswordReset::class)
            ->brandName(config('app.name'))
            ->brandLogo(fn (): View => view('filament.brand'))
            ->brandLogoHeight('2.25rem')
            ->favicon(fn (): string => asset('images/favicon.svg'))
            ->colors([
                'primary' => Color::Amber,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_START,
                fn (): View => view('components.appearance-head'),
            )
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn (): View => view('filament.appearance'))
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_START,
                fn (): View => view('filament.login-background'),
                scopes: Login::class,
            )
            ->renderHook(PanelsRenderHook::SIMPLE_PAGE_START, fn (): View => view('filament.appearance', ['simple' => true]))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                RequireCurrentStaffAccess::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ], isPersistent: true);
    }
}
