<?php

namespace Modules\Users\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\Concerns\ReadsDashboard;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesUsersWithRoles, ReadsDashboard, RefreshDatabase;

    public function test_admins_see_the_accounts_on_the_platform()
    {
        $this->seedRoles();
        $admin = $this->admin();
        User::factory()->unverified()->create(['name' => 'Newest person']);

        $widgets = $this->dashboardWidgets($this->actingAs($admin)->get(route('dashboard')));

        $this->assertSame(2, $widgets['users.total']['value']);
        $this->assertSame(1, $widgets['users.unverified']['value']);
        $this->assertSame('Newest person', $widgets['users.newest']['items'][0]['title']);
        $this->assertSame([1], array_column($widgets['users.per-role']['items'], 'value'));
    }

    public function test_salon_owners_do_not_see_platform_accounts()
    {
        $this->seedRoles();
        $salonId = (int) DB::table('salons')->insertGetId(['name' => 'Lotus Spa', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $owner = $this->userWithRole('salon-owner');
        DB::table('salon_user')->insert(['salon_id' => $salonId, 'user_id' => $owner->id]);

        $widgets = $this->dashboardWidgets($this->actingAs($owner)->get(route('dashboard')));

        $this->assertArrayNotHasKey('users.total', $widgets);
        $this->assertArrayNotHasKey('users.newest', $widgets);
    }
}
