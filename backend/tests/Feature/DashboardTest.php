<?php

use App\Models\Incident;
use App\Models\User;

it('returns dashboard metrics with required fields', function () {
    $admin = User::factory()->create(); $admin->syncRoles(['admin']);

    Incident::factory()->count(3)->create(['status' => 'open',     'priority' => 'high']);
    Incident::factory()->count(2)->create(['status' => 'resolved', 'priority' => 'low']);
    Incident::factory()->count(1)->create([
        'status'   => 'open',
        'priority' => 'critical',
        'due_date' => now()->subDays(1),
    ]);

    $response = $this->actingAs($admin, 'sanctum')->getJson('/api/dashboard');

    $response->assertOk()
        ->assertJsonStructure(['total', 'overdue', 'by_status', 'by_priority', 'trend_14d']);

    expect($response->json('total'))->toBe(6);
    expect($response->json('overdue'))->toBe(1);
    expect($response->json('by_status.open'))->toBe(4);
    expect($response->json('by_status.resolved'))->toBe(2);
});

it('blocks dashboard for users without incidents.view permission', function () {
    $user = User::factory()->create();
    // Quitamos el rol completamente para que no tenga ningún permiso
    $user->syncRoles([]);

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/dashboard')
        ->assertStatus(403);
});
