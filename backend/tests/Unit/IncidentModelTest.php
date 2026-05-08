<?php

use App\Models\Incident;

it('has the correct priority and status constants', function () {
    expect(Incident::PRIORITIES)->toBe(['low', 'medium', 'high', 'critical']);
    expect(Incident::STATUSES)->toBe(['open', 'in_progress', 'resolved', 'closed', 'cancelled']);
});

it('correctly identifies overdue incidents via accessor', function () {
    $past = (new Incident([
        'due_date' => now()->subDays(3)->toDateString(),
        'status'   => 'open',
    ]));
    $past->due_date = now()->subDays(3);

    $future = new Incident();
    $future->due_date = now()->addDays(3);
    $future->status = 'open';

    $resolved = new Incident();
    $resolved->due_date = now()->subDays(3);
    $resolved->status = 'resolved';

    expect($past->is_overdue)->toBeTrue();
    expect($future->is_overdue)->toBeFalse();
    expect($resolved->is_overdue)->toBeFalse();
});

it('does not consider incidents without due date as overdue', function () {
    $i = new Incident();
    $i->due_date = null;
    $i->status = 'open';

    expect($i->is_overdue)->toBeFalse();
});
