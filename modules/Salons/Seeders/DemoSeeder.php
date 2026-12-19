<?php

namespace Modules\Salons\Seeders;

use App\Models\User;
use Database\Seeders\DemoSeeder as Demo;
use Illuminate\Database\Seeder;
use Modules\Salons\Models\Salon;
use Modules\Salons\Support\SalonRoles;

/**
 * The demo salons with their branches and accounts. Salon Mây has one
 * account for each salon role; the smaller Mai Nails has no manager.
 */
class DemoSeeder extends Seeder
{
    /**
     * Email names for each role, as in "quanly@demo.salon.test".
     *
     * @var array<string, string>
     */
    public const EMAIL_NAMES = [
        SalonRoles::OWNER => 'chu',
        SalonRoles::MANAGER => 'quanly',
        SalonRoles::RECEPTIONIST => 'letan',
        SalonRoles::TECHNICIAN => 'kythuat',
    ];

    /**
     * Salon details by key of Demo::SALONS. Account names match the staff
     * profiles the Staff seeder makes.
     *
     * @var array<string, array{phone: string, address: string, branches: list<array{name: string, phone: string, address: string}>, accounts: array<string, string>}>
     */
    public const SALONS = [
        'may' => [
            'phone' => '0900 000 100',
            'address' => '12 Lê Lợi, Quận 1, TP. Hồ Chí Minh',
            'branches' => [
                ['name' => 'Chi nhánh Quận 1', 'phone' => '0900 000 101', 'address' => '12 Lê Lợi, Quận 1, TP. Hồ Chí Minh'],
                ['name' => 'Chi nhánh Quận 3', 'phone' => '0900 000 102', 'address' => '85 Võ Văn Tần, Quận 3, TP. Hồ Chí Minh'],
            ],
            'accounts' => [
                SalonRoles::OWNER => 'Nguyễn Thị Mây',
                SalonRoles::MANAGER => 'Trần Minh Khoa',
                SalonRoles::RECEPTIONIST => 'Lê Thu Hà',
                SalonRoles::TECHNICIAN => 'Phạm Ngọc Lan',
            ],
        ],
        'mai' => [
            'phone' => '0900 001 100',
            'address' => '25 Hàng Bông, Hoàn Kiếm, Hà Nội',
            'branches' => [
                ['name' => 'Chi nhánh Hàng Bông', 'phone' => '0900 001 101', 'address' => '25 Hàng Bông, Hoàn Kiếm, Hà Nội'],
            ],
            'accounts' => [
                SalonRoles::OWNER => 'Đặng Thị Mai',
                SalonRoles::RECEPTIONIST => 'Vũ Thu Trang',
                SalonRoles::TECHNICIAN => 'Lý Thanh Hương',
            ],
        ],
        'lotus' => [
            'phone' => '0900 002 100',
            'address' => '40 Bạch Đằng, Hải Châu, Đà Nẵng',
            'branches' => [
                ['name' => 'Chi nhánh Hải Châu', 'phone' => '0900 002 101', 'address' => '40 Bạch Đằng, Hải Châu, Đà Nẵng'],
                ['name' => 'Chi nhánh Sơn Trà', 'phone' => '0900 002 102', 'address' => '120 Võ Nguyên Giáp, Sơn Trà, Đà Nẵng'],
            ],
            'accounts' => [
                SalonRoles::OWNER => 'Hoàng Thị Sen',
                SalonRoles::MANAGER => 'Phan Đức Huy',
                SalonRoles::RECEPTIONIST => 'Trương Mỹ Duyên',
                SalonRoles::TECHNICIAN => 'Cao Thị Ngọc',
            ],
        ],
    ];

    public function run(): void
    {
        foreach (Demo::SALONS as $key => $demo) {
            $data = self::SALONS[$key];

            $salon = Salon::firstOrCreate(
                ['name' => $demo['name']],
                ['phone' => $data['phone'], 'address' => $data['address'], 'is_active' => true],
            );

            foreach ($data['branches'] as $branch) {
                $salon->branches()->firstOrCreate(
                    ['name' => $branch['name']],
                    ['phone' => $branch['phone'], 'address' => $branch['address'], 'is_active' => true],
                );
            }

            foreach ($data['accounts'] as $role => $name) {
                $user = User::firstOrCreate(
                    ['email' => Demo::email(self::EMAIL_NAMES[$role], $key)],
                    ['name' => $name, 'password' => Demo::PASSWORD, 'email_verified_at' => now()],
                );

                $user->syncRoles([$role]);
                $salon->members()->syncWithoutDetaching([$user->id]);
            }
        }
    }
}
