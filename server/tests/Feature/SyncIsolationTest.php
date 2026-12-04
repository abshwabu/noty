<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
class SyncIsolationTest extends TestCase {
    use RefreshDatabase;
    public function test_public_config_and_health_are_available(): void { $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('status','ok'); $this->getJson('/api/v1/config')->assertOk()->assertJsonStructure(['max_chunk_bytes','blob_ttl_days','registration_mode']); }
    public function test_users_cannot_read_another_users_vault(): void { $a=User::create(['id'=>(string)Str::ulid(),'email'=>'a@example.com','name'=>'a','password'=>'password12345','quota_bytes'=>500*1048576]); $b=User::create(['id'=>(string)Str::ulid(),'email'=>'b@example.com','name'=>'b','password'=>'password12345','quota_bytes'=>500*1048576]); $vault=(string)Str::ulid(); \DB::table('vaults')->insert(['id'=>$vault,'user_id'=>$a->id,'name'=>'private','e2ee'=>1,'created_at'=>now(),'updated_at'=>now()]); $token=$b->createToken((string)Str::ulid())->plainTextToken; $this->withToken($token)->getJson('/api/v1/vaults/'.$vault.'/manifest')->assertNotFound(); }
    public function test_user_can_push_nested_paths_to_vault(): void {
        $reg = $this->postJson('/api/v1/register', ['email'=>'push@example.com','password'=>'password12345','device_name'=>'linux-test','platform'=>'linux'])->assertCreated();
        $token = $reg->json('token');
        $vault = $this->withToken($token)->postJson('/api/v1/vaults', ['name'=>'Notes','e2ee'=>true])->assertCreated()->json('id');
        $this->withToken($token)->postJson('/api/v1/vaults/'.$vault.'/push', [
            'files' => [
                ['path_id'=>'Welcome.md','hash'=>str_repeat('a',64),'size'=>12,'mtime'=>1700000000,'base_version'=>0,'deleted'=>false],
                ['path_id'=>'Things to build/Idea.md','hash'=>str_repeat('b',64),'size'=>24,'mtime'=>1700000001,'base_version'=>0,'deleted'=>false],
            ],
        ])->assertOk()->assertJsonCount(2, 'accepted');
        $this->withToken($token)->postJson('/api/v1/vaults/'.$vault.'/push', [
            'files' => [
                ['path_id'=>'/leading/slash.md','hash'=>str_repeat('c',64),'size'=>5,'mtime'=>1700000002,'base_version'=>0,'deleted'=>false],
            ],
        ])->assertStatus(422);
    }

    public function test_uploaded_blob_remains_downloadable_after_finish(): void {
        \Illuminate\Support\Facades\Storage::fake('local');
        $reg = $this->postJson('/api/v1/register', ['email'=>'blob@example.com','password'=>'password12345','device_name'=>'linux-test','platform'=>'linux'])->assertCreated();
        $token = $reg->json('token');
        $vault = $this->withToken($token)->postJson('/api/v1/vaults', ['name'=>'Notes','e2ee'=>true])->assertCreated()->json('id');
        $data = 'hello encrypted blob';
        $hash = hash('sha256', $data);
        $open = $this->withToken($token)->postJson('/api/v1/uploads', [
            'vault' => $vault,
            'hash' => $hash,
            'size' => strlen($data),
            'chunk_size' => 1024,
            'total_chunks' => 1,
        ])->assertCreated();
        $uploadId = $open->json('id');
        $this->withToken($token)->postJson("/api/v1/uploads/{$uploadId}/chunk/0", [
            'chunk_hex' => bin2hex($data),
        ])->assertOk();
        $this->withToken($token)->postJson("/api/v1/uploads/{$uploadId}/finish")->assertOk();
        $this->withToken($token)->get("/api/v1/blobs/{$hash}?vault={$vault}")->assertOk();
    }
}
