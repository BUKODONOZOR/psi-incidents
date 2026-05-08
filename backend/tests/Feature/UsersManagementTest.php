<?php

use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->admin->syncRoles(['admin']);
});

it('lists all users for admin', function () {
    User::factory()->count(3)->create();

    $response = $this->actingAs($this->admin, 'sanctum')->getJson('/api/users');

    $response->assertOk();
    expect(count($response->json('data')))->toBe(4); // 3 + admin
});

it('creates a new user with role', function () {
    $payload = [
        'name'     => 'Nuevo agente',
        'email'    => 'new-agent@example.test',
        'password' => 'secret123',
        'role'     => 'agent',
    ];

    $response = $this->actingAs($this->admin, 'sanctum')
        ->postJson('/api/users', $payload);

    $response->assertCreated()
        ->assertJsonPath('data.email', 'new-agent@example.test')
        ->assertJsonPath('data.roles.0', 'agent');

    $this->assertDatabaseHas('users', ['email' => 'new-agent@example.test']);
});

it('rejects user creation with invalid role', function () {
    $this->actingAs($this->admin, 'sanctum')
        ->postJson('/api/users', [
            'name' => 'X', 'email' => 'x@y.z', 'password' => 'secret123', 'role' => 'super-god',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['role']);
});

it('rejects duplicate email', function () {
    User::factory()->create(['email' => 'taken@example.test']);

    $this->actingAs($this->admin, 'sanctum')
        ->postJson('/api/users', [
            'name' => 'X', 'email' => 'taken@example.test', 'password' => 'secret123', 'role' => 'user',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['email']);
});

it('updates a user role', function () {
    $target = User::factory()->create();
    $target->syncRoles(['user']);

    $this->actingAs($this->admin, 'sanctum')
        ->putJson("/api/users/{$target->id}", ['role' => 'agent'])
        ->assertOk()
        ->assertJsonPath('data.roles.0', 'agent');
});

it('deletes a user', function () {
    $target = User::factory()->create();

    $this->actingAs($this->admin, 'sanctum')
        ->deleteJson("/api/users/{$target->id}")
        ->assertOk();

    $this->assertDatabaseMissing('users', ['id' => $target->id]);
});

it('prevents an admin from deleting their own account', function () {
    $this->actingAs($this->admin, 'sanctum')
        ->deleteJson("/api/users/{$this->admin->id}")
        ->assertStatus(422)
        ->assertJsonPath('message', 'No puedes eliminar tu propia cuenta.');
});

it('syncs granular permissions on a user (hot reload)', function () {
    $target = User::factory()->create();
    $target->syncRoles(['user']);

    $response = $this->actingAs($this->admin, 'sanctum')
        ->putJson("/api/users/{$target->id}/permissions", [
            'permissions' => ['incidents.delete', 'incidents.export'],
        ]);

    $response->assertOk();

    $target->refresh();
    expect($target->hasPermissionTo('incidents.delete', 'web'))->toBeTrue();
    expect($target->hasPermissionTo('incidents.export', 'web'))->toBeTrue();
});

it('returns the list of available roles with their permissions', function () {
    $this->actingAs($this->admin, 'sanctum')
        ->getJson('/api/users/roles')
        ->assertOk()
        ->assertJsonStructure([['id', 'name', 'permissions']]);
});

it('returns all available permissions grouped by module', function () {
    $response = $this->actingAs($this->admin, 'sanctum')
        ->getJson('/api/users/permissions');

    $response->assertOk();
    expect($response->json())->toHaveKeys(['incidents', 'users', 'audits']);
});
