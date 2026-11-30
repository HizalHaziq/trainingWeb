<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Filament\Pages\ReportsPage;
use App\Filament\Resources\Trainings\Pages\CreateTraining;
use App\Filament\Resources\Trainings\Pages\EditTraining;
use App\Filament\Resources\Trainings\RelationManagers\SessionsRelationManager;
use App\Models\AttendanceRecord;
use App\Models\Training;
use App\Models\TrainingCategory;
use App\Models\TrainingSession;
use App\Services\ReportService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use Tests\TestCase;

class PostAuditAttendanceControlsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_retired_attendance_endpoints_cannot_accept_writes_from_any_role(): void
    {
        $session = TrainingSession::factory()->create();
        $beforeCount = AttendanceRecord::count();

        foreach ([StaffRole::SuperAdministrator, StaffRole::TrainingAdministrator, StaffRole::RegistrationStaff, StaffRole::FinanceStaff] as $role) {
            $user = $this->staff($role);
            $this->actingAs($user)->post('/admin/attendance', ['session_id' => $session->id])->assertNotFound();
            $this->actingAs($user)->put('/admin/attendance', ['session_id' => $session->id])->assertNotFound();
            $this->actingAs($user)->delete('/admin/attendance')->assertNotFound();
            $this->actingAs($user)->post('/admin/attendance/print/'.$session->id)->assertNotFound();
        }

        $this->assertSame($beforeCount, AttendanceRecord::count());
    }

    public function test_attendance_report_is_rejected_for_viewing_and_csv_export(): void
    {
        $superAdmin = $this->staff();
        $this->actingAs($superAdmin);

        $this->assertArrayNotHasKey('attendance', ReportService::definitions());

        $this->get('/admin/reports?report=attendance')->assertForbidden();

        Livewire::test(ReportsPage::class)
            ->assertDontSee('Participant attendance')
            ->call('setReport', 'attendance')
            ->assertForbidden();

        $this->expectException(AuthorizationException::class);
        ReportService::exportReportCsv('attendance', $superAdmin);
    }

    public function test_training_form_and_sessions_manager_operate_without_attendance_fields_or_actions(): void
    {
        $staff = $this->staff(StaffRole::TrainingAdministrator);
        $this->actingAs($staff);

        $category = TrainingCategory::factory()->create(['is_active' => true]);

        Livewire::test(CreateTraining::class)
            ->assertDontSee('Minimum Attendance Required')
            ->assertSee('Assessment and certificate requirements')
            ->fillForm([
                'title' => 'Road Safety Audit Workshop',
                'slug' => 'road-safety-audit-workshop-'.bin2hex(random_bytes(3)),
                'training_category_id' => $category->id,
                'delivery_type' => 'physical',
                'short_description' => 'Structured road safety audit workshop.',
                'description' => '<p>Detailed workshop outline.</p>',
                'duration_minutes' => 480,
                'default_capacity' => 25,
                'fee_cents' => 500,
                'status' => 'draft',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $training = Training::where('title', 'Road Safety Audit Workshop')->latest('id')->firstOrFail();
        $session = TrainingSession::factory()->for($training)->create();

        Livewire::test(SessionsRelationManager::class, [
            'ownerRecord' => $training,
            'pageClass' => EditTraining::class,
        ])
            ->assertCanSeeTableRecords([$session])
            ->assertDontSee('Print sheet')
            ->assertDontSee('Export roster')
            ->assertDontSee('/admin/attendance');
    }

    public function test_public_pages_omit_attendance_copy(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('attendance tracking')
            ->assertSee('registration tracking');

        $this->get(route('information', 'terms'))
            ->assertOk()
            ->assertDontSee('regarding schedules, attendance');

        $this->get(route('information', 'privacy'))
            ->assertOk()
            ->assertDontSee('attendance');
    }
}
