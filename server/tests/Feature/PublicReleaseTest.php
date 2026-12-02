<?php

namespace Tests\Feature;

use App\Models\Release;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicReleaseTest extends TestCase
{
    use RefreshDatabase;
    public function test_android_visitors_get_an_apk_download(): void
    {
        Release::create(['platform' => 'android_apk', 'version' => '1.2.3', 'channel' => 'stable', 'is_published' => true, 'file_source' => 'external_url', 'external_url' => 'https://downloads.example.test/noty.apk', 'sha256' => str_repeat('a', 64)]);
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14)')->get('/')->assertOk()->assertSee('/download/android_apk/1.2.3');
    }
    public function test_download_records_event_and_supports_ranges(): void
    {
        Storage::fake('local'); Storage::disk('local')->put('releases/noty.apk', 'abcdef');
        $release = Release::create(['platform' => 'android_apk', 'version' => '1.0.0', 'channel' => 'stable', 'is_published' => true, 'file_source' => 'upload', 'file_path' => 'releases/noty.apk']);
        $response = $this->withHeader('Range', 'bytes=1-3')->get('/download/android_apk/1.0.0');
        $response->assertStatus(206)->assertHeader('Content-Range', 'bytes 1-3/6');
        $this->assertSame('bcd', $response->streamedContent()); $this->assertDatabaseHas('download_events', ['release_id' => $release->id]);
    }
    public function test_unpublished_releases_and_traversal_are_not_exposed(): void
    {
        Release::create(['platform' => 'android_apk', 'version' => '9.9.9', 'channel' => 'stable', 'is_published' => false, 'file_source' => 'external_url', 'external_url' => 'https://example.test/a']);
        $this->get('/download')->assertDontSee('9.9.9'); $this->get('/download/android_apk/../../secret')->assertNotFound();
    }
    public function test_update_flags_are_correct(): void
    {
        Release::create(['platform' => 'android_apk', 'version' => '2.1.0', 'min_supported_version' => '2.0.0', 'channel' => 'stable', 'is_published' => true, 'file_source' => 'external_url', 'external_url' => 'https://example.test/a', 'sha256' => str_repeat('a', 64)]);
        $this->getJson('/api/v1/app/latest?platform=android_apk&current=1.0.0')->assertOk()->assertJson(['latest_version' => '2.1.0', 'update_available' => true, 'mandatory' => true]);
    }
}
