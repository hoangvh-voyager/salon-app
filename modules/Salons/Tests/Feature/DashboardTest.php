<?php

namespace Modules\Salons\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\Concerns\ReadsDashboard;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesUsersWithRoles, ReadsDashboard, RefreshDatabase;

    private int $salonId;

    private int $branchId;

    private int $otherSalonId;

    private int $otherBranchId;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();

        $this->salonId = $this->insert('salons', ['name' => 'Lotus Spa', 'is_active' => true]);
        $this->branchId = $this->insert('branches', ['salon_id' => $this->salonId, 'name' => 'District 1', 'is_active' => true]);
        $this->insert('branches', ['salon_id' => $this->salonId, 'name' => 'District 3', 'is_active' => false]);
        $this->owner = $this->userWithRole('salon-owner');
        $this->insert('salon_user', ['salon_id' => $this->salonId, 'user_id' => $this->owner->id]);

        $this->otherSalonId = $this->insert('salons', ['name' => 'Mai Nails', 'is_active' => true]);
        $this->otherBranchId = $this->insert('branches', ['salon_id' => $this->otherSalonId, 'name' => 'Thu Duc', 'is_active' => true]);
        $this->insert('branches', ['salon_id' => $this->otherSalonId, 'name' => 'Go Vap', 'is_active' => true]);
    }

    public function test_the_owner_sees_their_salon_and_its_branches_only()
    {
        $response = $this->actingAs($this->owner)->get(route('dashboard'));
        $props = $this->dashboardProps($response);
        $widgets = $this->dashboardWidgets($response);

        $this->assertSame('Lotus Spa', $props['scope']['label']);
        $this->assertSame(['District 1', 'District 3'], array_column($props['scope']['branches'], 'name'));
        $this->assertSame(1, $widgets['salons.branches']['value']);
        $this->assertNotNull($widgets['salons.branches']['hint']);
        $this->assertSame(1, $widgets['salons.team']['value']);
        $this->assertFalse($widgets['salons.invite']['done']);
        $this->assertArrayHasKey('appointments.today', $widgets);
        $this->assertArrayNotHasKey('salons.count', $widgets);
    }

    public function test_a_branch_of_another_salon_is_not_a_filter()
    {
        $this->actingAs($this->owner);

        $this->assertNull($this->dashboardProps($this->get(route('dashboard', ['branch' => $this->otherBranchId])))['filters']['branch']);
        $this->assertSame($this->branchId, $this->dashboardProps($this->get(route('dashboard', ['branch' => $this->branchId])))['filters']['branch']);
    }

    public function test_a_super_admin_without_a_salon_sees_every_salon()
    {
        $response = $this->actingAs($this->superAdmin())->get(route('dashboard'));
        $widgets = $this->dashboardWidgets($response);

        $this->assertNull($this->dashboardProps($response)['scope']);
        $this->assertSame(2, $widgets['salons.count']['value']);
        $this->assertSame(4, $widgets['salons.all-branches']['value']);
        $this->assertSame(['Lotus Spa', 'Mai Nails'], array_column($widgets['salons.members-per-salon']['items'], 'label'));
        $this->assertArrayNotHasKey('salons.branches', $widgets);
        $this->assertArrayNotHasKey('appointments.today', $widgets);
    }

    public function test_a_manager_is_not_asked_to_do_what_they_cannot()
    {
        $manager = $this->userWithRole('salon-manager');
        $this->insert('salon_user', ['salon_id' => $this->salonId, 'user_id' => $manager->id]);

        $widgets = $this->dashboardWidgets($this->actingAs($manager)->get(route('dashboard')));

        $this->assertArrayHasKey('salons.branches', $widgets);
        $this->assertArrayHasKey('salons.team', $widgets);
        $this->assertArrayNotHasKey('salons.first-branch', $widgets);
        $this->assertArrayNotHasKey('salons.invite', $widgets);
    }

    public function test_salons_with_the_same_name_each_get_a_row()
    {
        $this->insert('salons', ['name' => 'Lotus Spa', 'is_active' => true]);

        $widgets = $this->dashboardWidgets($this->actingAs($this->superAdmin())->get(route('dashboard')));

        $this->assertSame(['Lotus Spa', 'Lotus Spa', 'Mai Nails'], array_column($widgets['salons.members-per-salon']['items'], 'label'));
    }

    public function test_platform_admins_do_not_see_salon_figures()
    {
        $widgets = $this->dashboardWidgets($this->actingAs($this->admin())->get(route('dashboard')));

        $this->assertArrayNotHasKey('salons.count', $widgets);
        $this->assertArrayNotHasKey('salons.branches', $widgets);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function insert(string $table, array $values): int
    {
        return (int) DB::table($table)->insertGetId([...$values, 'created_at' => now(), 'updated_at' => now()]);
    }
}
