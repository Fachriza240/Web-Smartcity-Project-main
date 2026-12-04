<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\DosenAccountService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class StaffAccountSetupSeeder extends Seeder
{
    public function run(): void
    {
        $deleted = DB::transaction(function () {
            $accounts = [];
            foreach (['smartcitycoe@gmail.com' => 'content_creator', 'coesmartcityoffice@gmail.com' => 'ketua'] as $email => $role) {
                $user = User::where(User::emailCredential($email))->lockForUpdate()->first();
                if (! $user || $user->role !== $role) {
                    throw new RuntimeException('Akun staf yang dituju tidak tersedia atau perannya tidak sesuai. Perubahan dibatalkan.');
                }
                $accounts[] = $user;
            }

            foreach ($accounts as $user) {
                if (! Hash::check(AkunSeeder::STAFF_PASSWORD, $user->password)) {
                    $user->forceFill(['password' => AkunSeeder::STAFF_PASSWORD])->save();
                }
                app(DosenAccountService::class)->revokeAuthentication($user);
            }

            $examples = User::where('role', 'content_creator')->whereIn('email', [
                'creator.pending@smartcity.ac.id',
                'creator.pending2@smartcity.ac.id',
                'creator.rejected@smartcity.ac.id',
            ])->lockForUpdate()->get();

            foreach ($examples as $user) {
                foreach (['publications', 'hkis', 'aktivitas_dosen'] as $table) {
                    if (DB::table($table)->where('user_id', $user->id)->exists()) {
                        throw new RuntimeException('Akun contoh memiliki karya terkait. Perubahan dibatalkan agar data karya tetap tersimpan.');
                    }
                }
                foreach (['programs', 'projects', 'partners', 'teams'] as $table) {
                    if (DB::table($table)->where('submitted_by', $user->id)->exists()) {
                        throw new RuntimeException('Akun contoh memiliki pengajuan terkait. Perubahan dibatalkan agar data pengajuan tetap tersimpan.');
                    }
                }
                app(DosenAccountService::class)->revokeAuthentication($user);
                $user->notifications()->delete();
                $user->delete();
            }

            return $examples->count();
        });

        $this->command?->info("{$deleted} akun contoh dihapus. Password kedua akun staf sudah diperbarui.");
    }
}
