<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Quản trị viên SneakerHub',
                'email' => 'admin@sneakerhub.vn',
                'password' => Hash::make('admin123'),
                'phone' => '0901234567',
                'address' => '140 Lê Trọng Tấn, Phường Tây Thạnh, TP. Hồ Chí Minh',
                'role' => 'admin',
                'is_active' => true,
            ],
            [
                'name' => 'Nguyễn Văn Khách',
                'email' => 'khach@sneakerhub.vn',
                'password' => Hash::make('12345678'),
                'phone' => '0912345678',
                'address' => null,
                'role' => 'customer',
                'is_active' => true,
            ],
            [
                'name' => 'Trần Thảo Vy',
                'email' => 'thaovy@example.com',
                'password' => Hash::make('12345678'),
                'phone' => '0938111222',
                'address' => '88 Cách Mạng Tháng 8, Phường Xuân Hòa, TP. Hồ Chí Minh',
                'role' => 'customer',
                'is_active' => true,
            ],
            [
                'name' => 'Lê Hoàng Phúc',
                'email' => 'hoangphuc@example.com',
                'password' => Hash::make('12345678'),
                'phone' => '0979333444',
                'address' => '12 Võ Văn Ngân, Phường Thủ Đức, TP. Hồ Chí Minh',
                'role' => 'customer',
                'is_active' => true,
            ],
            [
                'name' => 'Phạm Ngọc Hân',
                'email' => 'ngochan@example.com',
                'password' => Hash::make('12345678'),
                'phone' => '0988555666',
                'address' => '45 Phan Xích Long, Phường Phú Nhuận, TP. Hồ Chí Minh',
                'role' => 'customer',
                'is_active' => true,
            ],
        ];

        foreach ($users as $item) {
            User::updateOrCreate(
                ['email' => $item['email']],
                array_merge($item, ['email_verified_at' => now()])
            );
        }
    }
}
