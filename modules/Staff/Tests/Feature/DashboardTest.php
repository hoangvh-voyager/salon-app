<?php

namespace Modules\Staff\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Staff\Models\StaffMember;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\Concerns\ReadsDashboard;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesUsersWithRoles, ReadsDashboard, RefreshDatabase;

    private int $salonId;

    private int $district1;

    private int $district3;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();

        $this->salonId = $this->insert('salons', ['name' => 'Lotus Spa', 'is_active' => true]);
        $this->district1 = $this->insert('branches', ['salon_id' => $this->salonId, 'name' => 'District 1', 'is_active' => true]);
        $this->district3 = $this->insert('branches', ['salon_id' => $this->salonId, 'name' => 'District 3', 'is_active' => true]);
        $this->owner = $this->userWithRole('salon-owner');
        DB::table('salon_user')->insert(['salon_id' => $this->salonId, 'user_id' => $this->owner->id]);
    }

    public function test_the_owner_sees_who_works_where()
    {
        $this->staff('Lan', $this->district1, StaffMember::TECHNICIAN);
        $this->staff('Mai', $this->district1, StaffMember::RECEPTIONIST);
        $this->staff('Huy', $this->district3, StaffMember::TECHNICIAN);
        $this->staff('Old', $this->district3, StaffMember::TECHNICIAN, active: false);

        $widgets = $this->dashboardWidgets($this->actingAs($this->owner)->get(route('dashboard')));

        $this->assertSame(3, $widgets['staff.active']['value']);
        $this->assertSame('branch', $widgets['staff.active']['scope']);
        $this->assertSame(
            [['label' => 'District 1', 'value' => 2], ['label' => 'District 3', 'value' => 1]],
            $widgets['staff.by-branch']['items'],
        );
        $this->assertSame([2, 1, 0], array_column($widgets['staff.by-position']['items'], 'value'));
        $this->assertArrayNotHasKey('staff.empty-branches', $widgets);
    }

    public function test_the_branch_filter_narrows_the_staff_figures()
    {
        $this->staff('Lan', $this->district1, StaffMember::TECHNICIAN);
        $this->staff('Huy', $this->district3, StaffMember::TECHNICIAN);
        $this->staff('Mai', $this->district3, StaffMember::MANAGER);

        $widgets = $this->dashboardWidgets($this->actingAs($this->owner)->get(route('dashboard', ['branch' => $this->district3])));

        $this->assertSame(2, $widgets['staff.active']['value']);
        $this->assertSame([1, 0, 1], array_column($widgets['staff.by-position']['items'], 'value'));
    }

    public function test_gaps_are_flagged()
    {
        $this->staff('Lan', null, StaffMember::TECHNICIAN);
        $this->insert('services', ['salon_id' => $this->salonId, 'name' => 'Haircut', 'duration_minutes' => 30, 'price' => 100_000, 'is_active' => true]);

        $widgets = $this->dashboardWidgets($this->actingAs($this->owner)->get(route('dashboard')));

        $this->assertArrayHasKey('staff.unassigned', $widgets);
        $this->assertArrayHasKey('staff.empty-branches', $widgets);
        $this->assertArrayHasKey('staff.uncovered-services', $widgets);
    }

    public function test_the_branch_filter_does_not_change_setup_or_alerts()
    {
        $this->staff('Lan', null, StaffMember::TECHNICIAN);

        $all = $this->dashboardWidgets($this->actingAs($this->owner)->get(route('dashboard')));
        $filtered = $this->dashboardWidgets($this->actingAs($this->owner)->get(route('dashboard', ['branch' => $this->district1])));

        $this->assertSame(0, $filtered['staff.active']['value']);

        foreach (['staff.first', 'staff.unassigned', 'staff.empty-branches'] as $key) {
            $this->assertArrayHasKey($key, $filtered, $key);
            $this->assertSame($all[$key], $filtered[$key], $key);
        }
    }

    public function test_an_empty_salon_still_has_to_add_staff_when_a_branch_is_picked()
    {
        $widgets = $this->dashboardWidgets($this->actingAs($this->owner)->get(route('dashboard', ['branch' => $this->district1])));

        $this->assertFalse($widgets['staff.first']['done']);
    }

    public function test_paused_branches_are_not_flagged_as_empty()
    {
        DB::table('branches')->where('id', $this->district3)->update(['is_active' => false]);
        $this->staff('Lan', $this->district1, StaffMember::TECHNICIAN);

        $widgets = $this->dashboardWidgets($this->actingAs($this->owner)->get(route('dashboard')));

        $this->assertArrayNotHasKey('staff.empty-branches', $widgets);
        $this->assertArrayNotHasKey('staff.by-branch', $widgets);
    }

    public function test_a_paused_branch_with_staff_still_shows_in_the_breakdown()
    {
        DB::table('branches')->where('id', $this->district3)->update(['is_active' => false]);
        $this->staff('Lan', $this->district1, StaffMember::TECHNICIAN);
        $this->staff('Huy', $this->district3, StaffMember::TECHNICIAN);

        $widgets = $this->dashboardWidgets($this->actingAs($this->owner)->get(route('dashboard')));

        $this->assertSame(
            [['label' => 'District 1', 'value' => 1], ['label' => 'District 3', 'value' => 1]],
            $widgets['staff.by-branch']['items'],
        );
    }

    public function test_a_receptionist_is_not_asked_to_add_staff()
    {
        $receptionist = $this->userWithRole('receptionist');
        DB::table('salon_user')->insert(['salon_id' => $this->salonId, 'user_id' => $receptionist->id]);

        $widgets = $this->dashboardWidgets($this->actingAs($receptionist)->get(route('dashboard')));

        $this->assertArrayHasKey('staff.active', $widgets);
        $this->assertArrayNotHasKey('staff.first', $widgets);
    }

    public function test_staff_of_another_salon_are_not_counted()
    {
        $other = $this->insert('salons', ['name' => 'Mai Nails', 'is_active' => true]);
        $otherBranch = $this->insert('branches', ['salon_id' => $other, 'name' => 'Thu Duc', 'is_active' => true]);
        StaffMember::create(['salon_id' => $other, 'branch_id' => $otherBranch, 'name' => 'Ngoc', 'position' => StaffMember::TECHNICIAN, 'is_active' => true]);

        $widgets = $this->dashboardWidgets($this->actingAs($this->owner)->get(route('dashboard')));

        $this->assertSame(0, $widgets['staff.active']['value']);
        $this->assertSame([], $widgets['staff.by-position']['items']);
        $this->assertSame([0, 0], array_column($widgets['staff.by-branch']['items'], 'value'));
    }

    public function test_technicians_do_not_see_staff_figures()
    {
        $technician = $this->userWithRole('technician');
        DB::table('salon_user')->insert(['salon_id' => $this->salonId, 'user_id' => $technician->id]);

        $widgets = $this->dashboardWidgets($this->actingAs($technician)->get(route('dashboard')));

        $this->assertArrayNotHasKey('staff.active', $widgets);
    }

    private function staff(string $name, ?int $branchId, string $position, bool $active = true): void
    {
        StaffMember::create([
            'salon_id' => $this->salonId,
            'branch_id' => $branchId,
            'name' => $name,
            'position' => $position,
            'is_active' => $active,
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function insert(string $table, array $values): int
    {
        return (int) DB::table($table)->insertGetId([...$values, 'created_at' => now(), 'updated_at' => now()]);
    }
}
