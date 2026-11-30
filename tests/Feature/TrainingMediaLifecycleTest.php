<?php

namespace Tests\Feature;

use App\Filament\Resources\Trainings\Pages\EditTraining;
use App\Models\MediaCleanupCandidate;
use App\Models\Training;
use App\Support\MediaCleanup;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class TrainingMediaLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_gallery_uploads_can_be_ordered_replaced_and_removed_through_the_authorized_form(): void
    {
        Storage::fake('public');
        $this->actingAs($this->staff());
        $training = Training::factory()->create();
        Livewire::test(EditTraining::class, ['record' => $training->id])
            ->fillForm(['images' => [
                ['path' => [$this->imageUpload('first.png')], 'alt_text' => 'First gallery image'],
                ['path' => [$this->imageUpload('second.png')], 'alt_text' => 'Second gallery image'],
            ]])->call('save')->assertHasNoFormErrors();
        $images = $training->images()->orderBy('sort_order')->get();
        $this->assertCount(2, $images);
        $this->assertSame('First gallery image', $images[0]->alt_text);
        $oldPaths = $images->pluck('path')->all();
        Storage::disk('public')->assertExists($oldPaths);
        Livewire::test(EditTraining::class, ['record' => $training->id])
            ->set('data.images', [])
            ->fillForm(['images' => ['record-'.$images[1]->id => ['path' => [$this->imageUpload('replacement.png')], 'alt_text' => 'Replacement gallery image']]])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame($images[1]->id, $training->images()->sole()->id);
        Storage::disk('public')->assertMissing($oldPaths);
        Storage::disk('public')->assertExists($training->images()->sole()->path);
    }

    public function test_media_is_deleted_only_after_commit_and_a_rollback_keeps_the_original_file(): void
    {
        Storage::fake('public');
        $path = 'trainings/covers/'.Str::uuid().'.png';
        Storage::disk('public')->put($path, 'original');
        $training = Training::factory()->create(['cover_path' => $path]);
        DB::beginTransaction();
        $training->update(['cover_path' => null]);
        Storage::disk('public')->assertExists($path);
        DB::rollBack();
        $this->assertSame($path, $training->fresh()->cover_path);
        $this->assertDatabaseCount('media_cleanup_candidates', 0);
        DB::transaction(fn () => $training->fresh()->update(['cover_path' => null]));
        Storage::disk('public')->assertMissing($path);
    }

    public function test_shared_referenced_and_unknown_files_are_preserved_until_the_last_reference_is_removed(): void
    {
        Storage::fake('public');
        $path = 'trainings/covers/'.Str::uuid().'.png';
        Storage::disk('public')->put($path, 'shared');
        Storage::disk('public')->put('demo/preserved.webp', 'original demo');
        $training = Training::factory()->create(['cover_path' => $path]);
        $other = Training::factory()->create(['thumbnail_path' => $path]);
        DB::transaction(fn () => $training->update(['cover_path' => null]));
        Storage::disk('public')->assertExists($path);
        $other->delete();
        app(MediaCleanup::class)->schedule('public', $path);
        Storage::disk('public')->assertExists($path);
        DB::transaction(fn () => $other->update(['thumbnail_path' => null]));
        Storage::disk('public')->assertMissing($path);
        app(MediaCleanup::class)->schedule('public', 'demo/preserved.webp');
        app(MediaCleanup::class)->schedule('local', '../.env');
        Storage::disk('public')->assertExists('demo/preserved.webp');
    }

    public function test_gallery_deletion_and_brochure_removal_clean_only_their_unreferenced_files(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $path = 'trainings/gallery/'.Str::uuid().'.png';
        $pdf = 'trainings/brochures/'.Str::uuid().'.pdf';
        Storage::disk('public')->put($path, 'image');
        Storage::disk('local')->put($pdf, 'pdf');
        $training = Training::factory()->create(['brochure_path' => $pdf]);
        $image = $training->images()->create(['path' => $path]);
        DB::transaction(function () use ($training, $image): void {
            $image->delete();
            $training->update(['brochure_path' => null]);
        });
        Storage::disk('public')->assertMissing($path);
        Storage::disk('local')->assertMissing($pdf);
    }

    public function test_scheduled_cleanup_retries_candidates_and_scans_only_old_managed_orphans(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $old = 'trainings/gallery/'.Str::uuid().'.png';
        $recent = 'trainings/gallery/'.Str::uuid().'.png';
        $referenced = 'trainings/covers/'.Str::uuid().'.png';
        foreach ([$old, $recent, $referenced, 'trainings/gallery/unknown.png'] as $path) {
            Storage::disk('public')->put($path, 'synthetic');
            if ($path !== $recent) {
                touch(Storage::disk('public')->path($path), now()->subDays(2)->timestamp);
            }
        }
        Training::factory()->create(['cover_path' => $referenced]);
        MediaCleanupCandidate::create(['disk' => 'public', 'path' => $old, 'attempts' => 1]);
        $this->artisan('media:cleanup --scan-orphans')->assertSuccessful();
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists([$recent, $referenced, 'trainings/gallery/unknown.png']);
        $this->assertDatabaseCount('media_cleanup_candidates', 0);
    }

    public function test_gallery_rejects_foreign_stored_paths_and_malicious_uploads(): void
    {
        Storage::fake('public');
        $this->actingAs($this->staff());
        $training = Training::factory()->create();
        $path = 'trainings/gallery/'.Str::uuid().'.png';
        Storage::disk('public')->put($path, $this->imageUpload()->getContent());
        foreach ([[$path], [$this->imageUpload('disguised.php')]] as $files) {
            Livewire::test(EditTraining::class, ['record' => $training->id])->fillForm(['images' => [
                ['path' => $files, 'alt_text' => 'Rejected image'],
            ]])->call('save')->assertHasFormErrors(['images.0.path']);
        }
        $this->assertSame(0, $training->images()->count());
        Storage::disk('public')->assertExists($path);
    }

    public function test_failed_storage_deletion_is_retained_for_a_later_retry(): void
    {
        $disk = Storage::fake('public');
        $path = 'trainings/gallery/'.Str::uuid().'.png';
        $disk->put($path, 'orphan');
        $candidate = MediaCleanupCandidate::create(['disk' => 'public', 'path' => $path]);
        $unavailable = \Mockery::mock(FilesystemAdapter::class);
        $unavailable->shouldReceive('exists')->once()->with($path)->andReturnTrue();
        $unavailable->shouldReceive('delete')->once()->with($path)->andReturnFalse();
        Storage::set('public', $unavailable);
        app(MediaCleanup::class)->process($candidate->id);
        $this->assertSame(1, $candidate->fresh()->attempts);
        $this->assertSame(\RuntimeException::class, $candidate->fresh()->last_error);
        Storage::set('public', $disk);
        $this->artisan('media:cleanup')->assertSuccessful();
        $disk->assertMissing($path);
        $this->assertDatabaseCount('media_cleanup_candidates', 0);
    }
}
