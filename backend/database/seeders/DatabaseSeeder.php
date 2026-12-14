<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CatalogoSeeder::class,
            AdminSeeder::class,
            ColaboradorSeeder::class,
            CapacitacionSeeder::class,
            InscripcionSeeder::class,
        ]);
    }
}
