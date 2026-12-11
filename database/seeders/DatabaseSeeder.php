<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class DatabaseSeeder extends Seeder
{
    /**
     * Carga los integrantes iniciales.
     *
     * Es idempotente: si ya existen usuarios, no hace nada. Así, al reiniciar
     * los contenedores Docker (que ejecutan el seeder en cada arranque) no se
     * pierde ni se duplica la información editada por los integrantes.
     */
    public function run(): void
    {
        if (User::exists()) {
            $this->command?->info('La base de datos ya tiene usuarios: se omite el seeder.');

            return;
        }

        $this->call(IntegrantesSeeder::class);
    }
}
