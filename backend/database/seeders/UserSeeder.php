<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@psicol.co'],
            ['name' => 'Administrador Psicol', 'password' => Hash::make('password')]
        );
        $admin->syncRoles(['admin']);

        $agent = User::firstOrCreate(
            ['email' => 'agente@psicol.co'],
            ['name' => 'Agente de Soporte', 'password' => Hash::make('password')]
        );
        $agent->syncRoles(['agent']);

        $user = User::firstOrCreate(
            ['email' => 'usuario@psicol.co'],
            ['name' => 'Usuario Demo', 'password' => Hash::make('password')]
        );
        $user->syncRoles(['user']);

        // Additional agents and users for incident assignment variety
        for ($i = 1; $i <= 7; $i++) {
            $agent = User::firstOrCreate(
                ['email' => "agente{$i}@psicol.co"],
                ['name' => "Agente {$i}", 'password' => Hash::make('password')]
            );
            $agent->syncRoles(['agent']);
        }

        for ($i = 1; $i <= 12; $i++) {
            $u = User::firstOrCreate(
                ['email' => "usuario{$i}@psicol.co"],
                ['name' => "Usuario {$i}", 'password' => Hash::make('password')]
            );
            $u->syncRoles(['user']);
        }
    }
}
