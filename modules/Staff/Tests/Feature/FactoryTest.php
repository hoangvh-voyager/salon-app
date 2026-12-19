<?php

namespace Modules\Staff\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Staff\Models\StaffMember;
use Tests\TestCase;

class FactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_factory_makes_people_in_the_given_salon_and_branch()
    {
        $salonId = (int) DB::table('salons')->insertGetId(['name' => 'Lotus Spa', 'created_at' => now(), 'updated_at' => now()]);
        $branchId = (int) DB::table('branches')->insertGetId(['salon_id' => $salonId, 'name' => 'Main', 'created_at' => now(), 'updated_at' => now()]);

        $technician = StaffMember::factory()->forSalon($salonId)->atBranch($branchId)->create();
        $manager = StaffMember::factory()->forSalon($salonId)->manager()->create();
        $receptionist = StaffMember::factory()->forSalon($salonId)->receptionist()->create();

        $this->assertSame($salonId, $technician->salon_id);
        $this->assertSame($branchId, $technician->branch_id);
        $this->assertSame(StaffMember::TECHNICIAN, $technician->position);
        $this->assertSame(StaffMember::MANAGER, $manager->position);
        $this->assertSame(StaffMember::RECEPTIONIST, $receptionist->position);
        $this->assertNull($manager->branch_id);
    }
}
