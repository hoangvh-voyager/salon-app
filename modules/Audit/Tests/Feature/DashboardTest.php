<?php

namespace Modules\Audit\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\Concerns\ReadsDashboard;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesUsersWithRoles, ReadsDashboard, RefreshDatabase;

    private int $salonId;

    private int $otherSalonId;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();

        $this->salonId = (int) DB::table('salons')->insertGetId(['name' => 'Lotus Spa', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->otherSalonId = (int) DB::table('salons')->insertGetId(['name' => 'Mai Nails', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->owner = $this->userWithRole('salon-owner');
        DB::table('salon_user')->insert(['salon_id' => $this->salonId, 'user_id' => $this->owner->id]);
    }

    public function test_changes_are_counted_per_day_for_the_salon_only()
    {
        $this->log($this->salonId, 'Haircut', now());
        $this->log($this->salonId, 'Hair color', now());
        $this->log($this->salonId, 'Manicure', now()->subDays(2));
        $this->log($this->salonId, 'Too old', now()->subDays(40));
        $this->log($this->otherSalonId, 'Pedicure', now());

        $widgets = $this->dashboardWidgets($this->actingAs($this->owner)->get(route('dashboard')));
        $points = $widgets['audit.activity']['points'];

        $this->assertCount(30, $points);
        $this->assertSame(3, array_sum(array_column($points, 'value')));
        $this->assertSame(2, end($points)['value']);
        $this->assertSame(now(config('app.display_timezone'))->toDateString(), end($points)['date']);
        $this->assertSame(['Hair color', 'Haircut', 'Manicure', 'Too old'], array_column($widgets['audit.latest']['items'], 'title'));
    }

    public function test_the_period_changes_the_number_of_days()
    {
        $widgets = $this->dashboardWidgets($this->actingAs($this->owner)->get(route('dashboard', ['range' => 7])));

        $this->assertCount(7, $widgets['audit.activity']['points']);
    }

    public function test_people_without_the_log_do_not_see_it()
    {
        $technician = $this->userWithRole('technician');
        DB::table('salon_user')->insert(['salon_id' => $this->salonId, 'user_id' => $technician->id]);

        $widgets = $this->dashboardWidgets($this->actingAs($technician)->get(route('dashboard')));

        $this->assertArrayNotHasKey('audit.activity', $widgets);
        $this->assertArrayNotHasKey('audit.latest', $widgets);
    }

    private function log(int $salonId, string $name, \DateTimeInterface $at): void
    {
        DB::table('audit_logs')->insert([
            'salon_id' => $salonId,
            'user_name' => 'Lan',
            'event' => 'created',
            'subject_type' => 'Service',
            'subject_name' => $name,
            'created_at' => $at,
        ]);
    }
}
