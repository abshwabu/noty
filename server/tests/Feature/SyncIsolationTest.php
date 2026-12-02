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
}
