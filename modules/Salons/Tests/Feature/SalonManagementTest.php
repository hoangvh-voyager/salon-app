<?php

namespace Modules\Salons\Tests\Feature;

use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Salons\Models\Salon;
use Modules\Salons\Services\SessionCurrentSalon;
use Modules\Salons\Support\SalonRoles;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class SalonManagementTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    public function test_guests_are_sent_to_login()
    {
        $this->get(route('admin.salons.index'))->assertRedirect(route('login'));
    }

    public function test_salon_owners_cannot_manage_salons()
    {
        $owner = $this->userWithRole(SalonRoles::OWNER);

        $this->actingAs($owner)
            ->get(route('admin.salons.index'))
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('admin.salons.store'), ['name' => 'Sneaky Spa'])
            ->assertForbidden();

        $this->assertDatabaseMissing('salons', ['name' => 'Sneaky Spa']);
    }

    public function test_a_super_admin_sees_the_salons_with_their_counts()
    {
        $salon = Salon::create(['name' => 'Lotus Spa', 'is_active' => true]);
        $salon->branches()->create(['name' => 'District 1', 'is_active' => true]);
        $salon->members()->attach($this->userWithRole(SalonRoles::OWNER)->id);
        Salon::create(['name' => 'Mai Nails', 'is_active' => true]);

        $this->actingAs($this->superAdmin())
            ->get(route('admin.salons.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Salons::salons/index')
                ->has('salons.data', 2)
                ->where('salons.data.0.name', 'Lotus Spa')
                ->where('salons.data.0.branches_count', 1)
                ->where('salons.data.0.members_count', 1)
                ->where('can.create', true));
    }

    public function test_creating_a_salon_opens_its_first_branch_and_adds_its_people()
    {
        $owner = $this->userWithRole(SalonRoles::OWNER);

        $this->actingAs($this->superAdmin())
            ->post(route('admin.salons.store'), [
                'name' => 'Lotus Spa',
                'phone' => '0909 000 111',
                'address' => '12 Le Loi, District 1',
                'is_active' => '1',
                'members' => [$owner->id],
            ])
            ->assertRedirect(route('admin.salons.index'));

        $salon = Salon::where('name', 'Lotus Spa')->firstOrFail();

        $this->assertTrue($salon->is_active);
        $this->assertSame(1, $salon->branches()->count());
        $this->assertTrue($salon->members()->whereKey($owner->id)->exists());
    }

    public function test_a_person_can_work_in_one_salon_only()
    {
        $owner = $this->userWithRole(SalonRoles::OWNER);
        $first = Salon::create(['name' => 'Lotus Spa', 'is_active' => true]);
        $first->members()->attach($owner->id);

        $this->actingAs($this->superAdmin())
            ->post(route('admin.salons.store'), [
                'name' => 'Mai Nails',
                'members' => [$owner->id],
            ])
            ->assertSessionHasErrors('members.0');

        // Saving the first salon again keeps its own people.
        $this->actingAs($this->superAdmin())
            ->put(route('admin.salons.update', $first), [
                'name' => 'Lotus Spa & Hair',
                'is_active' => '1',
                'members' => [$owner->id],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Lotus Spa & Hair', $first->fresh()?->name);
    }

    public function test_platform_accounts_cannot_join_a_salon()
    {
        $admin = $this->admin();
        $owner = $this->userWithRole(SalonRoles::OWNER);

        $this->actingAs($this->superAdmin())
            ->get(route('admin.salons.create'))
            ->assertInertia(fn ($page) => $page
                ->where('people', fn ($people) => collect($people)->pluck('id')->contains($owner->id)
                    && ! collect($people)->pluck('id')->contains($admin->id)));

        $this->actingAs($this->superAdmin())
            ->post(route('admin.salons.store'), [
                'name' => 'Lotus Spa',
                'members' => [$admin->id],
            ])
            ->assertSessionHasErrors('members.0');

        $this->assertDatabaseMissing('salons', ['name' => 'Lotus Spa']);
    }

    public function test_salon_input_is_validated()
    {
        $this->actingAs($this->superAdmin())
            ->post(route('admin.salons.store'), [
                'name' => '',
                'phone' => str_repeat('9', 40),
                'members' => [999999],
            ])
            ->assertSessionHasErrors(['name', 'phone', 'members.0']);
    }

    public function test_deleting_a_salon_removes_its_branches()
    {
        $salon = Salon::create(['name' => 'Lotus Spa', 'is_active' => true]);
        $branch = $salon->branches()->create(['name' => 'District 1', 'is_active' => true]);

        $this->actingAs($this->superAdmin())
            ->delete(route('admin.salons.destroy', $salon))
            ->assertRedirect();

        $this->assertModelMissing($salon);
        $this->assertModelMissing($branch);
    }

    public function test_a_super_admin_picks_the_salon_to_work_in()
    {
        $salon = Salon::create(['name' => 'Lotus Spa', 'is_active' => true]);

        $this->actingAs($this->superAdmin())
            ->post(route('admin.salons.select', $salon))
            ->assertRedirect()
            ->assertSessionHas(SessionCurrentSalon::SESSION_KEY, $salon->id);

        $this->get(route('admin.branches.index'))
            ->assertInertia(fn ($page) => $page->where('salon.name', 'Lotus Spa'));
    }

    public function test_a_switched_off_salon_cannot_be_picked()
    {
        $salon = Salon::create(['name' => 'Closed Spa', 'is_active' => false]);

        $this->actingAs($this->superAdmin())
            ->post(route('admin.salons.select', $salon))
            ->assertRedirect()
            ->assertSessionMissing(SessionCurrentSalon::SESSION_KEY);
    }

    public function test_nobody_works_in_a_salon_after_it_is_switched_off()
    {
        $salon = Salon::create(['name' => 'Lotus Spa', 'is_active' => true]);
        $owner = $this->memberOf($salon);
        $superAdmin = $this->superAdmin();

        $this->actingAs($superAdmin)->post(route('admin.salons.select', $salon));

        $salon->update(['is_active' => false]);

        $this->actingAs($owner)
            ->get(route('admin.branches.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('salon', null)->where('branches', null));

        $this->actingAs($owner)
            ->post(route('admin.branches.store'), ['name' => 'Second branch'])
            ->assertNotFound();

        $this->actingAs($superAdmin)
            ->get(route('admin.branches.index'))
            ->assertInertia(fn ($page) => $page->where('salon', null));

        $salon->update(['is_active' => true]);

        $this->actingAs($owner)
            ->get(route('admin.branches.index'))
            ->assertInertia(fn ($page) => $page->where('salon.name', 'Lotus Spa'));
    }

    public function test_salon_staff_cannot_switch_salons()
    {
        $own = Salon::create(['name' => 'Lotus Spa', 'is_active' => true]);
        $other = Salon::create(['name' => 'Mai Nails', 'is_active' => true]);
        $admin = $this->memberOf($own);

        $this->actingAs($admin)
            ->post(route('admin.salons.select', $other))
            ->assertForbidden();

        $this->actingAs($admin)
            ->withSession([SessionCurrentSalon::SESSION_KEY => $other->id])
            ->get(route('admin.branches.index'))
            ->assertInertia(fn ($page) => $page->where('salon.name', 'Lotus Spa'));
    }

    public function test_the_pages_are_gone_when_the_module_is_off()
    {
        $statuses = (string) tempnam(sys_get_temp_dir(), 'modules');
        $modules = new ModuleManager(new Filesystem, base_path('modules'), $statuses);
        $modules->setEnabled('Salons', false);
        $this->app->instance(ModuleManager::class, $modules);

        $user = $this->superAdmin();

        $this->actingAs($user)->get(route('admin.salons.index'))->assertNotFound();
        $this->actingAs($user)->get(route('admin.branches.index'))->assertNotFound();

        unlink($statuses);
    }

    private function memberOf(Salon $salon): User
    {
        $user = $this->userWithRole(SalonRoles::OWNER);
        $salon->members()->attach($user->id);

        return $user;
    }
}
