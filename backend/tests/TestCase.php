<?php

namespace Tests;

use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Limpiar la caché de permisos antes de cada test
        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();

        // Sembrar roles base si la tabla existe
        if (\Schema::hasTable('roles')) {
            $this->seed(RoleSeeder::class);
        }
    }
}
