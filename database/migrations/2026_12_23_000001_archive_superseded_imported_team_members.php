<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([13 => 'Salam Muhammad Thoriq', 14 => 'Eka julianto agustin'] as $row => $name) {
            DB::table('teams')->where('dataset_key', sha1('Tim:' . $row))
                ->where('nama', $name)->update(['status' => 'Draft']);
        }
    }

    public function down(): void
    {
    }
};
