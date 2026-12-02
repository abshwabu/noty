<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('releases', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 40)->index();
            $table->string('version', 64);
            $table->string('channel', 16)->default('stable')->index();
            $table->text('changelog')->nullable();
            $table->string('min_supported_version', 64)->nullable();
            $table->string('file_source', 20)->default('upload');
            $table->string('file_path')->nullable();
            $table->text('external_url')->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('sha256', 64)->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('download_count')->default(0);
            $table->timestamps();
            $table->index(['platform', 'channel', 'is_published']);
        });

        Schema::create('landing_contents', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('app_name')->default('Noty');
            $table->string('tagline')->default('Private notes that work everywhere.');
            $table->text('hero_text')->nullable();
            $table->json('feature_cards')->nullable();
            $table->json('screenshots')->nullable();
            $table->json('faq_items')->nullable();
            $table->json('footer_links')->nullable();
            $table->string('contact_email')->nullable();
            $table->text('github_url')->nullable();
            $table->longText('privacy_markdown')->nullable();
            $table->longText('terms_markdown')->nullable();
            $table->timestamps();
        });

        Schema::create('download_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('release_id')->nullable()->constrained('releases')->nullOnDelete();
            $table->string('ip_hash', 64);
            $table->string('user_agent_family', 80)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['release_id', 'created_at']);
        });

        DB::table('landing_contents')->insert([
            'id' => 1,
            'hero_text' => 'A calm, local-first workspace for notes, ideas, and files. Sync only when you choose.',
            'feature_cards' => json_encode([
                ['icon' => '◌', 'title' => 'Offline by default', 'text' => 'Your notes stay useful without an account or a network connection.'],
                ['icon' => '⌁', 'title' => 'Private sync', 'text' => 'End-to-end encryption keeps note paths and file contents opaque to the relay.'],
                ['icon' => '↗', 'title' => 'Built for your devices', 'text' => 'Use the same vault on Linux and Android, with manual sync when you are ready.'],
            ]),
            'faq_items' => json_encode([
                ['question' => 'Does Noty require an account?', 'answer' => 'No. The app is fully usable offline. An account is only needed if you choose to configure sync.'],
                ['question' => 'What does the server store?', 'answer' => 'The relay stores account, device, vault metadata, encrypted blobs temporarily, and sync history. It never sees your plaintext note contents.'],
            ]),
            'screenshots' => json_encode([]),
            'footer_links' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('download_events');
        Schema::dropIfExists('landing_contents');
        Schema::dropIfExists('releases');
    }
};
