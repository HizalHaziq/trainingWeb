<?php

namespace Tests\Feature;

use App\Filament\Widgets\FinanceOverview;
use App\Filament\Widgets\TrainingOverview;
use App\Models\Payment;
use App\Models\Training;
use App\Models\TrainingSession;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_dashboard_escapes_programme_titles_and_staff_names(): void
    {
        $title = '<script>alert("synthetic-title")</script>';
        $name = '<img src=x onerror=alert("synthetic-name")>';
        TrainingSession::factory()->for(Training::factory()->state(['title' => $title]))->create();
        $user = $this->staff();
        $user->update(['name' => $name]);

        $this->actingAs($user)->get('/admin')->assertOk()
            ->assertSee(e($title), false)->assertDontSee($title, false)
            ->assertSee(e($name), false)->assertDontSee($name, false);
    }

    public function test_dashboard_renders_database_records_and_protects_responses_from_caching(): void
    {
        $this->seed(DevelopmentSeeder::class);
        $this->actingAs($this->staff())->get('/admin')->assertOk()
            ->assertSee('Working at Height Safety')->assertSee('REG-LOCAL-FIXTURE-001')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_finance_totals_exclude_pending_failed_and_refunded_payments(): void
    {
        $this->actingAs($this->staff());
        Payment::factory()->create(['provider' => 'billplz', 'environment' => 'production', 'status' => 'succeeded', 'amount_cents' => 123456, 'paid_amount_cents' => 123456, 'paid_at' => now()]);
        foreach (['pending', 'failed', 'refunded'] as $status) {
            Payment::factory()->create(['provider' => 'billplz', 'environment' => 'production', 'status' => $status, 'amount_cents' => 990000, 'paid_amount_cents' => 990000]);
        }

        Livewire::test(FinanceOverview::class)->assertSee('MYR 1,234.56');
    }

    public function test_programme_statistics_change_when_database_records_change(): void
    {
        $this->actingAs($this->staff());
        Training::factory()->count(7)->create(['status' => 'published', 'published_at' => now()]);
        $widget = Livewire::test(TrainingOverview::class);
        $document = new \DOMDocument;
        @$document->loadHTML($widget->html());
        $xpath = new \DOMXPath($document);
        $values = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " fi-wi-stats-overview-stat-value ")]');
        $this->assertSame('7', trim($values->item(0)->textContent));
        $this->assertSame('7', trim($values->item(1)->textContent));
    }
}
