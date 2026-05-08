<?php

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature');
uses(TestCase::class)->in('Unit');

/*
|--------------------------------------------------------------------------
| Helpers globales
|--------------------------------------------------------------------------
*/

function actingAsAdmin()
{
    $user = \App\Models\User::factory()->create();
    $user->syncRoles(['admin']);
    return test()->actingAs($user, 'sanctum');
}

function actingAsAgent()
{
    $user = \App\Models\User::factory()->create();
    $user->syncRoles(['agent']);
    return test()->actingAs($user, 'sanctum');
}

function actingAsBasicUser()
{
    $user = \App\Models\User::factory()->create();
    $user->syncRoles(['user']);
    return test()->actingAs($user, 'sanctum');
}
