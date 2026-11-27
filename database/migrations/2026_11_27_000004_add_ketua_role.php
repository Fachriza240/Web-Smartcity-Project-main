<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->roles(['admin', 'dosen', 'content_creator', 'ketua']);
    }

    public function down(): void
    {
        if (DB::table('users')->where('role', 'ketua')->exists()) {
            throw new RuntimeException('Pindahkan akun Ketua ke peran lain sebelum rollback.');
        }
        $this->roles(['admin', 'dosen', 'content_creator']);
    }

    private function roles(array $roles): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $list = implode(',', array_map(fn ($role) => "'{$role}'", $roles));
            DB::statement("ALTER TABLE `users` MODIFY `role` ENUM({$list}) NOT NULL DEFAULT 'dosen'");
            return;
        }
        Schema::table('users', fn (Blueprint $table) => $table->enum('role', $roles)->default('dosen')->change());
    }
};
