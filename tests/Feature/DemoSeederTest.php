<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\ModuleManager;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Branches, services, staff and accounts expected in each demo salon.
     *
     * @var array<string, array{0: int, 1: int, 2: int, 3: int}>
     */
    private const COUNTS = [
        'may' => [2, 21, 8, 4],
        'mai' => [1, 11, 4, 3],
        'lotus' => [2, 18, 7, 4],
    ];

    public function test_it_creates_three_salons_with_branches_services_staff_and_accounts()
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(3, DB::table('salons')->count());

        foreach (self::COUNTS as $key => [$branches, $services, $staff, $accounts]) {
            $salonId = DemoSeeder::salonId($key);

            $this->assertNotNull($salonId, "Salon {$key} should exist.");
            $this->assertSame($branches, DB::table('branches')->where('salon_id', $salonId)->count(), "{$key} branches");
            $this->assertSame($services, DB::table('services')->where('salon_id', $salonId)->count(), "{$key} services");
            $this->assertSame($staff, DB::table('staff_members')->where('salon_id', $salonId)->count(), "{$key} staff");
            $this->assertSame($accounts, DB::table('salon_user')->where('salon_id', $salonId)->count(), "{$key} accounts");
            $this->assertGreaterThan(0, DB::table('audit_logs')->where('salon_id', $salonId)->count(), "{$key} activity log");

            $technicians = DB::table('staff_members')->where('salon_id', $salonId)->where('position', 'technician')->pluck('id');

            foreach ($technicians as $id) {
                $this->assertGreaterThan(0, DB::table('staff_member_service')->where('staff_member_id', $id)->count());
            }
        }

        $this->assertTrue(User::where('email', DemoSeeder::email('admin'))->firstOrFail()->hasRole('admin'));
        $this->assertSame(0, DB::table('salon_user')->where('user_id', User::where('email', DemoSeeder::email('admin'))->value('id'))->count());
    }

    public function test_technicians_only_do_services_of_their_own_salon()
    {
        $this->seed(DemoSeeder::class);

        $mixed = DB::table('staff_member_service')
            ->join('staff_members', 'staff_members.id', '=', 'staff_member_service.staff_member_id')
            ->join('services', 'services.id', '=', 'staff_member_service.service_id')
            ->whereColumn('staff_members.salon_id', '!=', 'services.salon_id')
            ->count();

        $this->assertSame(0, $mixed);
    }

    public function test_running_it_again_adds_nothing()
    {
        $this->seed(DemoSeeder::class);

        $tables = ['salons', 'branches', 'services', 'staff_members', 'staff_member_service', 'salon_user', 'audit_logs', 'users'];
        $before = array_map(fn (string $table) => DB::table($table)->count(), $tables);

        $this->seed(DemoSeeder::class);

        $this->assertSame($before, array_map(fn (string $table) => DB::table($table)->count(), $tables));
    }

    public function test_each_owner_signs_in_and_sees_only_their_own_salon()
    {
        $this->seed(DemoSeeder::class);

        foreach (self::COUNTS as $key => [, $services]) {
            $this->post(route('login.store'), [
                'email' => DemoSeeder::email('chu', $key),
                'password' => DemoSeeder::PASSWORD,
            ])->assertRedirect(route('dashboard', absolute: false));

            $this->get(route('admin.services.index'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->where('services.total', $services));

            $this->get(route('admin.audit.index'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('salon.id', DemoSeeder::salonId($key))
                    ->where('logs.total', DB::table('audit_logs')->where('salon_id', DemoSeeder::salonId($key))->count()));

            $this->post(route('logout'));
        }
    }

    public function test_main_salon_accounts_keep_their_short_emails()
    {
        $this->assertSame('chu@demo.salon.test', DemoSeeder::email('chu', 'may'));
        $this->assertSame('chu.mai@demo.salon.test', DemoSeeder::email('chu', 'mai'));
    }

    public function test_it_skips_the_part_of_a_disabled_module()
    {
        app(ModuleManager::class)->setEnabled('Staff', false, persist: false);

        $this->seed(DemoSeeder::class);

        $this->assertSame(50, DB::table('services')->count());
        $this->assertSame(0, DB::table('staff_members')->count());
    }

    public function test_the_database_seeder_adds_the_demo_salons_only_on_a_local_machine()
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, DB::table('salons')->count());

        $this->app['env'] = 'local';
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, DB::table('salons')->count());
    }

    public function test_the_demo_seeder_refuses_to_run_on_production_unless_allowed()
    {
        $this->app['env'] = 'production';

        try {
            $this->runSeeder(DemoSeeder::class);
            $this->fail('DemoSeeder should refuse to run on production.');
        } catch (RuntimeException) {
            // Expected.
        }

        $this->assertSame(0, DB::table('salons')->count());
        $this->assertSame(0, User::query()->where('email', 'like', '%@'.DemoSeeder::EMAIL_DOMAIN)->count());

        config(['admin.demo_data' => true]);
        $this->runSeeder(DemoSeeder::class);

        $this->assertSame(3, DB::table('salons')->count());
    }

    public function test_the_database_seeder_refuses_the_default_admin_password_on_production()
    {
        $this->app['env'] = 'production';
        config(['admin.seed.password' => 'password']);

        try {
            $this->runSeeder(DatabaseSeeder::class);
            $this->fail('DatabaseSeeder should refuse the default password on production.');
        } catch (RuntimeException) {
            // Expected.
        }

        $this->assertSame(0, User::query()->count());

        config(['admin.seed.password' => 'a-long-and-private-password']);
        $this->runSeeder(DatabaseSeeder::class);

        $this->assertSame(1, User::query()->count());
    }

    /**
     * Runs a seeder directly. On production `db:seed` asks for confirmation,
     * which a test can't give, so $this->seed() would not run it at all.
     *
     * @param  class-string<Seeder>  $class
     */
    private function runSeeder(string $class): void
    {
        $this->app->make($class)->setContainer($this->app)->__invoke();
    }
}
