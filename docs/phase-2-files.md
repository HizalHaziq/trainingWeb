# Phase 2 file manifest

The repository was still entirely untracked after Phase 1, so ordinary Git diff output cannot identify a Phase 1 baseline. New paths below are compared with the saved Phase 1 manifest; modified paths identify the existing foundation files changed for Phase 2. Vendor packages, built output, credentials, runtime logs/screenshots and uploaded Storage files are ignored.

## Created (47)

- `app/Filament/Forms/SafeImageUpload.php`
- `app/Filament/Resources/Banners/BannerResource.php`
- `app/Filament/Resources/Banners/Pages/CreateBanner.php`
- `app/Filament/Resources/Banners/Pages/EditBanner.php`
- `app/Filament/Resources/Banners/Pages/ListBanners.php`
- `app/Filament/Resources/TrainingCategories/Pages/ManageTrainingCategories.php`
- `app/Filament/Resources/TrainingCategories/TrainingCategoryResource.php`
- `app/Filament/Resources/Trainings/Pages/CreateTraining.php`
- `app/Filament/Resources/Trainings/Pages/EditTraining.php`
- `app/Filament/Resources/Trainings/Pages/ListTrainings.php`
- `app/Filament/Resources/Trainings/RelationManagers/SessionsRelationManager.php`
- `app/Filament/Resources/Trainings/TrainingResource.php`
- `app/Http/Controllers/PublicSiteController.php`
- `app/Http/Controllers/TrainingController.php`
- `app/Http/Requests/CatalogueRequest.php`
- `app/Livewire/TrainingCatalogue.php`
- `app/Observers/CatalogueObserver.php`
- `app/Rules/SafePublicUrl.php`
- `app/Rules/SafeRasterImage.php`
- `app/Support/Myr.php`
- `app/Support/PublicMedia.php`
- `app/Support/TrainingImages.php`
- `app/View/Composers/PublicLayoutComposer.php`
- `database/factories/BannerFactory.php`
- `database/migrations/2026_10_28_062430_add_public_catalogue_fields_to_trainings_and_banners.php`
- `database/seeders/PublicCatalogueSeeder.php`
- `docs/phase-2-files.md`
- `docs/phase-2-report.md`
- `public/images/demo/fire-safety.webp`
- `public/images/demo/first-aid.webp`
- `public/images/demo/workplace-training.webp`
- `public/images/public-logo.svg`
- `public/images/training-fallback.svg`
- `resources/views/components/public-layout.blade.php`
- `resources/views/components/training-card.blade.php`
- `resources/views/livewire/training-catalogue.blade.php`
- `resources/views/public/catalogue.blade.php`
- `resources/views/public/coming-soon.blade.php`
- `resources/views/public/home.blade.php`
- `resources/views/public/information.blade.php`
- `resources/views/public/training.blade.php`
- `tests/Feature/BannerAdministrationTest.php`
- `tests/Feature/PublicMediaTest.php`
- `tests/Feature/PublicWebsiteTest.php`
- `tests/Feature/TrainingAdministrationTest.php`
- `tests/Feature/TrainingCatalogueTest.php`
- `tests/Fixtures/synthetic.jpg`

## Modified (16)

- `.env.example`
- `README.md`
- `app/Http/Middleware/SecurityHeaders.php`
- `app/Models/Banner.php`
- `app/Models/Training.php`
- `app/Models/TrainingSession.php`
- `app/Policies/BannerPolicy.php`
- `app/Providers/AppServiceProvider.php`
- `app/Providers/Filament/AdminPanelProvider.php`
- `bootstrap/app.php`
- `config/training.php`
- `resources/css/app.css`
- `resources/js/app.js`
- `routes/web.php`
- `tests/Feature/AuthenticationTest.php`
- `tests/TestCase.php`

No existing source files were deleted. No Composer/npm dependency manifest or lockfile was changed.
