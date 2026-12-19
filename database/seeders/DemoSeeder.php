<?php

namespace Database\Seeders;

use App\Modules\ModuleManager;
use Illuminate\Database\Seeder;

/**
 * Fills the app with one made-up salon to show or try out:
 * `php artisan db:seed --class=DemoSeeder`.
 *
 * Each enabled module adds its own part from Modules\{Name}\Seeders\DemoSeeder,
 * in module priority order, so core knows no module. Running it again adds
 * nothing new.
 */
class DemoSeeder extends Seeder
{
    /**
     * Name of the demo salon. Module seeders find the salon by this name.
     */
    public const SALON_NAME = 'Salon Mây (demo)';

    /**
     * Password of every demo account. Demo data only: never seed it on a
     * server that real customers use.
     */
    public const PASSWORD = 'demo12345';

    /**
     * Domain of the demo accounts' email addresses.
     */
    public const EMAIL_DOMAIN = 'demo.salon.test';

    public function run(ModuleManager $modules): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        foreach ($modules->enabled() as $module) {
            $seeder = 'Modules\\'.$module->name.'\\Seeders\\DemoSeeder';

            if (class_exists($seeder)) {
                $this->call($seeder);
            }
        }
    }
}
