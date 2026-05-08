<?php

namespace Database\Factories;

use App\Models\Incident;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class IncidentFactory extends Factory
{
    protected $model = Incident::class;

    public function definition(): array
    {
        $titles = [
            'Error al iniciar sesión', 'Servidor de correo caído', 'Lentitud en reportes',
            'Falla en módulo de facturación', 'Solicitud de nuevo usuario', 'Problema con impresora de red',
            'No carga el dashboard', 'Solicitud de cambio de contraseña', 'Backup fallido',
            'Permisos insuficientes en carpeta', 'VPN no conecta', 'Pantalla azul en equipo',
            'Cambio de hardware', 'Migración de servidor', 'Actualización de software',
            'Soporte aplicación móvil', 'Bug en formulario de registro', 'Datos inconsistentes',
            'Caída del sitio web', 'Error 500 en API',
        ];

        $createdAt = fake()->dateTimeBetween('-90 days', 'now');
        $dueDate   = fake()->boolean(80)
            ? fake()->dateTimeBetween('-15 days', '+30 days')
            : null;

        return [
            'title'       => fake()->randomElement($titles).' #'.fake()->numberBetween(1000, 9999),
            'description' => fake()->paragraphs(rand(1, 3), true),
            'priority'    => fake()->randomElement(Incident::PRIORITIES),
            'status'      => fake()->randomElement(Incident::STATUSES),
            'created_by'  => User::inRandomOrder()->value('id') ?? User::factory(),
            'assigned_to' => fake()->boolean(85) ? (User::inRandomOrder()->value('id') ?? null) : null,
            'due_date'    => $dueDate,
            'created_at'  => $createdAt,
            'updated_at'  => $createdAt,
        ];
    }
}
