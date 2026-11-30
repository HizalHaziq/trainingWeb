<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Filament\Auth\Login;
use App\Filament\Auth\RequestPasswordReset;
use App\Models\AuditLog;
use App\Models\User;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Auth\Pages\PasswordReset\ResetPassword as ResetPasswordPage;
use Filament\Notifications\Notification as UiNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_guests_are_redirected_to_staff_login(): void
    {
        $this->get('/')->assertOk();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Sign in');
        $this->get('/admin/register')->assertNotFound();
    }

    public function test_verified_staff_can_sign_in_and_login_is_audited_without_credentials(): void
    {
        $user = $this->staff();
        Livewire::test(Login::class)->fillForm(['email' => $user->email, 'password' => 'password'])->call('authenticate')->assertHasNoFormErrors()->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $log = AuditLog::where('event', 'auth.login')->sole();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame(['guard' => 'web'], $log->metadata);
        $this->assertStringNotContainsString('password', $log->toJson());
    }

    public function test_invalid_password_is_rejected_and_audited(): void
    {
        $user = $this->staff();
        Livewire::test(Login::class)->fillForm(['email' => $user->email, 'password' => 'wrong'])->call('authenticate')->assertHasFormErrors(['email']);
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['event' => 'auth.failed', 'user_id' => $user->id]);
    }

    public function test_participants_inactive_staff_and_unverified_staff_cannot_sign_in(): void
    {
        $participant = $this->staff(StaffRole::Participant);
        $inactive = $this->staff();
        $inactive->forceFill(['is_active' => false])->save();
        $unverified = $this->staff();
        $unverified->forceFill(['email_verified_at' => null])->save();

        foreach ([$participant, $inactive, $unverified] as $user) {
            Livewire::test(Login::class)->fillForm(['email' => $user->email, 'password' => 'password'])->call('authenticate')->assertHasFormErrors(['email']);
            $this->assertGuest();
        }
    }

    public function test_staff_login_limits_are_shared_across_component_instances(): void
    {
        $user = $this->staff();
        $key = 'staff-login:account:'.hash('sha256', $user->email);
        RateLimiter::clear($key);

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(Login::class)->fillForm(['email' => $user->email, 'password' => 'wrong'])->call('authenticate')->assertHasFormErrors(['email']);
        }

        $this->assertTrue(RateLimiter::tooManyAttempts($key, 5));
        Livewire::test(Login::class)->fillForm(['email' => $user->email, 'password' => 'password'])->call('authenticate')->assertHasFormErrors(['email']);
        $this->assertGuest();
    }

    public function test_authorized_staff_can_request_a_reset_notification_with_a_hashed_token(): void
    {
        Notification::fake();
        $user = $this->staff();
        Livewire::test(RequestPasswordReset::class)->fillForm(['email' => $user->email])->call('request')->assertHasNoFormErrors();

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $stored = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');

            return Hash::check($notification->token, $stored) && str_contains($notification->url, '/admin/password-reset/reset');
        });
    }

    #[TestWith(['array'])]
    #[TestWith(['log'])]
    public function test_local_password_reset_discloses_unavailable_email_for_eligible_staff(string $mailer): void
    {
        config(['mail.default' => $mailer]);
        Notification::fake();
        $user = $this->staff();

        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => $user->email])
            ->call('request')
            ->assertHasNoFormErrors()
            ->assertNotified(UiNotification::make()->success()
                ->title('Password reset request recorded')
                ->body('External email delivery is unavailable in this environment. Contact an administrator for help accessing your account.'));

        Notification::assertSentTo($user, ResetPassword::class);
    }

    #[TestWith(['array'])]
    #[TestWith(['log'])]
    public function test_local_password_reset_uses_the_same_notice_for_an_unknown_address(string $mailer): void
    {
        config(['mail.default' => $mailer]);
        Notification::fake();
        $email = 'unknown-reset-request@example.test';

        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => $email])
            ->call('request')
            ->assertNotified(UiNotification::make()->success()
                ->title('Password reset request recorded')
                ->body('External email delivery is unavailable in this environment. Contact an administrator for help accessing your account.'));

        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $email]);
    }

    public function test_password_reset_retains_delivery_guidance_for_a_nonlocal_transport_without_sending(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();
        $user = $this->staff();

        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => $user->email])
            ->call('request')
            ->assertHasNoFormErrors()
            ->assertNotified(UiNotification::make()->success()
                ->title('Check your email')
                ->body('If this address belongs to an eligible staff account, we will send password reset instructions.'));

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_reset_uses_the_broker_and_cannot_reuse_a_token(): void
    {
        $user = $this->staff();
        $token = Password::broker()->createToken($user);
        $newPassword = 'Replaced-Password!27';
        Livewire::test(ResetPasswordPage::class, ['token' => $token, 'email' => $user->email])
            ->fillForm(['password' => $newPassword, 'passwordConfirmation' => $newPassword])
            ->call('resetPassword')->assertHasNoFormErrors()->assertRedirect();

        $this->assertTrue(Hash::check($newPassword, $user->fresh()->password));
        $this->assertFalse(Password::broker()->tokenExists($user->fresh(), $token));
        $this->assertDatabaseHas('audit_logs', ['event' => 'auth.password_reset', 'user_id' => $user->id]);
    }

    public function test_participants_do_not_receive_staff_reset_notifications(): void
    {
        Notification::fake();
        $user = $this->staff(StaffRole::Participant);
        Livewire::test(RequestPasswordReset::class)->fillForm(['email' => $user->email])->call('request');
        Notification::assertNothingSent();
    }

    public function test_logout_ends_the_staff_session_and_is_audited(): void
    {
        $user = $this->staff();
        $this->actingAs($user)->post('/admin/logout')->assertRedirect();
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['event' => 'auth.logout', 'user_id' => $user->id]);
    }

    public function test_sensitive_user_fields_cannot_be_mass_assigned(): void
    {
        $user = User::create(['name' => 'Synthetic User', 'email' => 'mass@example.test', 'password' => 'Secret!Password27', 'is_active' => false, 'email_verified_at' => now()])->fresh();
        $this->assertTrue($user->is_active);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('Secret!Password27', $user->password));
        $this->assertArrayNotHasKey('password', $user->toArray());
    }
}
