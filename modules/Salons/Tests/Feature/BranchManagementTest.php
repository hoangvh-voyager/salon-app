<?php

namespace Modules\Salons\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Salons\Models\Branch;
use Modules\Salons\Models\Salon;
use Modules\Salons\Support\SalonRoles;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class BranchManagementTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    private Salon $salon;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();

        $this->salon = Salon::create(['name' => 'Lotus Spa', 'is_active' => true]);
        $this->salon->branches()->create(['name' => 'District 1', 'is_active' => true]);
        $this->owner = $this->userWithRole(SalonRoles::OWNER);
        $this->salon->members()->attach($this->owner->id);
    }

    public function test_plain_users_cannot_open_branches()
    {
        $this->actingAs($this->member())
            ->get(route('admin.branches.index'))
            ->assertForbidden();
    }

    public function test_staff_only_see_the_branches_of_their_own_salon()
    {
        $other = Salon::create(['name' => 'Mai Nails', 'is_active' => true]);
        $other->branches()->create(['name' => 'Thu Duc', 'is_active' => true]);

        $this->actingAs($this->owner)
            ->get(route('admin.branches.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Salons::branches/index')
                ->where('salon.name', 'Lotus Spa')
                ->has('branches.data', 1)
                ->where('branches.data.0.name', 'District 1')
                ->where('can.create', true));
    }

    public function test_platform_admins_do_not_manage_branches()
    {
        $this->actingAs($this->admin())
            ->get(route('admin.branches.index'))
            ->assertForbidden();
    }

    public function test_an_owner_without_a_salon_gets_an_empty_page()
    {
        $owner = $this->userWithRole(SalonRoles::OWNER);

        $this->actingAs($owner)
            ->get(route('admin.branches.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('salon', null)
                ->where('branches', null)
                ->where('can.create', false));

        $this->actingAs($owner)
            ->get(route('admin.branches.create'))
            ->assertNotFound();
    }

    public function test_a_manager_sees_branches_but_cannot_change_them()
    {
        $manager = $this->userWithRole(SalonRoles::MANAGER);
        $this->salon->members()->attach($manager->id);
        $branch = Branch::where('salon_id', $this->salon->id)->firstOrFail();

        $this->actingAs($manager)
            ->get(route('admin.branches.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('branches.data', 1)
                ->where('branches.data.0.can.update', false)
                ->where('can.create', false));

        $this->actingAs($manager)
            ->put(route('admin.branches.update', $branch), ['name' => 'Renamed'])
            ->assertForbidden();
    }

    public function test_staff_add_a_branch_to_their_salon()
    {
        $this->actingAs($this->owner)
            ->post(route('admin.branches.store'), [
                'name' => 'District 3',
                'address' => '45 Vo Van Tan',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.branches.index'));

        $this->assertDatabaseHas('branches', [
            'salon_id' => $this->salon->id,
            'name' => 'District 3',
            'is_active' => true,
        ]);
    }

    public function test_branch_names_are_unique_within_a_salon_only()
    {
        $this->actingAs($this->owner)
            ->post(route('admin.branches.store'), ['name' => 'District 1'])
            ->assertSessionHasErrors('name');

        $other = Salon::create(['name' => 'Mai Nails', 'is_active' => true]);
        $otherOwner = $this->userWithRole(SalonRoles::OWNER);
        $other->members()->attach($otherOwner->id);

        $this->actingAs($otherOwner)
            ->post(route('admin.branches.store'), ['name' => 'District 1'])
            ->assertSessionHasNoErrors();
    }

    public function test_staff_cannot_touch_another_salons_branch()
    {
        $other = Salon::create(['name' => 'Mai Nails', 'is_active' => true]);
        $branch = $other->branches()->create(['name' => 'Thu Duc', 'is_active' => true]);

        $this->actingAs($this->owner)->get(route('admin.branches.edit', $branch))->assertForbidden();
        $this->actingAs($this->owner)->put(route('admin.branches.update', $branch), ['name' => 'Mine now'])->assertForbidden();
        $this->actingAs($this->owner)->delete(route('admin.branches.destroy', $branch))->assertForbidden();

        $this->assertSame('Thu Duc', $branch->fresh()?->name);
    }

    public function test_staff_rename_their_branch()
    {
        $branch = Branch::where('salon_id', $this->salon->id)->firstOrFail();

        $this->actingAs($this->owner)
            ->put(route('admin.branches.update', $branch), ['name' => 'Ben Thanh', 'is_active' => '1'])
            ->assertRedirect(route('admin.branches.index'));

        $this->assertSame('Ben Thanh', $branch->fresh()?->name);
    }

    public function test_the_last_branch_of_a_salon_stays()
    {
        $branch = Branch::where('salon_id', $this->salon->id)->firstOrFail();

        $this->actingAs($this->owner)
            ->delete(route('admin.branches.destroy', $branch))
            ->assertRedirect();

        $this->assertModelExists($branch);

        $second = $this->salon->branches()->create(['name' => 'District 3', 'is_active' => true]);

        $this->actingAs($this->owner)
            ->delete(route('admin.branches.destroy', $second))
            ->assertRedirect();

        $this->assertModelMissing($second);
    }
}
