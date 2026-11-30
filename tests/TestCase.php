<?php

namespace Tests;

use App\Enums\StaffRole;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\ConfigurationUrlParser;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $connection = $app['config']['database.default'];
        $configuration = (new ConfigurationUrlParser)->parseConfiguration(
            $app['config']["database.connections.$connection"] ?? [],
        );
        $database = $configuration['database'] ?? null;

        if (
            ! $app->environment('testing')
            || $connection !== 'mysql'
            || ($configuration['driver'] ?? null) !== 'mysql'
            || ! str_ends_with((string) $database, '_testing')
            || in_array((string) $database, ['company_training', 'company_training_staging'], true)
        ) {
            throw new \RuntimeException('Tests require a dedicated MySQL database ending in _testing.');
        }

        $originalPrivate = realpath($app->basePath('storage/app/private'));
        $originalPublic = realpath($app->basePath('storage/app/public'));
        $localRoot = (string) $app['config']->get('filesystems.disks.local.root');
        $publicRoot = (string) $app['config']->get('filesystems.disks.public.root');
        $resolvedLocalRoot = realpath($localRoot) ?: $localRoot;
        $resolvedPublicRoot = realpath($publicRoot) ?: $publicRoot;

        if (
            ($originalPrivate !== false && str_starts_with($resolvedLocalRoot, $originalPrivate))
            || ($originalPublic !== false && str_starts_with($resolvedPublicRoot, $originalPublic))
        ) {
            throw new \RuntimeException('Tests require isolated local and public filesystem roots outside storage/app.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    protected function staff(StaffRole $role = StaffRole::SuperAdministrator): User
    {
        if (Role::count() === 0) {
            $this->seed(RolePermissionSeeder::class);
        }
        if (Role::count() === 0) {
            $this->seed(RolePermissionSeeder::class);
        }
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    protected function imageUpload(string $name = 'synthetic.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/9f8AAAAASUVORK5CYII='));
    }

    protected function pdfUpload(string $name = 'synthetic.pdf'): UploadedFile
    {
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /Contents 4 0 R >>',
            "<< /Length 0 >>\nstream\n\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 5\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size 5 /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";

        return UploadedFile::fake()->createWithContent($name, $pdf);
    }
}
