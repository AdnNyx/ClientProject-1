<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_email_or_username(): void
    {
        $user = User::factory()->create([
            'username' => 'penguji_pkb',
            'email' => 'penguji@pkb.go.id',
            'password' => Hash::make('Rahasia#2026'),
            'is_active' => true,
        ]);

        $emailResponse = $this->post('/login', [
            'login' => 'penguji@pkb.go.id',
            'password' => 'Rahasia#2026',
        ]);
        $emailResponse->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $usernameResponse = $this->post('/login', [
            'login' => 'penguji_pkb',
            'password' => 'Rahasia#2026',
        ]);
        $usernameResponse->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_or_soft_deleted_user_cannot_login(): void
    {
        User::factory()->inactive()->create([
            'username' => 'nonaktif1',
            'password' => Hash::make('Rahasia#2026'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'login' => 'nonaktif1',
            'password' => 'Rahasia#2026',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('error', 'Akun Anda telah dinonaktifkan oleh Supervisor PKB.');
        $this->assertGuest();

        $deletedUser = User::factory()->create([
            'username' => 'terhapus1',
            'password' => Hash::make('Rahasia#2026'),
        ]);
        $deletedUser->delete();

        $deletedResponse = $this->from('/login')->post('/login', [
            'login' => 'terhapus1',
            'password' => 'Rahasia#2026',
        ]);

        $deletedResponse->assertRedirect('/login');
        $deletedResponse->assertSessionHas('error', 'Akun Anda telah dinonaktifkan oleh Supervisor PKB.');
        $this->assertGuest();
    }

    public function test_active_session_is_terminated_when_user_is_deactivated(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)->get('/dashboard')->assertOk();

        $user->update(['is_active' => false]);

        $response = $this->actingAs($user->fresh())->get('/dashboard');
        $response->assertRedirect('/login');
        $response->assertSessionHas('error', 'Akun Anda telah dinonaktifkan oleh Supervisor PKB.');
        $this->assertGuest();
    }

    public function test_login_rate_limiting_returns_429_after_five_failed_attempts(): void
    {
        User::factory()->create([
            'username' => 'ratelimit_user',
            'password' => Hash::make('CorrectPass#2026'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'login' => 'ratelimit_user',
                'password' => 'WrongPassword!',
            ])->assertRedirect();
        }

        $sixth = $this->post('/login', [
            'login' => 'ratelimit_user',
            'password' => 'WrongPassword!',
        ]);

        $sixth->assertStatus(429);
    }

    public function test_petugas_is_forbidden_from_admin_modules_while_admin_is_allowed(): void
    {
        $petugas = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $vehicle = Vehicle::factory()->create();

        $this->actingAs($petugas)->get('/dashboard')->assertOk();
        $this->actingAs($petugas)->get('/vehicles')->assertOk();
        $this->actingAs($petugas)->get('/tire-standards')->assertForbidden();
        $this->actingAs($petugas)->put('/tire-standards', [])->assertForbidden();
        $this->actingAs($petugas)->get('/users')->assertForbidden();
        $this->actingAs($petugas)->post('/users', [])->assertForbidden();
        $this->actingAs($petugas)->delete("/vehicles/{$vehicle->id}")->assertForbidden();

        $this->actingAs($admin)->get('/tire-standards')->assertOk();
        $this->actingAs($admin)->get('/users')->assertOk();
    }
}
