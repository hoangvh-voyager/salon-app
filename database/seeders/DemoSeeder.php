<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\ModuleManager;
use App\Support\Authorization;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Fills the app with made-up salons to show or try out:
 * `php artisan db:seed --class=DemoSeeder`.
 *
 * Each enabled module adds its own part from Modules\{Name}\Seeders\DemoSeeder,
 * in module priority order, so core knows no module. A module seeder walks
 * SALONS, finds each salon with salonId() and keeps its own data under the
 * same keys. Running it again adds nothing new.
 *
 * No Faker here: the deploy guide runs this on staging, where dev packages
 * are not installed. Factories are for tests.
 */
class DemoSeeder extends Seeder
{
    /**
     * Name of the main demo salon, the one the docs walk through.
     */
    public const SALON_NAME = 'Salon Mây (demo)';

    /**
     * The demo salons by key. "trades" are the service categories each one
     * offers; module seeders use them to pick services and technicians.
     * Three salons, so you can check that one salon never sees another's
     * data.
     *
     * @var array<string, array{name: string, trades: list<string>}>
     */
    public const SALONS = [
        'may' => ['name' => self::SALON_NAME, 'trades' => ['Tóc', 'Nail']],
        'mai' => ['name' => 'Mai Nails (demo)', 'trades' => ['Nail']],
        'lotus' => ['name' => 'Lotus Spa (demo)', 'trades' => ['Spa', 'Tóc']],
    ];

    /**
     * Password of every demo account. Demo data only: never seed it on a
     * server that real customers use.
     */
    public const PASSWORD = 'demo12345';

    /**
     * Domain of the demo accounts' email addresses.
     */
    public const EMAIL_DOMAIN = 'demo.salon.test';

    /**
     * A platform admin, who belongs to no salon.
     */
    public const PLATFORM_ADMIN = 'admin';

    public function run(ModuleManager $modules): void
    {
        if (app()->isProduction() && ! config('admin.demo_data')) {
            throw new RuntimeException('DemoSeeder makes accounts with a password everyone knows. On a production server it only runs with ADMIN_DEMO_DATA=true (staging only).');
        }

        $this->call(RolesAndPermissionsSeeder::class);

        $admin = User::firstOrCreate(
            ['email' => self::email(self::PLATFORM_ADMIN)],
            ['name' => 'Quản trị nền tảng', 'password' => self::PASSWORD, 'email_verified_at' => now()],
        );
        $admin->syncRoles([Authorization::ADMIN]);

        foreach ($modules->enabled() as $module) {
            $seeder = 'Modules\\'.$module->name.'\\Seeders\\DemoSeeder';

            if (class_exists($seeder)) {
                $this->call($seeder);
            }
        }
    }

    /**
     * Email of a demo account: "chu@demo.salon.test" in the main salon,
     * "chu.mai@demo.salon.test" in the salon with key "mai".
     */
    public static function email(string $name, ?string $salonKey = null): string
    {
        $suffix = $salonKey === null || $salonKey === array_key_first(self::SALONS) ? '' : '.'.$salonKey;

        return $name.$suffix.'@'.self::EMAIL_DOMAIN;
    }

    /**
     * Id of a demo salon, or null when the Salons seeder has not made it.
     */
    public static function salonId(string $salonKey): ?int
    {
        $id = DB::table('salons')->where('name', self::SALONS[$salonKey]['name'])->value('id');

        return $id === null ? null : (int) $id;
    }
}
