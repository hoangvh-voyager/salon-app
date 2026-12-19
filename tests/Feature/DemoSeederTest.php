<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\ModuleManager;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_one_demo_salon_with_branches_services_staff_and_accounts()
    {
        $this->seed(DemoSeeder::class);

        $salonId = DB::table('salons')->where('name', DemoSeeder::SALON_NAME)->value('id');

        $this->assertNotNull($salonId);
        $this->assertSame(2, DB::table('branches')->where('salon_id', $salonId)->count());
        $this->assertSame(21, DB::table('services')->where('salon_id', $salonId)->count());
        $this->assertSame(8, DB::table('staff_members')->where('salon_id', $salonId)->count());
        $this->assertSame(4, DB::table('salon_user')->where('salon_id', $salonId)->count());

        foreach (['salon-owner', 'salon-manager', 'receptionist', 'technician'] as $role) {
            $this->assertSame(1, User::role($role)->count(), "One demo account should have the {$role} role.");
        }

        $technicians = DB::table('staff_members')->where('salon_id', $salonId)->where('position', 'technician')->pluck('id');
        $this->assertCount(5, $technicians);

        foreach ($technicians as $id) {
            $this->assertGreaterThan(0, DB::table('staff_member_service')->where('staff_member_id', $id)->count());
        }
    }

    public function test_running_it_again_adds_nothing()
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(1, DB::table('salons')->count());
        $this->assertSame(2, DB::table('branches')->count());
        $this->assertSame(21, DB::table('services')->count());
        $this->assertSame(8, DB::table('staff_members')->count());
        $this->assertSame(4, User::count());
        $this->assertSame(
            DB::table('staff_member_service')->count(),
            DB::table('staff_member_service')->select('staff_member_id', 'service_id')->distinct()->get()->count(),
        );
    }

    public function test_the_demo_owner_can_sign_in_and_see_the_price_list()
    {
        $this->seed(DemoSeeder::class);

        $this->post(route('login.store'), [
            'email' => 'chu@'.DemoSeeder::EMAIL_DOMAIN,
            'password' => DemoSeeder::PASSWORD,
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();

        $this->get(route('admin.services.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('services.total', 21));
    }

    public function test_it_skips_the_part_of_a_disabled_module()
    {
        app(ModuleManager::class)->setEnabled('Staff', false, persist: false);

        $this->seed(DemoSeeder::class);

        $this->assertSame(21, DB::table('services')->count());
        $this->assertSame(0, DB::table('staff_members')->count());
    }
}
