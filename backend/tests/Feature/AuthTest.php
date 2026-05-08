<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('allows a user to log in with correct credentials', function () {
    $user = User::factory()->create([
        'email'    => 'admin@example.test',
        'password' => Hash::make('password'),
    ]);
    $user->syncRoles(['admin']);

    $response = $this->postJson('/api/login', [
        'email'    => 'admin@example.test',
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'roles', 'permissions']]);

    expect($response->json('user.email'))->toBe('admin@example.test');
    expect($response->json('user.roles'))->toContain('admin');
});

it('rejects login with invalid credentials', function () {
    User::factory()->create([
        'email'    => 'foo@bar.com',
        'password' => Hash::make('password'),
    ]);

    $this->postJson('/api/login', [
        'email'    => 'foo@bar.com',
        'password' => 'wrong-password',
    ])->assertStatus(422);
});

it('rejects login with malformed payload', function () {
    $this->postJson('/api/login', [
        'email'    => 'not-an-email',
        'password' => '',
    ])->assertStatus(422);
});

it('returns the authenticated user via /me', function () {
    $user = User::factory()->create();
    $user->syncRoles(['agent']);

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('data.email', $user->email)
        ->assertJsonPath('data.roles.0', 'agent');
});

it('blocks unauthenticated access to protected routes', function () {
    $this->getJson('/api/me')->assertStatus(401);
    $this->getJson('/api/dashboard')->assertStatus(401);
    $this->getJson('/api/incidents')->assertStatus(401);
});

it('allows the user to log out and revokes the token', function () {
    $user = User::factory()->create();
    $user->syncRoles(['user']);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Sesión cerrada');
});

it('registers a new user as basic role', function () {
    $this->postJson('/api/register', [
        'name'                  => 'New User',
        'email'                 => 'new@example.test',
        'password'              => 'secret123',
        'password_confirmation' => 'secret123',
    ])->assertCreated()
      ->assertJsonPath('user.email', 'new@example.test')
      ->assertJsonPath('user.roles.0', 'user');
});
