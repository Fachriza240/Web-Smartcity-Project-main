<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['programs', 'projects', 'partners', 'teams'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('requires_admin_approval')->default(false);
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['programs', 'projects', 'partners', 'teams'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('submitted_by');
                $table->dropConstrainedForeignId('approved_by');
                $table->dropColumn(['requires_admin_approval', 'approved_at']);
            });
        }
    }
};
