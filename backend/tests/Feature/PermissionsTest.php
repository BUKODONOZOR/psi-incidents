<?php

use App\Models\Incident;
use App\Models\User;

it('grants admin full access to incidents endpoints', function () {
    $admin = User::factory()->create(); $admin->syncRoles(['admin']);

    $this->actingAs($admin, 'sanctum')->getJson('/api/incidents')->assertOk();
    $this->actingAs($admin, 'sanctum')->getJson('/api/dashboard')->assertOk();
    $this->actingAs($admin, 'sanctum')->getJson('/api/users')->assertOk();
});

it('blocks basic users from listing all users', function () {
    $user = User::factory()->create(); $user->syncRoles(['user']);

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/users')
        ->assertStatus(403)
        ->assertJsonPath('message', 'No tienes permiso para ver usuarios.');
});

it('blocks basic users from deleting incidents', function () {
    $user = User::factory()->create(); $user->syncRoles(['user']);
    $incident = Incident::factory()->create();

    $this->actingAs($user, 'sanctum')
        ->deleteJson("/api/incidents/{$incident->id}")
        ->assertStatus(403);
});

it('blocks agents from deleting incidents (only admin can)', function () {
    $agent = User::factory()->create(); $agent->syncRoles(['agent']);
    $incident = Incident::factory()->create();

    $this->actingAs($agent, 'sanctum')
        ->deleteJson("/api/incidents/{$incident->id}")
        ->assertStatus(403);
});

it('blocks agents from accessing user management', function () {
    $agent = User::factory()->create(); $agent->syncRoles(['agent']);

    $this->actingAs($agent, 'sanctum')
        ->postJson('/api/users', [
            'name' => 'X', 'email' => 'x@y.z', 'password' => 'secret123', 'role' => 'user',
        ])->assertStatus(403);
});

it('returns specific message when an action is denied', function () {
    $agent = User::factory()->create(); $agent->syncRoles(['agent']);
    $other = User::factory()->create();

    $this->actingAs($agent, 'sanctum')
        ->deleteJson("/api/users/{$other->id}")
        ->assertStatus(403)
        ->assertJsonPath('message', 'No tienes permiso para eliminar usuarios.');
});

it('allows granular permissions to override role limitations', function () {
    $agent = User::factory()->create(); $agent->syncRoles(['agent']);
    $incident = Incident::factory()->create();

    // Por defecto, agente NO puede eliminar
    $this->actingAs($agent, 'sanctum')
        ->deleteJson("/api/incidents/{$incident->id}")
        ->assertStatus(403);

    // Otorgamos permiso directo granular
    $agent->givePermissionTo('incidents.delete');

    $this->actingAs($agent, 'sanctum')
        ->deleteJson("/api/incidents/{$incident->id}")
        ->assertOk();
});
