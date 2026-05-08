<?php

use App\Models\Incident;
use App\Models\User;

it('lists incidents with pagination, eager loading, and resource shape', function () {
    $user = User::factory()->create(); $user->syncRoles(['agent']);
    Incident::factory()->count(8)->create(['created_by' => $user->id]);

    $response = $this->actingAs($user, 'sanctum')
        ->getJson('/api/incidents?per_page=5');

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [['id', 'title', 'priority', 'status', 'creator']],
            'meta' => ['total', 'per_page', 'current_page'],
        ]);

    expect($response->json('meta.per_page'))->toBe(5);
});

it('creates a new incident with valid data', function () {
    $user = User::factory()->create(); $user->syncRoles(['agent']);

    $payload = [
        'title'       => 'Test incident from Pest',
        'description' => 'This is a description with enough characters.',
        'priority'    => 'high',
        'due_date'    => now()->addDays(3)->toDateString(),
    ];

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/incidents', $payload)
        ->assertCreated()
        ->assertJsonPath('data.title', 'Test incident from Pest')
        ->assertJsonPath('data.priority', 'high')
        ->assertJsonPath('data.created_by', $user->id);

    $this->assertDatabaseHas('incidents', [
        'title'      => 'Test incident from Pest',
        'priority'   => 'high',
        'created_by' => $user->id,
    ]);
});

it('rejects incident creation with invalid priority', function () {
    $user = User::factory()->create(); $user->syncRoles(['agent']);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/incidents', [
            'title'       => 'Bad priority',
            'description' => 'desc',
            'priority'    => 'super-critical',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['priority']);
});

it('rejects incident creation when title is missing', function () {
    $user = User::factory()->create(); $user->syncRoles(['agent']);

    $this->actingAs($user, 'sanctum')
        ->postJson('/api/incidents', [
            'description' => 'no title here',
            'priority'    => 'low',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['title']);
});

it('shows a single incident with creator and assignee loaded', function () {
    $creator  = User::factory()->create(['name' => 'Creator User']);
    $assignee = User::factory()->create(['name' => 'Assigned User']);
    $creator->syncRoles(['agent']);

    $incident = Incident::factory()->create([
        'created_by'  => $creator->id,
        'assigned_to' => $assignee->id,
    ]);

    $this->actingAs($creator, 'sanctum')
        ->getJson("/api/incidents/{$incident->id}")
        ->assertOk()
        ->assertJsonPath('data.creator.name', 'Creator User')
        ->assertJsonPath('data.assignee.name', 'Assigned User');
});

it('updates an existing incident', function () {
    $user = User::factory()->create(); $user->syncRoles(['agent']);
    $incident = Incident::factory()->create(['created_by' => $user->id, 'status' => 'open']);

    $this->actingAs($user, 'sanctum')
        ->putJson("/api/incidents/{$incident->id}", ['status' => 'in_progress'])
        ->assertOk()
        ->assertJsonPath('data.status', 'in_progress');

    $this->assertDatabaseHas('incidents', [
        'id'     => $incident->id,
        'status' => 'in_progress',
    ]);
});

it('soft-deletes an incident when admin', function () {
    $admin = User::factory()->create(); $admin->syncRoles(['admin']);
    $incident = Incident::factory()->create();

    $this->actingAs($admin, 'sanctum')
        ->deleteJson("/api/incidents/{$incident->id}")
        ->assertOk();

    $this->assertSoftDeleted('incidents', ['id' => $incident->id]);
});
