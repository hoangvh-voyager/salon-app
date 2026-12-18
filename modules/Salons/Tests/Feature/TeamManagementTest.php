<?php

namespace Modules\Salons\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Modules\Salons\Models\Salon;
use Modules\Salons\Services\SessionCurrentSalon;
use Modules\Salons\Support\SalonRoles;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class TeamManagementTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    private Salon $salon;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();

        $this->salon = Salon::create(['name' => 'Lotus Spa', 'is_active' => true]);
        $this->owner = $this->memberOf($this->salon, SalonRoles::OWNER, ['name' => 'Lan Owner']);
    }

    public function test_guests_are_sent_to_login()
    {
        $this->get(route('admin.team.index'))->assertRedirect(route('login'));
    }

    public function test_people_without_team_permissions_cannot_open_the_team()
    {
        $this->actingAs($this->member())->get(route('admin.team.index'))->assertForbidden();
        $this->actingAs($this->admin())->get(route('admin.team.index'))->assertForbidden();

        $technician = $this->memberOf($this->salon, SalonRoles::TECHNICIAN);

        $this->actingAs($technician)->get(route('admin.team.index'))->assertForbidden();
        $this->actingAs($technician)->get(route('admin.services.index'))->assertOk();
    }

    public function test_salon_accounts_no_longer_see_every_user()
    {
        $this->actingAs($this->owner)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('admin.roles.index'))->assertForbidden();
    }

    public function test_an_owner_sees_only_their_own_team()
    {
        $this->memberOf($this->salon, SalonRoles::RECEPTIONIST, ['name' => 'Mai Reception']);
        $this->memberOf(Salon::create(['name' => 'Mai Nails', 'is_active' => true]), SalonRoles::OWNER, ['name' => 'Other Owner']);

        $this->actingAs($this->owner)
            ->get(route('admin.team.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Salons::team/index')
                ->where('salon.name', 'Lotus Spa')
                ->has('members.data', 2)
                ->where('members.data.0.name', 'Lan Owner')
                ->where('members.data.0.role', SalonRoles::OWNER)
                ->where('members.data.0.is_self', true)
                ->where('members.data.0.can.delete', false)
                ->where('members.data.1.name', 'Mai Reception')
                ->where('members.data.1.role', SalonRoles::RECEPTIONIST)
                ->where('members.data.1.can.update', true)
                ->where('members.data.1.can.delete', true)
                ->where('can.create', true));
    }

    public function test_an_owner_adds_a_person_to_their_salon()
    {
        $this->actingAs($this->owner)
            ->post(route('admin.team.store'), [
                'name' => 'Nguyen Thi Hoa',
                'email' => 'hoa@example.com',
                'password' => 'secret-password-123',
                'password_confirmation' => 'secret-password-123',
                'role' => SalonRoles::RECEPTIONIST,
            ])
            ->assertRedirect(route('admin.team.index'));

        $hoa = User::where('email', 'hoa@example.com')->firstOrFail();

        $this->assertTrue($hoa->hasRole(SalonRoles::RECEPTIONIST));
        $this->assertNotNull($hoa->email_verified_at);
        $this->assertDatabaseHas('salon_user', ['salon_id' => $this->salon->id, 'user_id' => $hoa->id]);
    }

    public function test_only_salon_roles_can_be_handed_out()
    {
        foreach (['admin', 'super-admin', 'user'] as $role) {
            $this->actingAs($this->owner)
                ->post(route('admin.team.store'), [
                    'name' => 'Sneaky',
                    'email' => "sneaky-{$role}@example.com",
                    'password' => 'secret-password-123',
                    'password_confirmation' => 'secret-password-123',
                    'role' => $role,
                ])
                ->assertSessionHasErrors('role');
        }

        $this->assertSame(0, User::where('name', 'Sneaky')->count());
    }

    public function test_a_manager_sees_the_team_but_cannot_change_it()
    {
        $manager = $this->memberOf($this->salon, SalonRoles::MANAGER);
        $technician = $this->memberOf($this->salon, SalonRoles::TECHNICIAN);

        $this->actingAs($manager)
            ->get(route('admin.team.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('members.data', 3)
                ->where('can.create', false)
                ->where('members.data.0.can.update', false));

        $this->actingAs($manager)->get(route('admin.team.create'))->assertForbidden();
        $this->actingAs($manager)->get(route('admin.team.edit', $technician))->assertForbidden();
        $this->actingAs($manager)->delete(route('admin.team.destroy', $technician))->assertForbidden();
        $this->actingAs($manager)
            ->put(route('admin.team.update', $technician), [
                'name' => $technician->name,
                'email' => $technician->email,
                'role' => SalonRoles::OWNER,
            ])
            ->assertForbidden();

        $this->assertTrue($technician->fresh()?->hasRole(SalonRoles::TECHNICIAN));
    }

    public function test_an_owner_cannot_touch_people_outside_their_salon()
    {
        $stranger = $this->memberOf(Salon::create(['name' => 'Mai Nails', 'is_active' => true]), SalonRoles::TECHNICIAN);
        $platform = $this->admin();
        // An older setup could have put a platform account inside a salon.
        $this->salon->members()->attach($platform->id);

        foreach ([$stranger, $platform] as $person) {
            $this->actingAs($this->owner)->get(route('admin.team.edit', $person))->assertForbidden();
            $this->actingAs($this->owner)
                ->put(route('admin.team.update', $person), [
                    'name' => 'Taken over',
                    'email' => $person->email,
                    'role' => SalonRoles::TECHNICIAN,
                ])
                ->assertForbidden();
            $this->actingAs($this->owner)->delete(route('admin.team.destroy', $person))->assertForbidden();

            $this->assertModelExists($person);
            $this->assertNotSame('Taken over', $person->fresh()?->name);
        }
    }

    public function test_an_owner_changes_a_role_and_keeps_the_password()
    {
        $technician = $this->memberOf($this->salon, SalonRoles::TECHNICIAN);
        $hash = $technician->password;

        $this->actingAs($this->owner)
            ->put(route('admin.team.update', $technician), [
                'name' => 'Promoted Person',
                'email' => $technician->email,
                'password' => '',
                'password_confirmation' => '',
                'role' => SalonRoles::MANAGER,
            ])
            ->assertRedirect(route('admin.team.index'));

        $technician->refresh();

        $this->assertSame('Promoted Person', $technician->name);
        $this->assertSame($hash, $technician->password);
        $this->assertTrue($technician->hasRole(SalonRoles::MANAGER));
        $this->assertFalse($technician->hasRole(SalonRoles::TECHNICIAN));
    }

    public function test_an_owner_sets_a_new_password()
    {
        $technician = $this->memberOf($this->salon, SalonRoles::TECHNICIAN);

        $this->actingAs($this->owner)
            ->put(route('admin.team.update', $technician), [
                'name' => $technician->name,
                'email' => $technician->email,
                'password' => 'brand-new-password-1',
                'password_confirmation' => 'brand-new-password-1',
                'role' => SalonRoles::TECHNICIAN,
            ])
            ->assertRedirect(route('admin.team.index'));

        $this->assertTrue(Hash::check('brand-new-password-1', (string) $technician->fresh()?->password));
    }

    public function test_nobody_changes_their_own_role_or_removes_themselves()
    {
        $this->actingAs($this->owner)
            ->put(route('admin.team.update', $this->owner), [
                'name' => 'Lan',
                'email' => $this->owner->email,
                'role' => SalonRoles::TECHNICIAN,
            ])
            ->assertRedirect(route('admin.team.index'));

        $this->assertTrue($this->owner->fresh()?->hasRole(SalonRoles::OWNER));
        $this->assertSame('Lan', $this->owner->fresh()?->name);

        $this->actingAs($this->owner)
            ->delete(route('admin.team.destroy', $this->owner))
            ->assertRedirect();

        $this->assertModelExists($this->owner);
    }

    public function test_a_salon_keeps_its_last_owner()
    {
        $superAdmin = $this->superAdmin();
        $session = [SessionCurrentSalon::SESSION_KEY => $this->salon->id];

        $this->actingAs($superAdmin)
            ->withSession($session)
            ->put(route('admin.team.update', $this->owner), [
                'name' => $this->owner->name,
                'email' => $this->owner->email,
                'role' => SalonRoles::MANAGER,
            ])
            ->assertRedirect();

        $this->assertTrue($this->owner->fresh()?->hasRole(SalonRoles::OWNER));

        $this->actingAs($superAdmin)
            ->withSession($session)
            ->delete(route('admin.team.destroy', $this->owner))
            ->assertRedirect();

        $this->assertModelExists($this->owner);

        // With a second owner, the first one can go.
        $this->memberOf($this->salon, SalonRoles::OWNER);

        $this->actingAs($superAdmin)
            ->withSession($session)
            ->delete(route('admin.team.destroy', $this->owner))
            ->assertRedirect();

        $this->assertModelMissing($this->owner);
    }

    public function test_removing_a_person_deletes_their_account()
    {
        $technician = $this->memberOf($this->salon, SalonRoles::TECHNICIAN);

        $this->actingAs($this->owner)
            ->delete(route('admin.team.destroy', $technician))
            ->assertRedirect();

        $this->assertModelMissing($technician);
        $this->assertDatabaseMissing('salon_user', ['user_id' => $technician->id]);
    }

    public function test_a_super_admin_adds_the_first_owner_of_the_salon_they_picked()
    {
        $salon = Salon::create(['name' => 'Mai Nails', 'is_active' => true]);

        $this->actingAs($this->superAdmin())
            ->withSession([SessionCurrentSalon::SESSION_KEY => $salon->id])
            ->post(route('admin.team.store'), [
                'name' => 'Mai Owner',
                'email' => 'mai@example.com',
                'password' => 'secret-password-123',
                'password_confirmation' => 'secret-password-123',
                'role' => SalonRoles::OWNER,
            ])
            ->assertRedirect(route('admin.team.index'));

        $mai = User::where('email', 'mai@example.com')->firstOrFail();

        $this->assertDatabaseHas('salon_user', ['salon_id' => $salon->id, 'user_id' => $mai->id]);
        $this->assertTrue($mai->hasRole(SalonRoles::OWNER));
    }

    public function test_adding_a_person_needs_a_salon()
    {
        $this->actingAs($this->superAdmin())
            ->get(route('admin.team.create'))
            ->assertNotFound();

        $this->actingAs($this->superAdmin())
            ->post(route('admin.team.store'), [
                'name' => 'Nobody',
                'email' => 'nobody@example.com',
                'password' => 'secret-password-123',
                'password_confirmation' => 'secret-password-123',
                'role' => SalonRoles::OWNER,
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'nobody@example.com']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function memberOf(Salon $salon, string $role, array $attributes = []): User
    {
        $user = $this->userWithRole($role, $attributes);
        $salon->members()->attach($user->id);

        return $user;
    }
}
