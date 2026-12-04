<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class KetuaSmartCitySeeder extends Seeder
{
    public function run(): void
    {
        $this->call(StaffAccountEmailSeeder::class);
        DB::transaction(function () {
            $email = 'coesmartcityoffice@gmail.com';
            $existing = User::where('email', $email)->first();
            if ($existing) {
                if ($existing->role !== 'ketua') {
                    throw new \RuntimeException('Email Ketua sudah digunakan oleh peran lain.');
                }
                return;
            }
            $hash = User::where('email', 'smartcity1945@gmail.com')->where('role', 'admin')->value('password')
                ?? User::where('role', 'admin')->value('password')
                ?? Hash::make(AkunSeeder::PASSWORD);
            DB::table('users')->insert([
                'fullname' => 'Ketua Smart City', 'email' => $email, 'password' => $hash,
                'role' => 'ketua', 'registration_status' => User::STATUS_APPROVED, 'is_active' => true,
                'last_login_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
        $this->command?->info('Akun Ketua Smart City tersedia dengan akses baca saja.');
    }
}
