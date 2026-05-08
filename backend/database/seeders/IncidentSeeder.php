<?php

namespace Database\Seeders;

use App\Models\Incident;
use Illuminate\Database\Seeder;

class IncidentSeeder extends Seeder
{
    public function run(): void
    {
        // Disable auditing during massive seed
        Incident::disableAuditing();

        Incident::factory()->count(550)->create();

        Incident::enableAuditing();
    }
}
