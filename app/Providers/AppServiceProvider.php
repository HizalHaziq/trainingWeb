<?php

namespace App\Providers;

use App\Contracts\PaymentGatewayInterface;
use App\Models\AuditLog;
use App\Models\Banner;
use App\Models\Instructor;
use App\Models\Training;
use App\Models\TrainingCategory;
use App\Models\TrainingImage;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\Venue;
use App\Observers\CatalogueObserver;
use App\Observers\MediaLifecycleObserver;
use App\Services\Payment\PaymentGatewayManager;
use App\Support\MediaCleanup;
use App\View\Composers\PublicLayoutComposer;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, function () {
            return PaymentGatewayManager::gateway();
        });
    }

    public function boot(): void
    {
        FilamentTimezone::set(config('training.display_timezone'));
        View::composer([
            'components.public-layout',
            'public.home',
            'public.registration-confirmation',
            'public.registration-status',
        ], PublicLayoutComposer::class);
        foreach ([Training::class, TrainingSession::class, TrainingCategory::class, Banner::class, Instructor::class, Venue::class, TrainingImage::class] as $model) {
            $model::observe(CatalogueObserver::class);
        }
        foreach (array_keys(MediaCleanup::fields()) as $model) {
            $model::observe(MediaLifecycleObserver::class);
        }
        Password::defaults(fn () => Password::min(12)->mixedCase()->numbers()->symbols());
        DB::prohibitDestructiveCommands($this->app->isProduction());

        Gate::before(fn (User $user) => $user->is_active && $user->email_verified_at !== null ? null : false);

        foreach ([Login::class => 'auth.login', Logout::class => 'auth.logout', Failed::class => 'auth.failed', PasswordReset::class => 'auth.password_reset'] as $eventClass => $name) {
            Event::listen($eventClass, function ($event) use ($name): void {
                AuditLog::create([
                    'user_id' => $event->user?->getAuthIdentifier(),
                    'event' => $name,
                    'metadata' => ['guard' => $event->guard ?? 'web'],
                ]);
            });
        }
    }
}
