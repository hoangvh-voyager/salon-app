<?php

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Service;
use Tests\TestCase;

class FactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_factory_makes_priced_services_in_the_given_salon()
    {
        $salonId = (int) DB::table('salons')->insertGetId(['name' => 'Lotus Spa', 'created_at' => now(), 'updated_at' => now()]);

        $services = Service::factory()->count(5)->forSalon($salonId)->create();

        $this->assertSame(5, Service::query()->where('salon_id', $salonId)->count());
        $this->assertTrue($services->every(fn (Service $service) => $service->price > 0 && $service->price % 10000 === 0));
        $this->assertFalse(Service::factory()->forSalon($salonId)->inactive()->create()->is_active);
    }
}
