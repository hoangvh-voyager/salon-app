<?php

namespace Modules\Roles\Tests\Feature;

use App\Support\Authorization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    public function test_admins_can_see_roles_but_not_change_them()
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Roles::roles/index')
                // The 3 system roles and the 4 salon roles of the Salons module.
                ->has('roles', 7)
                ->where('can.create', false));

        $this->actingAs($admin)->get(route('admin.roles.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.roles.store'), ['name' => 'editor'])->assertForbidden();
    }

    public function test_plain_users_cannot_see_roles()
    {
        $this->actingAs($this->member())->get(route('admin.roles.index'))->assertForbidden();
    }

    public function test_a_super_admin_can_create_a_role_with_permissions()
    {
        $this->actingAs($this->superAdmin())
            ->post(route('admin.roles.store'), [
                'name' => 'content-editor',
                'permissions' => ['users.view', 'users.update'],
            ])
            ->assertRedirect(route('admin.roles.index'));

        $role = Role::findByName('content-editor');

        $this->assertEqualsCanonicalizing(['users.view', 'users.update'], $role->permissions->pluck('name')->all());
    }

    public function test_role_names_and_permissions_are_validated()
    {
        $this->actingAs($this->superAdmin())
            ->post(route('admin.roles.store'), [
                'name' => 'Not Valid',
                'permissions' => ['launch.rockets'],
            ])
            ->assertSessionHasErrors(['name', 'permissions.0']);
    }

    public function test_system_roles_keep_their_name_and_cannot_be_deleted()
    {
        $boss = $this->superAdmin();
        $admin = Role::findByName(Authorization::ADMIN);

        $this->actingAs($boss)->put(route('admin.roles.update', $admin), [
            'name' => 'renamed',
            'permissions' => ['users.view'],
        ])->assertRedirect();

        $admin->refresh();
        $this->assertSame(Authorization::ADMIN, $admin->name);
        $this->assertSame(['users.view'], $admin->permissions->pluck('name')->all());

        $this->actingAs($boss)->delete(route('admin.roles.destroy', $admin))->assertForbidden();
        $this->assertModelExists($admin);
    }

    public function test_the_super_admin_role_cannot_be_edited()
    {
        $role = Role::findByName(Authorization::SUPER_ADMIN);

        $this->actingAs($this->superAdmin())
            ->get(route('admin.roles.edit', $role))
            ->assertForbidden();
    }

    public function test_custom_roles_can_be_deleted()
    {
        $role = Role::create(['name' => 'temporary', 'guard_name' => 'web']);

        $this->actingAs($this->superAdmin())
            ->delete(route('admin.roles.destroy', $role))
            ->assertRedirect();

        $this->assertModelMissing($role);
    }

    public function test_a_new_permission_on_a_role_takes_effect()
    {
        $user = $this->member();
        $role = Role::findByName(Authorization::USER);

        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();

        $this->actingAs($this->superAdmin())->put(route('admin.roles.update', $role), [
            'name' => $role->name,
            'permissions' => ['users.view'],
        ]);

        $this->actingAs($user->fresh())->get(route('admin.users.index'))->assertOk();
    }
}
