<?php

namespace Modules\Salons\Seeders;

use App\Models\User;
use Database\Seeders\DemoSeeder as Demo;
use Illuminate\Database\Seeder;
use Modules\Salons\Models\Salon;
use Modules\Salons\Support\SalonRoles;

/**
 * The demo salon: a hair and nail shop with two branches and one account
 * for each salon role.
 */
class DemoSeeder extends Seeder
{
    /**
     * @var array<string, array{name: string, email: string}>
     */
    public const ACCOUNTS = [
        SalonRoles::OWNER => ['name' => 'Nguyễn Thị Mây', 'email' => 'chu'],
        SalonRoles::MANAGER => ['name' => 'Trần Minh Khoa', 'email' => 'quanly'],
        SalonRoles::RECEPTIONIST => ['name' => 'Lê Thu Hà', 'email' => 'letan'],
        SalonRoles::TECHNICIAN => ['name' => 'Phạm Ngọc Lan', 'email' => 'kythuat'],
    ];

    public function run(): void
    {
        $salon = Salon::firstOrCreate(
            ['name' => Demo::SALON_NAME],
            ['phone' => '0900 000 100', 'address' => '12 Lê Lợi, Quận 1, TP. Hồ Chí Minh', 'is_active' => true],
        );

        $branches = [
            ['name' => 'Chi nhánh Quận 1', 'phone' => '0900 000 101', 'address' => '12 Lê Lợi, Quận 1, TP. Hồ Chí Minh'],
            ['name' => 'Chi nhánh Quận 3', 'phone' => '0900 000 102', 'address' => '85 Võ Văn Tần, Quận 3, TP. Hồ Chí Minh'],
        ];

        foreach ($branches as $branch) {
            $salon->branches()->firstOrCreate(
                ['name' => $branch['name']],
                ['phone' => $branch['phone'], 'address' => $branch['address'], 'is_active' => true],
            );
        }

        foreach (self::ACCOUNTS as $role => $account) {
            $user = User::firstOrCreate(
                ['email' => $account['email'].'@'.Demo::EMAIL_DOMAIN],
                ['name' => $account['name'], 'password' => Demo::PASSWORD, 'email_verified_at' => now()],
            );

            $user->syncRoles([$role]);
            $salon->members()->syncWithoutDetaching([$user->id]);
        }
    }
}
