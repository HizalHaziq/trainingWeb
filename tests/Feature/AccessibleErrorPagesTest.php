<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessibleErrorPagesTest extends TestCase
{
    public static function errorStatuses(): array
    {
        return [[403], [404], [419], [429], [500], [503]];
    }

    #[DataProvider('errorStatuses')]
    public function test_error_pages_keep_reading_controls_without_database_or_vite_access(int $status): void
    {
        config(['app.debug' => false, 'session.driver' => 'array']);
        DB::listen(function (): void {
            $this->fail('An error page must render without querying the database.');
        });
        Route::get('/synthetic-error-page', fn () => abort($status));

        $this->get('/synthetic-error-page')->assertStatus($status)
            ->assertSee('data-theme-choice="dark"', false)
            ->assertSee('data-font-choice="extra"', false)
            ->assertSee('Go to homepage')
            ->assertDontSee('/build/assets/', false)
            ->assertDontSee('Stack trace');
    }
}
