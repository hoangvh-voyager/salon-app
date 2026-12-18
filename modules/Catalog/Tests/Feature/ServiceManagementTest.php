<?php

namespace Modules\Catalog\Tests\Feature;

use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Service;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class ServiceManagementTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    private int $salonId;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();

        $this->salonId = $this->makeSalon('Lotus Spa');
        $this->owner = $this->staffOf($this->salonId);
    }

    public function test_plain_users_cannot_open_services()
    {
        $this->actingAs($this->member())
            ->get(route('admin.services.index'))
            ->assertForbidden();
    }

    public function test_staff_only_see_their_own_salons_services()
    {
        $this->makeService($this->salonId, 'Gel manicure', 'Nails');
        $this->makeService($this->salonId, 'Haircut', 'Hair');
        $this->makeService($this->makeSalon('Mai Nails'), 'Pedicure', 'Nails');

        $this->actingAs($this->owner)
            ->get(route('admin.services.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Catalog::services/index')
                ->where('salon.name', 'Lotus Spa')
                ->has('services.data', 2)
                ->where('categories', ['Hair', 'Nails'])
                ->where('can.create', true));

        $this->actingAs($this->owner)
            ->get(route('admin.services.index', ['category' => 'Nails']))
            ->assertInertia(fn ($page) => $page
                ->has('services.data', 1)
                ->where('services.data.0.name', 'Gel manicure'));
    }

    public function test_staff_add_a_service_to_their_salon()
    {
        $this->actingAs($this->owner)
            ->post(route('admin.services.store'), [
                'name' => 'Hot stone massage',
                'category' => 'Massage',
                'duration_minutes' => '90',
                'price' => '450000',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.services.index'));

        $this->assertDatabaseHas('services', [
            'salon_id' => $this->salonId,
            'name' => 'Hot stone massage',
            'duration_minutes' => 90,
            'price' => 450000,
            'is_active' => true,
        ]);
    }

    public function test_service_input_is_validated()
    {
        $this->makeService($this->salonId, 'Haircut', 'Hair');

        $this->actingAs($this->owner)
            ->post(route('admin.services.store'), [
                'name' => 'Haircut',
                'duration_minutes' => '2',
                'price' => '12.5',
            ])
            ->assertSessionHasErrors(['name', 'duration_minutes', 'price']);
    }

    public function test_another_salon_may_use_the_same_service_name()
    {
        $this->makeService($this->makeSalon('Mai Nails'), 'Haircut', 'Hair');

        $this->actingAs($this->owner)
            ->post(route('admin.services.store'), [
                'name' => 'Haircut',
                'duration_minutes' => '30',
                'price' => '100000',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_staff_change_and_remove_their_services()
    {
        $service = $this->makeService($this->salonId, 'Haircut', 'Hair');

        $this->actingAs($this->owner)
            ->put(route('admin.services.update', $service), [
                'name' => 'Haircut and wash',
                'category' => '',
                'duration_minutes' => '45',
                'price' => '150000',
            ])
            ->assertRedirect(route('admin.services.index'));

        $service->refresh();
        $this->assertSame('Haircut and wash', $service->name);
        $this->assertNull($service->category);
        $this->assertFalse($service->is_active);

        $this->actingAs($this->owner)
            ->delete(route('admin.services.destroy', $service))
            ->assertRedirect();

        $this->assertModelMissing($service);
    }

    public function test_staff_cannot_touch_another_salons_service()
    {
        $service = $this->makeService($this->makeSalon('Mai Nails'), 'Pedicure', 'Nails');

        $this->actingAs($this->owner)->get(route('admin.services.edit', $service))->assertForbidden();
        $this->actingAs($this->owner)->delete(route('admin.services.destroy', $service))->assertForbidden();

        $this->assertModelExists($service);
    }

    public function test_the_page_is_gone_when_the_module_is_off()
    {
        $statuses = (string) tempnam(sys_get_temp_dir(), 'modules');
        $modules = new ModuleManager(new Filesystem, base_path('modules'), $statuses);
        $modules->setEnabled('Catalog', false);
        $this->app->instance(ModuleManager::class, $modules);

        $this->actingAs($this->superAdmin())
            ->get(route('admin.services.index'))
            ->assertNotFound();

        unlink($statuses);
    }

    private function makeSalon(string $name): int
    {
        return (int) DB::table('salons')->insertGetId([
            'name' => $name,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function staffOf(int $salonId): User
    {
        $user = $this->userWithRole('salon-owner');
        DB::table('salon_user')->insert(['salon_id' => $salonId, 'user_id' => $user->id]);

        return $user;
    }

    private function makeService(int $salonId, string $name, ?string $category): Service
    {
        return Service::create([
            'salon_id' => $salonId,
            'name' => $name,
            'category' => $category,
            'duration_minutes' => 30,
            'price' => 100000,
            'is_active' => true,
        ]);
    }
}
