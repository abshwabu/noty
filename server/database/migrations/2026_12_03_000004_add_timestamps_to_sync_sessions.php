<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sync_sessions', function (Blueprint $table): void {
            if (! Schema::hasColumn('sync_sessions', 'created_at')) {
                $table->timestamp('created_at')->nullable();
            }

            if (! Schema::hasColumn('sync_sessions', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('sync_sessions', function (Blueprint $table): void {
            if (Schema::hasColumn('sync_sessions', 'updated_at')) {
                $table->dropColumn('updated_at');
            }

            if (Schema::hasColumn('sync_sessions', 'created_at')) {
                $table->dropColumn('created_at');
            }
        });
    }
};
