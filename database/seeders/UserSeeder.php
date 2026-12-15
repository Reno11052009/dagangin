<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Seller;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Demo Pembeli', 'email' => 'pembeli@example.com', 'phone' => '081234567890'],
            ['name' => 'Demo Seller', 'email' => 'seller@example.com', 'phone' => '081234567891'],
        ];

        foreach ($users as $user) {
            User::firstOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'phone' => $user['phone'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ],
            );
        }

        $sellerUser = User::where('email', 'seller@example.com')->first();

        Seller::firstOrCreate(
            ['user_id' => $sellerUser->id],
            [
                'nama_toko' => 'Toko Demo',
                'alamat' => 'Alamat toko demo',
                'no_telp' => $sellerUser->phone,
                'email' => $sellerUser->email,
            ],
        );
    }
}
