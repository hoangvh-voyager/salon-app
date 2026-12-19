<?php

namespace Modules\Audit\Seeders;

use Carbon\CarbonInterface;
use Database\Seeders\DemoSeeder as Demo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Audit\Models\AuditLog;
use stdClass;

/**
 * A short history for each demo salon, so the activity log has something
 * to show: a branch and a service added, a price raised, a phone number
 * changed. Seeders run with nobody signed in, so the recorder logs nothing
 * on its own.
 *
 * Records come from the other modules' tables, read directly because Audit
 * requires only Salons; a part is left out when its module is off.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        foreach (array_keys(Demo::SALONS) as $key) {
            $salonId = Demo::salonId($key);

            if ($salonId === null || AuditLog::query()->where('salon_id', $salonId)->exists()) {
                continue;
            }

            $owner = $this->user(Demo::email('chu', $key));

            if ($owner === null) {
                continue;
            }

            $manager = $this->user(Demo::email('quanly', $key)) ?? $owner;

            $this->seedSalon($salonId, $owner, $manager);
        }
    }

    /**
     * @param  array{id: int, name: string}  $owner
     * @param  array{id: int, name: string}  $manager
     */
    private function seedSalon(int $salonId, array $owner, array $manager): void
    {
        $branch = DB::table('branches')->where('salon_id', $salonId)->orderBy('id')->first();

        if ($branch !== null) {
            $this->log($salonId, $owner, 'created', 'Branch', $branch, now()->subDays(30), null, [
                'name' => $branch->name,
                'phone' => $branch->phone,
                'address' => $branch->address,
                'is_active' => true,
            ]);
        }

        $service = Schema::hasTable('services')
            ? DB::table('services')->where('salon_id', $salonId)->orderBy('id')->first()
            : null;

        if ($service !== null) {
            $this->log($salonId, $owner, 'created', 'Service', $service, now()->subDays(10), null, [
                'name' => $service->name,
                'category' => $service->category,
                'duration_minutes' => (int) $service->duration_minutes,
                'price' => (int) $service->price - 20000,
                'is_active' => true,
            ]);

            $this->log($salonId, $owner, 'updated', 'Service', $service, now()->subDays(2), [
                'price' => (int) $service->price - 20000,
            ], [
                'price' => (int) $service->price,
            ]);
        }

        $technician = Schema::hasTable('staff_members')
            ? DB::table('staff_members')->where('salon_id', $salonId)->where('position', 'technician')->orderBy('id')->first()
            : null;

        if ($technician !== null) {
            $this->log($salonId, $manager, 'updated', 'StaffMember', $technician, now()->subDay(), [
                'phone' => '0911 111 111',
            ], [
                'phone' => $technician->phone,
            ]);
        }
    }

    /**
     * @param  array{id: int, name: string}  $user
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    private function log(int $salonId, array $user, string $event, string $type, stdClass $subject, CarbonInterface $at, ?array $old, ?array $new): void
    {
        $log = AuditLog::create([
            'salon_id' => $salonId,
            'user_id' => $user['id'],
            'user_name' => $user['name'],
            'event' => $event,
            'subject_type' => $type,
            'subject_id' => (int) $subject->id,
            'subject_name' => (string) $subject->name,
            'old_values' => $old,
            'new_values' => $new,
        ]);

        $log->forceFill(['created_at' => $at])->save();
    }

    /**
     * @return array{id: int, name: string}|null
     */
    private function user(string $email): ?array
    {
        $user = DB::table('users')->where('email', $email)->first(['id', 'name']);

        return $user === null ? null : ['id' => (int) $user->id, 'name' => (string) $user->name];
    }
}
