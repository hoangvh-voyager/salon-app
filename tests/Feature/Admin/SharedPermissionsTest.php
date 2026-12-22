<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\Authorization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class SharedPermissionsTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    public function test_the_frontend_receives_roles_and_permissions()
    {
        $this->actingAs($this->admin())
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('auth.roles', [Authorization::ADMIN])
                ->where('auth.permissions', fn ($permissions) => collect($permissions)->contains('users.view')
                    && ! collect($permissions)->contains('roles.create')));
    }

    public function test_a_super_admin_receives_every_permission()
    {
        $this->actingAs($this->superAdmin())
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('auth.permissions', Authorization::allPermissions()));
    }

    public function test_dashboard_account_figures_are_only_for_people_who_can_see_users()
    {
        $this->actingAs($this->member())
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('widgets', fn ($widgets) => ! collect($widgets)->contains('key', 'users.total')));

        $this->actingAs($this->admin())
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('widgets', fn ($widgets) => collect($widgets)->firstWhere('key', 'users.total')['value'] === 2));
    }

    public function test_the_seeder_creates_the_first_super_admin()
    {
        $this->seed();

        $this->assertDatabaseHas('users', ['email' => config('admin.seed.email')]);
        $this->assertTrue(
            User::where('email', config('admin.seed.email'))->first()->isSuperAdmin(),
        );
    }
}
