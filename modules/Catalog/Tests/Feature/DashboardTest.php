<?php

namespace Modules\Catalog\Tests\Feature;

use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\Concerns\ReadsDashboard;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesUsersWithRoles, ReadsDashboard, RefreshDatabase;

    private int $salonId;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();

        $this->salonId = $this->insert('salons', ['name' => 'Lotus Spa', 'is_active' => true]);
        $this->insert('branches', ['salon_id' => $this->salonId, 'name' => 'District 1', 'is_active' => true]);
        $this->owner = $this->member('salon-owner', $this->salonId);
    }

    public function test_the_owner_sees_their_services_by_category_and_price()
    {
        $this->service($this->salonId, 'Haircut', 'Hair', 150_000);
        $this->service($this->salonId, 'Hair color', 'Hair', 650_000);
        $this->service($this->salonId, 'Gel manicure', 'Nails', 300_000);
        $this->service($this->salonId, 'Old offer', 'Nails', 90_000, active: false);

        $widgets = $this->dashboardWidgets($this->actingAs($this->owner)->get(route('dashboard')));

        $this->assertSame(3, $widgets['catalog.services']['value']);
        $this->assertSame(4, $widgets['catalog.services']['delta']);
        $this->assertNotNull($widgets['catalog.services']['hint']);
        $this->assertSame(
            [['label' => 'Hair', 'value' => 2], ['label' => 'Nails', 'value' => 1]],
            $widgets['catalog.by-category']['items'],
        );
        $this->assertSame([1, 1, 1, 0], array_column($widgets['catalog.by-price']['items'], 'value'));
        $this->assertTrue($widgets['catalog.first-service']['done']);
        $this->assertArrayHasKey('catalog.new-service', $widgets);
    }

    public function test_services_of_another_salon_are_not_counted()
    {
        $other = $this->insert('salons', ['name' => 'Mai Nails', 'is_active' => true]);
        $this->service($other, 'Pedicure', 'Nails', 200_000);

        $widgets = $this->dashboardWidgets($this->actingAs($this->owner)->get(route('dashboard')));

        $this->assertSame(0, $widgets['catalog.services']['value']);
        $this->assertSame([], $widgets['catalog.by-category']['items']);
        $this->assertSame([], $widgets['catalog.by-price']['items']);
        $this->assertFalse($widgets['catalog.first-service']['done']);
    }

    public function test_people_who_cannot_add_services_get_no_shortcut()
    {
        $widgets = $this->dashboardWidgets($this->actingAs($this->member('technician', $this->salonId))->get(route('dashboard')));

        $this->assertArrayHasKey('catalog.services', $widgets);
        $this->assertArrayNotHasKey('catalog.new-service', $widgets);
        $this->assertArrayNotHasKey('catalog.first-service', $widgets);
    }

    public function test_an_empty_category_and_no_category_are_one_row()
    {
        $this->service($this->salonId, 'Haircut', '', 150_000);
        $this->service($this->salonId, 'Massage', null, 300_000);
        $this->service($this->salonId, 'Gel manicure', 'Nails', 300_000);

        $widgets = $this->dashboardWidgets($this->actingAs($this->owner)->get(route('dashboard')));

        $this->assertSame(
            [['label' => 'No category', 'value' => 2], ['label' => 'Nails', 'value' => 1]],
            $widgets['catalog.by-category']['items'],
        );
    }

    public function test_the_figures_are_gone_when_the_module_is_off()
    {
        $this->service($this->salonId, 'Haircut', 'Hair', 150_000);
        $statuses = (string) tempnam(sys_get_temp_dir(), 'modules');
        $modules = new ModuleManager(new Filesystem, base_path('modules'), $statuses);
        $modules->setEnabled('Catalog', false);
        $this->app->instance(ModuleManager::class, $modules);

        $widgets = $this->dashboardWidgets($this->actingAs($this->owner)->get(route('dashboard')));

        $this->assertArrayNotHasKey('catalog.services', $widgets);
        $this->assertArrayHasKey('salons.branches', $widgets);

        unlink($statuses);
    }

    public function test_a_super_admin_without_a_salon_sees_no_service_figures()
    {
        $this->service($this->salonId, 'Haircut', 'Hair', 150_000);

        $widgets = $this->dashboardWidgets($this->actingAs($this->superAdmin())->get(route('dashboard')));

        $this->assertArrayNotHasKey('catalog.services', $widgets);
    }

    private function member(string $role, int $salonId): User
    {
        $user = $this->userWithRole($role);
        DB::table('salon_user')->insert(['salon_id' => $salonId, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);

        return $user;
    }

    private function service(int $salonId, string $name, ?string $category, int $price, bool $active = true): int
    {
        return $this->insert('services', [
            'salon_id' => $salonId,
            'name' => $name,
            'category' => $category,
            'duration_minutes' => 30,
            'price' => $price,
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
