<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->boolean('is_admin')->default(false);
            $table->unsignedBigInteger('quota_bytes')->default(524288000);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->bigIncrements('id'); $table->string('tokenable_type'); $table->ulid('tokenable_id'); $table->string('name'); $table->string('token', 64)->unique(); $table->text('abilities')->nullable(); $table->timestamp('last_used_at')->nullable(); $table->timestamp('expires_at')->nullable(); $table->timestamps(); $table->index(['tokenable_type', 'tokenable_id']);
        });
        Schema::create('invite_codes', function (Blueprint $t) { $t->id(); $t->string('code')->unique(); $t->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete(); $t->foreignUlid('used_by')->nullable()->constrained('users')->nullOnDelete(); $t->timestamp('used_at')->nullable(); $t->timestamps(); });
        Schema::create('devices', function (Blueprint $t) { $t->ulid('id')->primary(); $t->foreignUlid('user_id')->constrained()->cascadeOnDelete(); $t->string('name'); $t->string('platform')->nullable(); $t->timestamp('last_seen_at')->nullable(); $t->timestamp('revoked_at')->nullable(); $t->timestamps(); });
        Schema::create('vaults', function (Blueprint $t) { $t->ulid('id')->primary(); $t->foreignUlid('user_id')->constrained()->cascadeOnDelete(); $t->string('name'); $t->boolean('e2ee')->default(true); $t->binary('key_check')->nullable(); $t->timestamps(); $t->unique(['user_id','name']); });
        Schema::create('vault_files', function (Blueprint $t) { $t->id(); $t->foreignUlid('vault_id')->constrained()->cascadeOnDelete(); $t->string('path_id', 1024); $t->string('hash', 128)->nullable(); $t->unsignedBigInteger('size')->default(0); $t->unsignedBigInteger('version')->default(0); $t->boolean('deleted')->default(false); $t->ulid('updated_by_device')->nullable(); $t->timestamps(); $t->unique(['vault_id','path_id']); $t->index(['vault_id','version']); });
        Schema::create('changes', function (Blueprint $t) { $t->id(); $t->foreignUlid('vault_id')->constrained()->cascadeOnDelete(); $t->string('path_id', 1024); $t->string('hash', 128)->nullable(); $t->string('op', 16); $t->ulid('device_id')->nullable(); $t->timestamps(); $t->index(['vault_id','id']); });
        Schema::create('blobs', function (Blueprint $t) { $t->id(); $t->foreignUlid('vault_id')->constrained()->cascadeOnDelete(); $t->string('hash',128); $t->unsignedBigInteger('size'); $t->string('disk_path'); $t->string('status')->default('uploading'); $t->timestamp('expires_at'); $t->timestamps(); $t->unique(['vault_id','hash']); });
        Schema::create('device_cursors', function (Blueprint $t) { $t->id(); $t->foreignUlid('device_id')->constrained()->cascadeOnDelete(); $t->foreignUlid('vault_id')->constrained()->cascadeOnDelete(); $t->unsignedBigInteger('last_acked_cursor')->default(0); $t->timestamps(); $t->unique(['device_id','vault_id']); });
        Schema::create('blob_requests', function (Blueprint $t) { $t->id(); $t->foreignUlid('vault_id')->constrained()->cascadeOnDelete(); $t->string('hash',128); $t->ulid('requested_by_device'); $t->timestamp('fulfilled_at')->nullable(); $t->timestamps(); $t->unique(['vault_id','hash']); });
        Schema::create('sync_sessions', function (Blueprint $t) { $t->id(); $t->foreignUlid('user_id')->constrained()->cascadeOnDelete(); $t->ulid('device_id'); $t->foreignUlid('vault_id')->constrained()->cascadeOnDelete(); $t->timestamp('started_at'); $t->timestamp('finished_at')->nullable(); $t->unsignedInteger('files_pushed')->default(0); $t->unsignedInteger('files_pulled')->default(0); $t->unsignedInteger('conflicts')->default(0); $t->unsignedBigInteger('bytes')->default(0); $t->string('status')->default('running'); $t->text('error')->nullable(); });
        Schema::create('uploads', function (Blueprint $t) { $t->id(); $t->foreignUlid('vault_id')->constrained()->cascadeOnDelete(); $t->ulid('device_id'); $t->string('hash',128); $t->unsignedBigInteger('size'); $t->unsignedInteger('chunk_size'); $t->unsignedInteger('total_chunks'); $t->json('received')->nullable(); $t->string('directory'); $t->timestamp('expires_at'); $t->timestamps(); });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
        foreach (['invite_codes','uploads','sync_sessions','blob_requests','device_cursors','blobs','changes','vault_files','vaults','devices','personal_access_tokens'] as $table) Schema::dropIfExists($table);
    }
};
