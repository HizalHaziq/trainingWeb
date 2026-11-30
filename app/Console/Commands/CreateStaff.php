<?php

namespace App\Console\Commands;

use App\Enums\StaffRole;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CreateStaff extends Command
{
    protected $signature = 'app:create-staff {--local-admin : Generate a local-only administrator with private credential output}';

    protected $description = 'Provision a verified staff account using hidden password input';

    public function handle(): int
    {
        $localAdmin = (bool) $this->option('local-admin');

        if ($localAdmin && ! app()->environment('local')) {
            $this->error('Generated local administrators are only available in APP_ENV=local.');

            return self::FAILURE;
        }

        if ($localAdmin) {
            $name = 'Local Administrator';
            $email = 'admin@example.test';
            $role = StaffRole::SuperAdministrator->value;
            $password = Str::random(32).'aA1!';
            $confirmation = $password;
        } else {
            $name = $this->ask('Full name');
            $email = mb_strtolower(trim((string) $this->ask('Email address')));
            $roles = array_values(array_filter(array_column(StaffRole::cases(), 'value'), fn ($role) => $role !== StaffRole::Participant->value));
            $role = $this->choice('Staff role', $roles, StaffRole::TrainingAdministrator->value);
            $password = $this->secret('Password (12+ characters with upper/lowercase, number and symbol)');
            $confirmation = $this->secret('Confirm password');
        }

        $validator = Validator::make([
            'name' => $name, 'email' => $email, 'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($name, $email, $password, $role): void {
            $user = User::create(compact('name', 'email', 'password'));
            $user->forceFill(['email_verified_at' => now(), 'is_active' => true])->save();
            $user->syncRoles([$role]);
            AuditLog::create([
                'event' => 'staff.provisioned', 'subject_type' => User::class,
                'subject_id' => $user->id, 'metadata' => ['role' => $role, 'source' => 'trusted-console'],
            ]);
        });

        if ($localAdmin) {
            $directory = base_path('.runtime');
            if (! is_dir($directory)) {
                mkdir($directory, 0700, true);
            }
            $path = $directory.'/local-admin.txt';
            $previousMask = umask(0077);
            file_put_contents($path, "Local development only\nURL: ".url('/admin')."\nEmail: $email\nPassword: $password\n");
            chmod($path, 0600);
            umask($previousMask);
            $this->info('Generated credentials stored privately in .runtime/local-admin.txt.');
        }

        $this->info('Staff account created. Sign in at '.url('/admin').'.');

        return self::SUCCESS;
    }
}
