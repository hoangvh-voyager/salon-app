<?php

namespace Modules\Catalog\Seeders;

use Database\Seeders\DemoSeeder as Demo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Service;

/**
 * A price list for the demo salon: hair and nail services at prices a
 * mid-range shop in Ho Chi Minh City might charge.
 */
class DemoSeeder extends Seeder
{
    /**
     * Name, category, minutes, price in dong.
     *
     * @var list<array{0: string, 1: string, 2: int, 3: int}>
     */
    public const SERVICES = [
        ['Cắt tóc nữ', 'Tóc', 45, 150000],
        ['Cắt tóc nam', 'Tóc', 30, 100000],
        ['Gội đầu dưỡng sinh', 'Tóc', 40, 120000],
        ['Gội sấy tạo kiểu', 'Tóc', 30, 80000],
        ['Uốn tóc', 'Tóc', 150, 650000],
        ['Duỗi tóc', 'Tóc', 150, 700000],
        ['Nhuộm tóc', 'Tóc', 120, 550000],
        ['Nhuộm phủ bạc', 'Tóc', 90, 400000],
        ['Tẩy và nhuộm màu thời trang', 'Tóc', 180, 1200000],
        ['Hấp phục hồi tóc', 'Tóc', 60, 300000],
        ['Sơn thường tay', 'Nail', 30, 80000],
        ['Sơn thường chân', 'Nail', 30, 90000],
        ['Sơn gel tay', 'Nail', 45, 150000],
        ['Sơn gel chân', 'Nail', 45, 170000],
        ['Cắt da tay', 'Nail', 20, 50000],
        ['Cắt da chân', 'Nail', 25, 60000],
        ['Úp móng gel', 'Nail', 90, 350000],
        ['Đắp bột', 'Nail', 90, 400000],
        ['Vẽ móng nghệ thuật (10 ngón)', 'Nail', 60, 200000],
        ['Tháo gel', 'Nail', 20, 50000],
        ['Ngâm chân thảo dược', 'Nail', 30, 100000],
    ];

    public function run(): void
    {
        $salonId = DB::table('salons')->where('name', Demo::SALON_NAME)->value('id');

        if ($salonId === null) {
            return;
        }

        foreach (self::SERVICES as [$name, $category, $minutes, $price]) {
            Service::firstOrCreate(
                ['salon_id' => (int) $salonId, 'name' => $name],
                ['category' => $category, 'duration_minutes' => $minutes, 'price' => $price, 'is_active' => true],
            );
        }
    }
}
