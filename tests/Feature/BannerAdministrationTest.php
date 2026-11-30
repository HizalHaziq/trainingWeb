<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Filament\Resources\Banners\Pages\CreateBanner;
use App\Filament\Resources\Banners\Pages\EditBanner;
use App\Filament\Resources\Banners\Pages\ListBanners;
use App\Models\Banner;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BannerAdministrationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function bannerData(array $overrides = []): array
    {
        return array_replace([
            'title' => 'Synthetic Homepage Banner', 'description' => 'A fictional training announcement.',
            'image_path' => $this->imageUpload(), 'alt_text' => 'Synthetic image description',
            'cta_label' => 'Browse programmes', 'cta_url' => '/trainings', 'sort_order' => 1, 'is_active' => true,
        ], $overrides);
    }

    public function test_training_administrator_can_upload_publish_edit_and_delete_a_banner(): void
    {
        Storage::fake('public');
        $this->actingAs($this->staff(StaffRole::TrainingAdministrator));
        Livewire::test(CreateBanner::class)->fillForm($this->bannerData())->call('create')->assertHasNoFormErrors()->assertRedirect();
        $banner = Banner::sole();
        Storage::disk('public')->assertExists($banner->image_path);
        $this->get('/')->assertOk()->assertSee('Synthetic Homepage Banner');
        Livewire::test(EditBanner::class, ['record' => $banner->id])->fillForm(['title' => 'Edited Homepage Banner'])->call('save')->assertHasNoFormErrors();
        $this->get('/')->assertOk()->assertSee('Edited Homepage Banner');
        Livewire::test(ListBanners::class)->callAction(TestAction::make('delete')->table($banner));
        $this->assertDatabaseMissing('banners', ['id' => $banner->id]);
        $this->get('/')->assertOk()->assertDontSee('Edited Homepage Banner');
    }

    public function test_scheduled_banner_uses_malaysia_time_and_remains_hidden_until_due(): void
    {
        Storage::fake('public');
        $this->travelTo(now()->setDate(2026, 10, 28)->setTime(1, 0));
        $this->actingAs($this->staff());
        Livewire::test(CreateBanner::class)->fillForm($this->bannerData([
            'starts_at' => '2026-10-29 09:00:00', 'expires_at' => '2026-10-30 09:00:00',
        ]))->call('create')->assertHasNoFormErrors();
        $banner = Banner::sole();
        $this->assertSame('2026-10-29 01:00', $banner->starts_at->format('Y-m-d H:i'));
        $this->get('/')->assertOk()->assertDontSee('Synthetic Homepage Banner');
        $this->travelTo(now()->setDate(2026, 10, 29)->setTime(2, 0));
        $this->get('/')->assertOk()->assertSee('Synthetic Homepage Banner');
        $this->travelTo(now()->setDate(2026, 10, 30)->setTime(2, 0));
        $this->get('/')->assertOk()->assertDontSee('Synthetic Homepage Banner');
    }

    public function test_admin_can_reorder_banners_and_homepage_follows_the_new_order(): void
    {
        $first = Banner::factory()->create(['title' => 'Original First Banner', 'sort_order' => 1]);
        $second = Banner::factory()->create(['title' => 'Moved First Banner', 'sort_order' => 2]);
        $this->actingAs($this->staff());
        Livewire::test(ListBanners::class)->call('reorderTable', [$second->id, $first->id]);
        $this->assertSame(1, $second->fresh()->sort_order);
        $this->assertSame(2, $first->fresh()->sort_order);
        $this->get('/')->assertOk()->assertSeeInOrder(['Moved First Banner', 'Original First Banner']);
    }

    public function test_banner_can_have_an_expiry_without_a_publish_from_date(): void
    {
        Storage::fake('public');
        $this->actingAs($this->staff());
        Livewire::test(CreateBanner::class)->fillForm($this->bannerData(['expires_at' => now()->addDays(2)->format('Y-m-d H:i:s')]))
            ->call('create')->assertHasNoFormErrors();
        $this->assertNull(Banner::sole()->starts_at);
        $this->get('/')->assertOk()->assertSee('Synthetic Homepage Banner');
    }

    public static function unsafeUrls(): array
    {
        return ['script' => ['javascript:alert(1)'], 'protocol relative' => ['//example.test'], 'backslash' => ['/\\example.test'], 'plain http' => ['http://example.test'], 'data URL' => ['data:text/html,unsafe']];
    }

    #[DataProvider('unsafeUrls')]
    public function test_unsafe_cta_urls_are_rejected(string $url): void
    {
        Storage::fake('public');
        $this->actingAs($this->staff());
        Livewire::test(CreateBanner::class)->fillForm($this->bannerData(['cta_url' => $url]))->call('create')->assertHasFormErrors(['cta_url']);
        $this->assertDatabaseCount('banners', 0);
    }

    public function test_unsafe_disguised_image_uploads_are_rejected_by_the_admin_form(): void
    {
        Storage::fake('public');
        $this->actingAs($this->staff());
        $file = UploadedFile::fake()->createWithContent('unsafe.png', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        Livewire::test(CreateBanner::class)->fillForm($this->bannerData(['image_path' => $file]))->call('create')->assertHasFormErrors(['image_path']);
        $this->assertDatabaseCount('banners', 0);
    }

    public function test_expiry_before_publish_date_is_rejected(): void
    {
        Storage::fake('public');
        $this->actingAs($this->staff());
        Livewire::test(CreateBanner::class)->fillForm($this->bannerData(['starts_at' => '2026-11-16 09:00:00', 'expires_at' => '2026-11-15 09:00:00']))
            ->call('create')->assertHasFormErrors(['expires_at']);
        $this->assertDatabaseCount('banners', 0);
    }

    public static function nonManagingRoles(): array
    {
        return ['registration staff' => [StaffRole::RegistrationStaff], 'finance staff' => [StaffRole::FinanceStaff], 'participant' => [StaffRole::Participant]];
    }

    #[DataProvider('nonManagingRoles')]
    public function test_unauthorized_roles_cannot_manage_banners(StaffRole $role): void
    {
        $banner = Banner::factory()->create();
        $this->actingAs($this->staff($role));
        $this->get('/admin/banners')->assertForbidden();
        $this->get('/admin/banners/create')->assertForbidden();
        $this->get('/admin/banners/'.$banner->id.'/edit')->assertForbidden();
        Livewire::test(CreateBanner::class)->assertForbidden();
    }
}
