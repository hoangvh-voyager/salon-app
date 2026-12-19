<?php

namespace Modules\Staff\Seeders;

use Database\Seeders\DemoSeeder as Demo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Staff\Models\StaffMember;

/**
 * The people working in each demo salon, spread over its branches. Each
 * technician is linked to the services of their own trade.
 */
class DemoSeeder extends Seeder
{
    /**
     * By key of Demo::SALONS: name, position, branch index, the service
     * category they do, hired on.
     *
     * @var array<string, list<array{0: string, 1: string, 2: int, 3: string|null, 4: string}>>
     */
    public const STAFF = [
        'may' => [
            ['Trần Minh Khoa', StaffMember::MANAGER, 0, null, '2023-03-01'],
            ['Lê Thu Hà', StaffMember::RECEPTIONIST, 0, null, '2024-06-15'],
            ['Đỗ Thanh Trúc', StaffMember::RECEPTIONIST, 1, null, '2025-02-10'],
            ['Phạm Ngọc Lan', StaffMember::TECHNICIAN, 0, 'Nail', '2023-08-20'],
            ['Võ Hoàng Nam', StaffMember::TECHNICIAN, 0, 'Tóc', '2022-11-05'],
            ['Huỳnh Mỹ Linh', StaffMember::TECHNICIAN, 1, 'Nail', '2024-01-08'],
            ['Bùi Quốc Bảo', StaffMember::TECHNICIAN, 1, 'Tóc', '2024-09-02'],
            ['Ngô Kim Yến', StaffMember::TECHNICIAN, 1, 'Nail', '2025-05-19'],
        ],
        'mai' => [
            ['Vũ Thu Trang', StaffMember::RECEPTIONIST, 0, null, '2024-04-01'],
            ['Lý Thanh Hương', StaffMember::TECHNICIAN, 0, 'Nail', '2023-10-12'],
            ['Tạ Minh Châu', StaffMember::TECHNICIAN, 0, 'Nail', '2024-07-22'],
            ['Đinh Bảo Ngọc', StaffMember::TECHNICIAN, 0, 'Nail', '2025-03-03'],
        ],
        'lotus' => [
            ['Phan Đức Huy', StaffMember::MANAGER, 0, null, '2022-05-16'],
            ['Trương Mỹ Duyên', StaffMember::RECEPTIONIST, 0, null, '2023-09-01'],
            ['Mai Hồng Nhung', StaffMember::RECEPTIONIST, 1, null, '2024-11-11'],
            ['Cao Thị Ngọc', StaffMember::TECHNICIAN, 0, 'Spa', '2022-08-08'],
            ['Lâm Thùy Dung', StaffMember::TECHNICIAN, 0, 'Spa', '2023-12-04'],
            ['Kiều Văn Tài', StaffMember::TECHNICIAN, 1, 'Tóc', '2024-02-19'],
            ['Hà Phương Thảo', StaffMember::TECHNICIAN, 1, 'Spa', '2025-06-30'],
        ],
    ];

    public function run(): void
    {
        $salonNumber = 0;

        foreach (array_keys(Demo::SALONS) as $key) {
            $salonId = Demo::salonId($key);

            if ($salonId !== null) {
                $this->seedSalon($salonId, self::STAFF[$key], $salonNumber);
            }

            $salonNumber++;
        }
    }

    /**
     * @param  list<array{0: string, 1: string, 2: int, 3: string|null, 4: string}>  $staff
     */
    private function seedSalon(int $salonId, array $staff, int $salonNumber): void
    {
        /** @var list<int> $branchIds */
        $branchIds = DB::table('branches')->where('salon_id', $salonId)->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach ($staff as $index => [$name, $position, $branch, $category, $hiredOn]) {
            $member = StaffMember::firstOrCreate(
                ['salon_id' => $salonId, 'name' => $name],
                [
                    'branch_id' => $branchIds[$branch] ?? null,
                    'phone' => sprintf('0900 %03d %03d', $salonNumber, 200 + $index),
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
