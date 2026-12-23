<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // These two rows were superseded in the current team roster. Keep the
        // historical records, but do not publish them as current team members.
        foreach ([13 => 'Salam Muhammad Thoriq', 14 => 'Eka julianto agustin'] as $row => $name) {
            DB::table('teams')->where('dataset_key', sha1('Tim:' . $row))
                ->where('nama', $name)->update(['status' => 'Draft']);
        }
    }

    public function down(): void
    {
        // A rollback must not republish an outdated roster automatically.
    }
};
