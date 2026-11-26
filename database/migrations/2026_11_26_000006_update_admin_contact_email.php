<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->rename('admin@smartcity.ac.id', 'smartcity1945@gmail.com');
    }

    public function down(): void
    {
        $this->rename('smartcity1945@gmail.com', 'admin@smartcity.ac.id');
    }

    private function rename(string $from, string $to): void
    {
        DB::transaction(function () use ($from, $to) {
            $admin = DB::table('users')->where('email', $from)->where('role', 'admin')->lockForUpdate()->first();
            if (! $admin) {
                return;
            }
            if (DB::table('users')->where('email', $to)->where('id', '<>', $admin->id)->exists()) {
                throw new RuntimeException('Email tujuan sudah dipakai akun lain. Perubahan email admin dibatalkan.');
            }
            DB::table('users')->where('id', $admin->id)->update(['email' => $to, 'updated_at' => now()]);
        });
    }
};
