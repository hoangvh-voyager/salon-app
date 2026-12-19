<?php

namespace Modules\Audit\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Audit\Models\AuditLog;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class FactoryTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    public function test_audit_log_factory_makes_a_price_change_by_the_given_person()
    {
        $this->seedRoles();
        $salonId = (int) DB::table('salons')->insertGetId(['name' => 'Lotus Spa', 'created_at' => now(), 'updated_at' => now()]);
        $owner = $this->userWithRole('salon-owner');

        $log = AuditLog::factory()->forSalon($salonId)->by($owner)->create();

        $this->assertSame($salonId, $log->salon_id);
        $this->assertSame($owner->id, $log->user_id);
        $this->assertSame($owner->name, $log->user_name);
        $this->assertSame('updated', $log->event);
        $this->assertArrayHasKey('price', $log->new_values ?? []);
    }
}
