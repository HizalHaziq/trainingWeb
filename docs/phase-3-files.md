# Phase 3 file manifest

The checkout remains untracked in Git, so this manifest identifies the paths created or intentionally modified during Phase 3. Dependencies, generated frontend output, credentials, uploaded files and private verification artifacts are excluded.

## Created (28)

- `app/Actions/DuplicateTraining.php`
- `app/Actions/DuplicateTrainingSession.php`
- `app/Console/Commands/CleanupMedia.php`
- `app/Filament/Resources/Instructors/InstructorResource.php`
- `app/Filament/Resources/Instructors/Pages/CreateInstructor.php`
- `app/Filament/Resources/Instructors/Pages/EditInstructor.php`
- `app/Filament/Resources/Instructors/Pages/ListInstructors.php`
- `app/Filament/Resources/Instructors/RelationManagers/SessionsRelationManager.php`
- `app/Filament/Resources/Venues/Pages/CreateVenue.php`
- `app/Filament/Resources/Venues/Pages/EditVenue.php`
- `app/Filament/Resources/Venues/Pages/ListVenues.php`
- `app/Filament/Resources/Venues/VenueResource.php`
- `app/Http/Controllers/BrochureController.php`
- `app/Models/MediaCleanupCandidate.php`
- `app/Observers/MediaLifecycleObserver.php`
- `app/Rules/SafePdf.php`
- `app/Support/Brochures.php`
- `app/Support/CopyTrainingMedia.php`
- `app/Support/MediaCleanup.php`
- `database/factories/TrainingImageFactory.php`
- `database/migrations/2026_10_28_073004_extend_training_management_for_phase_three.php`
- `docs/phase-3-files.md`
- `docs/phase-3-report.md`
- `resources/views/public/training-media.blade.php`
- `tests/Feature/AdvancedTrainingManagementTest.php`
- `tests/Feature/BrochureTest.php`
- `tests/Feature/TrainingMediaLifecycleTest.php`
- `tests/Feature/VenueInstructorManagementTest.php`

## Modified (22)

- `.env.example`
- `README.md`
- `app/Enums/SessionStatus.php`
- `app/Filament/Forms/SafeImageUpload.php`
- `app/Filament/Resources/Trainings/Pages/EditTraining.php`
- `app/Filament/Resources/Trainings/RelationManagers/SessionsRelationManager.php`
- `app/Filament/Resources/Trainings/TrainingResource.php`
- `app/Http/Controllers/TrainingController.php`
- `app/Models/Instructor.php`
- `app/Models/Training.php`
- `app/Models/TrainingSession.php`
- `app/Models/Venue.php`
- `app/Policies/TrainingImagePolicy.php`
- `app/Providers/AppServiceProvider.php`
- `app/Support/PublicMedia.php`
- `bin/php`
- `config/training.php`
- `database/factories/TrainingFactory.php`
- `resources/views/public/training.blade.php`
- `routes/console.php`
- `routes/web.php`
- `tests/TestCase.php`
