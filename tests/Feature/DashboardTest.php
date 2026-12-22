<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\Concerns\ReadsDashboard;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesUsersWithRoles, ReadsDashboard, RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_a_user_without_permissions_gets_no_widgets_and_no_salon()
    {
        $this->seedRoles();

        $props = $this->dashboardProps($this->actingAs($this->member())->get(route('dashboard')));

        $this->assertSame([], $props['widgets']);
        $this->assertNull($props['scope']);
    }

    public function test_the_period_is_one_of_the_offered_ranges()
    {
        $this->seedRoles();
        $this->actingAs($this->member());

        $this->assertSame(['range' => 7, 'branch' => null], $this->dashboardProps($this->get(route('dashboard', ['range' => 7])))['filters']);
        $this->assertSame(30, $this->dashboardProps($this->get(route('dashboard', ['range' => 13])))['filters']['range']);
        $this->assertSame(30, $this->dashboardProps($this->get(route('dashboard', ['range' => 'all'])))['filters']['range']);
    }
}
