<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_super_admin_can_update_their_own_basic_details(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'admin_role' => 'content_admin',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'name' => 'Updated Admin',
            'email' => 'updated-admin@example.com',
            'is_admin' => true,
            'admin_role' => 'super_admin',
            'is_active' => true,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'User updated successfully.');

        $admin->refresh();

        $this->assertSame('Updated Admin', $admin->name);
        $this->assertSame('updated-admin@example.com', $admin->email);
        $this->assertTrue($admin->is_admin);
        $this->assertSame('content_admin', $admin->admin_role);
    }

    public function test_non_super_admin_cannot_edit_other_admin_accounts(): void
    {
        $actor = User::factory()->create([
            'is_admin' => true,
            'admin_role' => 'content_admin',
        ]);

        $otherAdmin = User::factory()->create([
            'is_admin' => true,
            'admin_role' => 'analytics_admin',
        ]);

        $response = $this->actingAs($actor)->from('/admin/users')->put("/admin/users/{$otherAdmin->id}", [
            'name' => 'Blocked Update',
            'email' => 'blocked@example.com',
            'is_admin' => true,
            'admin_role' => 'super_admin',
            'is_active' => true,
        ]);

        $response->assertRedirect('/admin/users');
        $response->assertSessionHas('error', 'Only super admins can edit other admin accounts.');

        $otherAdmin->refresh();

        $this->assertNotSame('Blocked Update', $otherAdmin->name);
        $this->assertNotSame('blocked@example.com', $otherAdmin->email);
        $this->assertSame('analytics_admin', $otherAdmin->admin_role);
    }

    public function test_admin_can_delete_another_user(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'admin_role' => 'content_admin',
        ]);

        $user = User::factory()->create();

        $response = $this->actingAs($admin)->delete("/admin/users/{$user->id}");

        $response->assertRedirect();
        $response->assertSessionHas('success', 'User deleted successfully.');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'admin_role' => 'content_admin',
        ]);

        $response = $this->actingAs($admin)->from('/admin/users')->delete("/admin/users/{$admin->id}");

        $response->assertRedirect('/admin/users');
        $response->assertSessionHas('error', 'You cannot delete your own account.');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
