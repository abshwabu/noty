<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Totp;
use App\Support\AdminSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $overrides = []): User
    {
        return User::create(array_merge(['id' => (string) Str::ulid(), 'email' => Str::random(8).'@example.com', 'name' => 'Test', 'password' => 'password12345', 'quota_bytes' => 500 * 1048576, 'is_super_admin' => false], $overrides));
    }

    public function test_normal_user_cannot_open_admin_panel(): void
    {
        $this->actingAs($this->user());
        $this->get('/admin')->assertForbidden();
    }

    public function test_admin_requires_two_factor_before_dashboard(): void
    {
        $admin = $this->user(['is_super_admin' => true, 'admin_totp_secret' => Totp::secret(), 'admin_recovery_codes' => ['ABC123']]);
        $this->actingAs($admin);
        $this->get('/admin')->assertRedirect('/admin/2fa');
    }

    public function test_verified_admin_can_render_dashboard(): void
    {
        $admin = $this->user(['is_super_admin' => true, 'admin_totp_secret' => Totp::secret(), 'admin_recovery_codes' => ['ABC123']]);
        $this->actingAs($admin)->withSession(['admin_2fa_verified' => true, 'admin_2fa_verified_at' => now()]);
        $this->get('/admin')->assertOk();
    }

    public function test_last_admin_cannot_be_removed(): void
    {
        $admin = $this->user(['is_super_admin' => true]);
        $this->artisan('sync:remove-admin', ['email' => $admin->email])->assertExitCode(1);
        $this->assertTrue((bool) $admin->fresh()->is_super_admin);
    }

    public function test_suspending_user_revokes_tokens(): void
    {
        $user = $this->user();
        $token = $user->createToken((string) Str::ulid())->plainTextToken;
        $user->update(['suspended_at' => now()]);
        DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->delete();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_api_registration_never_creates_an_admin(): void
    {
        $this->postJson('/api/v1/register', ['email'=>'new@example.com','password'=>'password12345','device_name'=>'Test'])->assertCreated();
        $this->assertFalse((bool) User::where('email','new@example.com')->value('is_super_admin'));
    }

    public function test_registration_setting_is_read_by_api_immediately(): void
    {
        AdminSettings::put('registration_mode', 'closed');
        $this->postJson('/api/v1/register', ['email'=>'closed@example.com','password'=>'password12345','device_name'=>'Test'])->assertForbidden();
    }
}
