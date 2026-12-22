<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Authorization;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database: roles and the super admin anywhere;
     * on a local machine also the demo salons and some plain users.
     */
    public function run(): void
    {
        if (app()->isProduction() && config('admin.seed.password') === 'password') {
            throw new RuntimeException('Set ADMIN_PASSWORD in .env before seeding a production server: the default password is public.');
        }

        $this->call(RolesAndPermissionsSeeder::class);

        $admin = User::firstOrCreate(
            ['email' => config('admin.seed.email')],
            [
                'name' => config('admin.seed.name'),
                'password' => config('admin.seed.password'),
                'email_verified_at' => now(),
            ],
        );

        $admin->assignRole(Authorization::SUPER_ADMIN);

        if (app()->isLocal()) {
            $this->call(DemoSeeder::class);

            User::factory(24)->create()->each(
                fn (User $user) => $user->assignRole(Authorization::USER),
            );
        }
    }
}
