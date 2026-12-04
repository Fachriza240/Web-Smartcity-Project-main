<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StaffAccountEmailSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            foreach ([
                ['content_creator', 'creator@smartcity.ac.id', 'smartcitycoe@gmail.com'],
                ['ketua', 'ketuasmartcity@gmail.com', 'coesmartcityoffice@gmail.com'],
            ] as [$role, $oldEmail, $newEmail]) {
                $old = User::where(User::emailCredential($oldEmail))->lockForUpdate()->first();
                $existing = User::where(User::emailCredential($newEmail))->lockForUpdate()->first();

                if (($old && $old->role !== $role)
                    || ($existing && $existing->role !== $role)
                    || ($old && $existing && $old->id !== $existing->id)) {
                    throw new RuntimeException('Email akun staf berbenturan dengan akun lain. Tidak ada email yang diubah.');
                }

                if ($old) {
                    $old->forceFill(['email' => $newEmail])->save();
                }
            }
        });

        $this->command?->info('Email akun staf diperbarui jika akun lama tersedia. Password tidak diubah.');
    }
}
