<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['news', 'programs', 'projects', 'partners'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('dataset_key', 64)->nullable()->unique();
                $table->json('dataset_payload')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['news', 'programs', 'projects', 'partners'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['dataset_key', 'dataset_payload']));
        }
    }
};
