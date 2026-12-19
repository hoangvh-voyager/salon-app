<?php

namespace Modules\Staff\Seeders;

use Database\Seeders\DemoSeeder as Demo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Staff\Models\StaffMember;

/**
 * Eight people across the demo salon's two branches. Each technician is
 * linked to the services of their own trade.
 */
class DemoSeeder extends Seeder
{
    /**
     * Name, position, branch (0 or 1), the service category they do, hired on.
     *
     * @var list<array{0: string, 1: string, 2: int, 3: string|null, 4: string}>
     */
    public const STAFF = [
        ['Trần Minh Khoa', StaffMember::MANAGER, 0, null, '2023-03-01'],
        ['Lê Thu Hà', StaffMember::RECEPTIONIST, 0, null, '2024-06-15'],
        ['Đỗ Thanh Trúc', StaffMember::RECEPTIONIST, 1, null, '2025-02-10'],
        ['Phạm Ngọc Lan', StaffMember::TECHNICIAN, 0, 'Nail', '2023-08-20'],
        ['Võ Hoàng Nam', StaffMember::TECHNICIAN, 0, 'Tóc', '2022-11-05'],
        ['Huỳnh Mỹ Linh', StaffMember::TECHNICIAN, 1, 'Nail', '2024-01-08'],
        ['Bùi Quốc Bảo', StaffMember::TECHNICIAN, 1, 'Tóc', '2024-09-02'],
        ['Ngô Kim Yến', StaffMember::TECHNICIAN, 1, 'Nail', '2025-05-19'],
    ];

    public function run(): void
    {
        $salonId = DB::table('salons')->where('name', Demo::SALON_NAME)->value('id');

        if ($salonId === null) {
            return;
        }

        $salonId = (int) $salonId;

        /** @var list<int> $branchIds */
        $branchIds = DB::table('branches')->where('salon_id', $salonId)->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach (self::STAFF as $index => [$name, $position, $branch, $category, $hiredOn]) {
            $member = StaffMember::firstOrCreate(
                ['salon_id' => $salonId, 'name' => $name],
                [
                    'branch_id' => $branchIds[$branch] ?? null,
                    'phone' => sprintf('0900 000 %03d', 200 + $index),
                    'position' => $position,
                    'hired_on' => $hiredOn,
                    'is_active' => true,
                ],
            );

            if ($category === null || ! $member->wasRecentlyCreated) {
                continue;
            }

            $serviceIds = DB::table('services')
                ->where('salon_id', $salonId)
                ->where('category', $category)
                ->pluck('id');

            DB::table('staff_member_service')->insert(
                $serviceIds->map(fn ($id) => ['staff_member_id' => $member->id, 'service_id' => (int) $id])->all(),
            );
        }
    }
}
