<?php

namespace Modules\Audit\Tests\Feature;

use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Audit\Models\AuditLog;
use Modules\Catalog\Models\Service;
use Tests\Concerns\CreatesUsersWithRoles;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use CreatesUsersWithRoles, RefreshDatabase;

    private int $salonId;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();

        $this->salonId = $this->makeSalon('Lotus Spa');
        $this->owner = $this->staffOf($this->salonId, 'salon-owner');
    }

    public function test_guests_are_sent_to_the_login_page()
    {
        $this->get(route('admin.audit.index'))->assertRedirect(route('login'));
    }

    public function test_plain_users_and_lower_salon_roles_cannot_open_the_log()
    {
        $this->actingAs($this->member())
            ->get(route('admin.audit.index'))
            ->assertForbidden();

        foreach (['salon-manager', 'receptionist', 'technician'] as $role) {
            $this->actingAs($this->staffOf($this->salonId, $role))
                ->get(route('admin.audit.index'))
                ->assertForbidden();
        }
    }

    public function test_adding_changing_and_deleting_a_service_is_logged()
    {
        $this->actingAs($this->owner)->post(route('admin.services.store'), [
            'name' => 'Haircut',
            'duration_minutes' => '30',
            'price' => '100000',
            'is_active' => '1',
        ]);

        $service = Service::query()->where('name', 'Haircut')->firstOrFail();

        $this->actingAs($this->owner)->put(route('admin.services.update', $service), [
            'name' => 'Haircut',
            'duration_minutes' => '30',
            'price' => '120000',
            'is_active' => '1',
        ]);

        $this->actingAs($this->owner)->delete(route('admin.services.destroy', $service));

        $logs = AuditLog::query()->where('subject_type', 'Service')->orderBy('id')->get();

        $this->assertSame(['created', 'updated', 'deleted'], $logs->pluck('event')->all());
        $this->assertSame([$this->salonId], $logs->pluck('salon_id')->unique()->values()->all());
        $this->assertSame($this->owner->id, $logs[0]->user_id);
        $this->assertSame($this->owner->name, $logs[0]->user_name);
        $this->assertSame('Haircut', $logs[2]->subject_name);
        $this->assertSame(100000, $logs[0]->new_values['price'] ?? null);
        $this->assertSame(['price' => 100000], $logs[1]->old_values);
        $this->assertSame(['price' => 120000], $logs[1]->new_values);
        $this->assertNull($logs[2]->new_values);
    }

    public function test_passwords_are_never_written_to_the_log()
    {
        $member = $this->staffOf($this->salonId, 'technician');

        $this->actingAs($this->owner)->put(route('admin.team.update', $member), [
            'name' => $member->name,
            'email' => $member->email,
            'role' => 'technician',
            'password' => 'a-new-secret-password',
            'password_confirmation' => 'a-new-secret-password',
        ])->assertSessionHasNoErrors();

        $log = AuditLog::query()->where('subject_type', 'User')->latest('id')->firstOrFail();

        $this->assertSame(['password' => null], $log->new_values);
        $this->assertSame(['password' => null], $log->old_values);
        $this->assertSame($this->salonId, $log->salon_id);
        $this->assertStringNotContainsString('a-new-secret-password', (string) json_encode($log->getAttributes()));
    }

    public function test_changes_with_nobody_signed_in_are_not_logged()
    {
        Service::create([
            'salon_id' => $this->salonId,
            'name' => 'Pedicure',
            'duration_minutes' => 45,
            'price' => 150000,
            'is_active' => true,
        ]);

        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_owners_only_see_their_own_salons_log()
    {
        $other = $this->makeSalon('Mai Nails');
        $this->makeLog($this->salonId, $this->owner, 'Haircut');
        $this->makeLog($other, $this->staffOf($other, 'salon-owner'), 'Pedicure');

        $this->actingAs($this->owner)
            ->get(route('admin.audit.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Audit::audit/index')
                ->where('salon.name', 'Lotus Spa')
                ->has('logs.data', 1)
                ->where('logs.data.0.subject_name', 'Haircut')
                ->where('actors', [['id' => $this->owner->id, 'name' => $this->owner->name]]));
    }

    public function test_editing_an_account_from_another_salon_stays_out_of_the_current_salons_log()
    {
        $other = $this->makeSalon('Mai Nails');
        $outsider = $this->staffOf($other, 'receptionist');
        $platformAdmin = $this->admin();

        foreach ([$outsider, $platformAdmin] as $user) {
            $this->actingAs($this->superAdmin())
                ->withSession(['salons.current' => $this->salonId])
                ->put(route('admin.users.update', $user), [
                    'name' => 'Renamed '.$user->id,
                    'email' => $user->email,
                    'password' => '',
                    'password_confirmation' => '',
                    'roles' => $user->getRoleNames()->all(),
                ]);

            $this->assertSame('Renamed '.$user->id, $user->refresh()->name);
        }

        $this->assertSame(0, AuditLog::query()->where('salon_id', $this->salonId)->count());
    }

    public function test_changes_to_a_team_members_account_go_to_their_salons_log()
    {
        $member = $this->staffOf($this->salonId, 'receptionist');

        $this->actingAs($this->owner);
        $member->update(['name' => 'Renamed receptionist']);

        $this->assertSame(1, AuditLog::query()
            ->where('salon_id', $this->salonId)
            ->where('subject_name', 'Renamed receptionist')
            ->count());
    }

    public function test_adding_a_team_member_is_logged_in_their_salon()
    {
        $this->actingAs($this->owner)
            ->post(route('admin.team.store'), [
                'name' => 'New receptionist',
                'email' => 'new.receptionist@example.com',
                'password' => 'secret-password-123',
                'password_confirmation' => 'secret-password-123',
                'role' => 'receptionist',
            ])
            ->assertRedirect(route('admin.team.index'));

        $member = User::query()->where('email', 'new.receptionist@example.com')->firstOrFail();

        $this->assertSame(1, AuditLog::query()
            ->where('salon_id', $this->salonId)
            ->where('event', 'created')
            ->where('subject_type', 'User')
            ->where('subject_id', $member->id)
            ->count());
        $this->assertSame(0, AuditLog::query()
            ->whereNull('salon_id')
            ->where('subject_id', $member->id)
            ->count());
    }

    public function test_removing_a_team_member_is_logged_in_their_salon()
    {
        $member = $this->staffOf($this->salonId, 'receptionist');

        $this->actingAs($this->owner)
            ->delete(route('admin.team.destroy', $member))
            ->assertRedirect();

        $this->assertModelMissing($member);
        $this->assertSame(1, AuditLog::query()
            ->where('salon_id', $this->salonId)
            ->where('event', 'deleted')
            ->where('subject_id', $member->id)
            ->count());
    }

    public function test_the_log_can_be_filtered_by_person_and_day()
    {
        $manager = $this->staffOf($this->salonId, 'salon-manager');

        $this->makeLog($this->salonId, $this->owner, 'Haircut', '2026-12-01 03:00:00');
        $this->makeLog($this->salonId, $manager, 'Facial', '2026-12-10 03:00:00');
        // 20:00 UTC on the 9th is 03:00 on the 10th in Ho Chi Minh City.
        $this->makeLog($this->salonId, $manager, 'Massage', '2026-12-09 20:00:00');
        // 18:00 UTC on the 10th is 01:00 on the 11th in Ho Chi Minh City.
        $this->makeLog($this->salonId, $manager, 'Pedicure', '2026-12-10 18:00:00');

        $this->actingAs($this->owner)
            ->get(route('admin.audit.index', ['user' => $manager->id]))
            ->assertInertia(fn ($page) => $page
                ->has('logs.data', 3)
                ->where('filters.user', (string) $manager->id));

        $this->actingAs($this->owner)
            ->get(route('admin.audit.index', ['from' => '2026-12-10', 'to' => '2026-12-10']))
            ->assertInertia(fn ($page) => $page
                ->has('logs.data', 2)
                ->where('logs.data.0.subject_name', 'Facial')
                ->where('logs.data.1.subject_name', 'Massage'));

        $this->actingAs($this->owner)
            ->get(route('admin.audit.index', ['from' => 'not-a-date']))
            ->assertInertia(fn ($page) => $page
                ->has('logs.data', 4)
                ->where('filters.from', ''));
    }

    public function test_super_admin_without_a_salon_sees_the_no_salon_state()
    {
        $this->actingAs($this->superAdmin())
            ->get(route('admin.audit.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('salon', null)
                ->where('logs', null));
    }

    public function test_switched_off_module_returns_404_and_logs_nothing()
    {
        $statuses = (string) tempnam(sys_get_temp_dir(), 'modules');
        $modules = new ModuleManager(new Filesystem, base_path('modules'), $statuses);
        $modules->setEnabled('Audit', false);
        $this->app->instance(ModuleManager::class, $modules);

        $this->actingAs($this->superAdmin())
            ->get(route('admin.audit.index'))
            ->assertNotFound();

        $this->actingAs($this->owner)->post(route('admin.services.store'), [
            'name' => 'Haircut',
            'duration_minutes' => '30',
            'price' => '100000',
        ]);

        $this->assertSame(0, AuditLog::query()->count());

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

    private function staffOf(int $salonId, string $role): User
    {
        $user = $this->userWithRole($role);
        DB::table('salon_user')->insert(['salon_id' => $salonId, 'user_id' => $user->id]);

        return $user;
    }

    private function makeLog(int $salonId, User $user, string $subject, string $at = '2026-12-01 03:00:00'): AuditLog
    {
        $log = AuditLog::create([
            'salon_id' => $salonId,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'event' => 'created',
            'subject_type' => 'Service',
            'subject_id' => 1,
            'subject_name' => $subject,
            'new_values' => ['name' => $subject],
        ]);

        $log->forceFill(['created_at' => $at])->save();

        return $log;
    }
}
