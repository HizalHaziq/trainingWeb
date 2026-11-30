<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Filament\Resources\Trainings\Pages\EditTraining;
use App\Models\Training;
use App\Rules\SafePdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class BrochureTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_real_static_pdf_is_validated_uploaded_privately_and_downloaded_only_for_public_programmes(): void
    {
        Storage::fake('local');
        $this->actingAs($this->staff());
        $training = Training::factory()->published()->create();
        $pdf = $this->pdfUpload('customer-original.pdf');
        $this->assertTrue(Validator::make(['file' => $pdf], ['file' => [new SafePdf]])->passes());
        Livewire::test(EditTraining::class, ['record' => $training->id])->fillForm(['brochure_path' => $pdf])->call('save')->assertHasNoFormErrors();
        $path = $training->fresh()->brochure_path;
        Storage::disk('local')->assertExists($path);
        $this->assertStringNotContainsString('customer-original', $path);
        $this->get('/trainings/'.$training->slug)->assertOk()->assertSee('Download brochure (PDF)');
        $this->get('/trainings/'.$training->slug.'/brochure')->assertOk()->assertDownload($training->slug.'-brochure.pdf')->assertHeader('Content-Type', 'application/pdf');
        $this->get('/storage/'.$path)->assertForbidden();
        $this->get('/storage/private/'.$path)->assertForbidden();
    }

    public function test_draft_brochures_are_private_and_preview_requires_authorized_staff(): void
    {
        Storage::fake('local');
        $path = 'trainings/brochures/'.Str::uuid().'.pdf';
        Storage::disk('local')->put($path, $this->pdfUpload()->getContent());
        $training = Training::factory()->create(['brochure_path' => $path]);
        $this->get('/trainings/'.$training->slug.'/brochure')->assertNotFound();
        $this->get('/training-preview/'.$training->id.'/brochure')->assertRedirect('/admin/login');
        $this->actingAs($this->staff(StaffRole::RegistrationStaff))->get('/training-preview/'.$training->id.'/brochure')->assertForbidden();
        $this->actingAs($this->staff())->get('/training-preview/'.$training->id.'/brochure')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_missing_or_tampered_brochure_paths_return_404_and_are_not_linked(): void
    {
        foreach (['trainings/brochures/'.Str::uuid().'.pdf', '../.env', 'trainings/covers/'.Str::uuid().'.png'] as $path) {
            $training = Training::factory()->published()->create(['brochure_path' => $path]);
            $this->get('/trainings/'.$training->slug)->assertOk()->assertDontSee('Download brochure (PDF)');
            $this->get('/trainings/'.$training->slug.'/brochure')->assertNotFound();
        }
    }

    public function test_pdf_validation_rejects_disguised_truncated_active_and_oversized_files(): void
    {
        $valid = $this->pdfUpload()->getContent();
        $contents = [
            'PHP executable' => ['evil.pdf', '<?php echo "bad";'],
            'wrong extension' => ['brochure.php', $valid],
            'truncated' => ['broken.pdf', substr($valid, 0, -30)],
            'fake PDF' => ['fake.pdf', "%PDF-1.4\nnot a PDF\n%%EOF"],
            'script name escaping' => ['active.pdf', str_replace('/Type /Catalog', '/J#61vaScript /Type /Catalog', $valid)],
            'automatic action' => ['active.pdf', str_replace('/Type /Catalog', '/OpenAction 2 0 R /Type /Catalog', $valid)],
            'object stream' => ['active.pdf', str_replace('/Type /Catalog', '/ObjStm /Type /Catalog', $valid)],
            'attachment' => ['active.pdf', str_replace('/Type /Catalog', '/EmbeddedFile /Type /Catalog', $valid)],
            'polyglot' => ['active.pdf', str_replace('%%EOF', '<?php echo 1; ?> %%EOF', $valid)],
            'oversized' => ['large.pdf', $valid.str_repeat(' ', 5 * 1024 * 1024)],
        ];
        foreach ($contents as $case => [$name, $content]) {
            $this->assertTrue(Validator::make(['file' => UploadedFile::fake()->createWithContent($name, $content)], ['file' => [new SafePdf]])->fails(), $case);
        }
    }

    public function test_invalid_pdf_and_foreign_path_are_rejected_in_the_admin_form(): void
    {
        $this->actingAs($this->staff());
        $training = Training::factory()->create();
        foreach ([$this->imageUpload('disguised.pdf'), ['foreign' => 'trainings/brochures/'.Str::uuid().'.pdf']] as $value) {
            Livewire::test(EditTraining::class, ['record' => $training->id])->fillForm(['brochure_path' => $value])->call('save')->assertHasFormErrors(['brochure_path']);
            $this->assertNull($training->fresh()->brochure_path);
        }
    }
}
