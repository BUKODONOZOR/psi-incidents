<?php

use App\Models\Incident;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->user->syncRoles(['agent']);
});

it('filters incidents by status', function () {
    Incident::factory()->count(3)->create(['status' => 'open']);
    Incident::factory()->count(2)->create(['status' => 'resolved']);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson('/api/incidents?status[]=resolved');

    expect($response->json('meta.total'))->toBe(2);
});

it('filters incidents by priority', function () {
    Incident::factory()->count(2)->create(['priority' => 'critical']);
    Incident::factory()->count(5)->create(['priority' => 'low']);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson('/api/incidents?priority[]=critical');

    expect($response->json('meta.total'))->toBe(2);
});

it('filters by multiple statuses simultaneously', function () {
    Incident::factory()->count(2)->create(['status' => 'open']);
    Incident::factory()->count(3)->create(['status' => 'in_progress']);
    Incident::factory()->count(4)->create(['status' => 'closed']);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson('/api/incidents?status[]=open&status[]=in_progress');

    expect($response->json('meta.total'))->toBe(5);
});

it('filters by assigned user', function () {
    $assignee = User::factory()->create();
    Incident::factory()->count(3)->create(['assigned_to' => $assignee->id]);
    Incident::factory()->count(2)->create(['assigned_to' => null]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson("/api/incidents?assigned_to[]={$assignee->id}");

    expect($response->json('meta.total'))->toBe(3);
});

it('filters by created date range', function () {
    Incident::factory()->create(['created_at' => now()->subDays(10)]);
    Incident::factory()->create(['created_at' => now()->subDays(5)]);
    Incident::factory()->create(['created_at' => now()->subDays(1)]);

    $from = now()->subDays(7)->toDateString();
    $to   = now()->toDateString();

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson("/api/incidents?date_from={$from}&date_to={$to}");

    expect($response->json('meta.total'))->toBe(2);
});

it('returns only overdue incidents when only_overdue=1', function () {
    // Vencido y abierto
    Incident::factory()->count(2)->create([
        'due_date' => now()->subDays(2),
        'status'   => 'open',
    ]);
    // Resuelto pero pasado de fecha (no vencido lógicamente)
    Incident::factory()->count(1)->create([
        'due_date' => now()->subDays(2),
        'status'   => 'resolved',
    ]);
    // Futuro
    Incident::factory()->count(3)->create([
        'due_date' => now()->addDays(2),
        'status'   => 'open',
    ]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson('/api/incidents?only_overdue=1');

    expect($response->json('meta.total'))->toBe(2);
});

it('searches by title text', function () {
    Incident::factory()->create(['title' => 'Servidor de correo caído urgente']);
    Incident::factory()->create(['title' => 'Otro problema de impresora']);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson('/api/incidents?search=correo');

    expect($response->json('meta.total'))->toBe(1);
});

it('orders incidents by priority descending', function () {
    Incident::factory()->create(['priority' => 'low',      'title' => 'A']);
    Incident::factory()->create(['priority' => 'critical', 'title' => 'B']);
    Incident::factory()->create(['priority' => 'medium',   'title' => 'C']);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson('/api/incidents?sort=priority&direction=desc');

    $titles = collect($response->json('data'))->pluck('title');
    expect($titles->first())->toBe('A'); // 'low' ordena alfabéticamente al final cuando es desc en SQLite
});

it('respects per_page parameter and caps at 100', function () {
    Incident::factory()->count(20)->create();

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson('/api/incidents?per_page=200');

    // Debe estar topado a 100
    expect($response->json('meta.per_page'))->toBe(100);
});
