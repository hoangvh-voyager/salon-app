<?php

namespace Modules\Staff\Tests\Feature;

use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Staff\Models\StaffMember;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    private int $salonId;

    private int $branchId;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();

        $this->salonId = $this->insert('salons', ['name' => 'Lotus Spa', 'is_active' => true]);
        $this->branchId = $this->insert('branches', ['salon_id' => $this->salonId, 'name' => 'District 1', 'is_active' => true]);
        $this->owner = $this->userWithRole('salon-owner');
        DB::table('salon_user')->insert(['salon_id' => $this->salonId, 'user_id' => $this->owner->id]);
    }

    public function test_plain_users_cannot_open_staff()
    {
        $this->actingAs($this->member())
            ->get(route('admin.staff.index'))
            ->assertForbidden();
    }

    public function test_staff_add_a_person_with_a_branch_and_services()
    {
        $haircut = $this->service($this->salonId, 'Haircut');
        $color = $this->service($this->salonId, 'Hair color');

        $this->actingAs($this->owner)
            ->post(route('admin.staff.store'), [
                'name' => 'Nguyen Thi Lan',
                'phone' => '0909 123 456',
                'position' => StaffMember::TECHNICIAN,
                'branch_id' => (string) $this->branchId,
                'hired_on' => '2026-03-01',
                'is_active' => '1',
                'services' => [$haircut, $color],
            ])
            ->assertRedirect(route('admin.staff.index'));

        $member = StaffMember::where('name', 'Nguyen Thi Lan')->firstOrFail();

        $this->assertSame($this->salonId, $member->salon_id);
        $this->assertSame($this->branchId, $member->branch_id);
        $this->assertSame('2026-03-01', $member->hired_on?->toDateString());
        $this->assertEqualsCanonicalizing(
            [$haircut, $color],
            DB::table('staff_member_service')->where('staff_member_id', $member->id)->pluck('service_id')->map(fn ($id) => (int) $id)->all(),
        );
    }

    public function test_branches_and_services_of_another_salon_are_rejected()
    {
        $otherSalon = $this->insert('salons', ['name' => 'Mai Nails', 'is_active' => true]);
        $otherBranch = $this->insert('branches', ['salon_id' => $otherSalon, 'name' => 'Thu Duc', 'is_active' => true]);
        $otherService = $this->service($otherSalon, 'Pedicure');

        $this->actingAs($this->owner)
            ->post(route('admin.staff.store'), [
                'name' => 'Tran Van Minh',
                'position' => 'astronaut',
                'branch_id' => (string) $otherBranch,
                'services' => [$otherService],
            ])
            ->assertSessionHasErrors(['position', 'branch_id', 'services']);

        $this->assertDatabaseMissing('staff_members', ['name' => 'Tran Van Minh']);
    }

    public function test_the_list_shows_branch_names_and_service_counts()
    {
        $member = $this->staffMember($this->salonId, 'Nguyen Thi Lan', $this->branchId);
        DB::table('staff_member_service')->insert([
            'staff_member_id' => $member->id,
            'service_id' => $this->service($this->salonId, 'Haircut'),
        ]);
        $this->staffMember($this->insert('salons', ['name' => 'Mai Nails', 'is_active' => true]), 'Someone else', null);

        $this->actingAs($this->owner)
            ->get(route('admin.staff.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Staff::staff/index')
                ->has('staff.data', 1)
                ->where('staff.data.0.name', 'Nguyen Thi Lan')
                ->where('staff.data.0.branch', 'District 1')
                ->where('staff.data.0.services_count', 1));
    }

    public function test_updating_replaces_the_services()
    {
        $haircut = $this->service($this->salonId, 'Haircut');
        $facial = $this->service($this->salonId, 'Facial');
        $member = $this->staffMember($this->salonId, 'Nguyen Thi Lan', null);
        DB::table('staff_member_service')->insert(['staff_member_id' => $member->id, 'service_id' => $haircut]);

        $this->actingAs($this->owner)
            ->put(route('admin.staff.update', $member), [
                'name' => 'Nguyen Thi Lan',
                'position' => StaffMember::MANAGER,
                'is_active' => '1',
                'services' => [$facial],
            ])
            ->assertRedirect(route('admin.staff.index'));

        $this->assertSame(StaffMember::MANAGER, $member->fresh()?->position);
        $this->assertSame(
            [$facial],
            DB::table('staff_member_service')->where('staff_member_id', $member->id)->pluck('service_id')->map(fn ($id) => (int) $id)->all(),
        );
    }

    public function test_saving_a_person_keeps_services_that_are_off_sale()
    {
        $haircut = $this->service($this->salonId, 'Haircut');
        $facial = $this->service($this->salonId, 'Facial');
        DB::table('services')->where('id', $facial)->update(['is_active' => false]);

        $member = $this->staffMember($this->salonId, 'Nguyen Thi Lan', $this->branchId);
        DB::table('staff_member_service')->insert([
            ['staff_member_id' => $member->id, 'service_id' => $haircut],
            ['staff_member_id' => $member->id, 'service_id' => $facial],
        ]);

        // The form only lists services on sale, so it sends the haircut alone.
        $this->actingAs($this->owner)
            ->put(route('admin.staff.update', $member), [
                'name' => 'Nguyen Thi Lan',
                'position' => StaffMember::TECHNICIAN,
                'is_active' => '1',
                'services' => [$haircut],
            ])
            ->assertRedirect(route('admin.staff.index'));

        $this->assertEqualsCanonicalizing(
            [$haircut, $facial],
            DB::table('staff_member_service')->where('staff_member_id', $member->id)->pluck('service_id')->map(fn ($id) => (int) $id)->all(),
        );
    }

    public function test_staff_cannot_touch_another_salons_people()
    {
        $other = $this->staffMember($this->insert('salons', ['name' => 'Mai Nails', 'is_active' => true]), 'Someone else', null);

        $this->actingAs($this->owner)->get(route('admin.staff.edit', $other))->assertForbidden();
        $this->actingAs($this->owner)->delete(route('admin.staff.destroy', $other))->assertForbidden();

        $this->assertModelExists($other);
    }

    public function test_removing_a_person_removes_their_service_links()
    {
        $member = $this->staffMember($this->salonId, 'Nguyen Thi Lan', null);
        DB::table('staff_member_service')->insert(['staff_member_id' => $member->id, 'service_id' => $this->service($this->salonId, 'Haircut')]);

        $this->actingAs($this->owner)
            ->delete(route('admin.staff.destroy', $member))
            ->assertRedirect();

        $this->assertModelMissing($member);
        $this->assertDatabaseMissing('staff_member_service', ['staff_member_id' => $member->id]);
    }

    public function test_the_page_is_gone_when_the_module_is_off()
    {
        $statuses = (string) tempnam(sys_get_temp_dir(), 'modules');
        $modules = new ModuleManager(new Filesystem, base_path('modules'), $statuses);
        $modules->setEnabled('Staff', false);
        $this->app->instance(ModuleManager::class, $modules);

        $this->actingAs($this->superAdmin())
            ->get(route('admin.staff.index'))
            ->assertNotFound();

        unlink($statuses);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function insert(string $table, array $values): int
    {
        return (int) DB::table($table)->insertGetId([...$values, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function service(int $salonId, string $name): int
    {
        return $this->insert('services', [
            'salon_id' => $salonId,
            'name' => $name,
            'duration_minutes' => 30,
            'price' => 100000,
            'is_active' => true,
        ]);
    }

    private function staffMember(int $salonId, string $name, ?int $branchId): StaffMember
    {
        return StaffMember::create([
            'salon_id' => $salonId,
            'branch_id' => $branchId,
            'name' => $name,
            'position' => StaffMember::TECHNICIAN,
            'is_active' => true,
        ]);
    }
}
