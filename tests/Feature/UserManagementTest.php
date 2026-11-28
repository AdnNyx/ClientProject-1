<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_toggle_user_with_audit_logs(): void
    {
        $admin = User::factory()->admin()->create();

        $createResponse = $this->actingAs($admin)->post('/users', [
            'name' => 'Ahmad Fauzi',
            'username' => 'ahmad_fauzi',
            'email' => 'ahmad.fauzi@pkb.go.id',
            'nip_nrp' => '199301012020011005',
            'role' => Role::PETUGAS->value,
            'password' => 'Password#2026',
            'password_confirmation' => 'Password#2026',
            'is_active' => '1',
        ]);

        $createResponse->assertRedirect('/users');

        $createdUser = User::query()->where('username', 'ahmad_fauzi')->firstOrFail();
        $this->assertTrue($createdUser->is_active);
        $this->assertSame(Role::PETUGAS, $createdUser->role);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'CREATE_USER',
            'target_id' => $createdUser->id,
        ]);

        $updateResponse = $this->actingAs($admin)->put("/users/{$createdUser->id}", [
            'name' => 'Ahmad Fauzi S.T.',
            'username' => 'ahmad_fauzi',
            'email' => 'ahmad.fauzi@pkb.go.id',
            'nip_nrp' => '199301012020011005',
            'role' => Role::ADMIN->value,
            'is_active' => '1',
        ]);

        $updateResponse->assertRedirect('/users');
        $this->assertSame(Role::ADMIN, $createdUser->fresh()->role);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'UPDATE_USER',
            'target_id' => $createdUser->id,
        ]);

        $toggleResponse = $this->actingAs($admin)->patch("/users/{$createdUser->id}/toggle-status");
        $toggleResponse->assertRedirect('/users');
        $this->assertFalse($createdUser->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'DEACTIVATE_USER',
            'target_id' => $createdUser->id,
        ]);
        $this->assertSame(3, AuditLog::query()->count());
    }

    public function test_admin_cannot_demote_or_deactivate_themselves(): void
    {
        $admin = User::factory()->admin()->create(['is_active' => true]);

        $toggleSelf = $this->actingAs($admin)->from('/users')->patch("/users/{$admin->id}/toggle-status");
        $toggleSelf->assertRedirect('/users');
        $toggleSelf->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);

        $updateSelf = $this->actingAs($admin)->from("/users/{$admin->id}/edit")->put("/users/{$admin->id}", [
            'name' => $admin->name,
            'username' => $admin->username,
            'email' => $admin->email,
            'nip_nrp' => $admin->nip_nrp,
            'role' => Role::PETUGAS->value,
            'is_active' => '0',
        ]);

        $updateSelf->assertSessionHasErrors(['role', 'is_active']);
        $this->assertSame(Role::ADMIN, $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);
    }
}
