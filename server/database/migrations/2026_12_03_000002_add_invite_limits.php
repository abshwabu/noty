<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { Schema::table('invite_codes', function (Blueprint $table) { $table->timestamp('expires_at')->nullable(); $table->unsignedInteger('max_uses')->nullable(); $table->unsignedInteger('uses')->default(0); }); } public function down(): void { Schema::table('invite_codes', fn (Blueprint $table) => $table->dropColumn(['expires_at','max_uses','uses'])); } };
