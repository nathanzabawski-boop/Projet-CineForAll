<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class CinemaCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DonneSeeder::class,
        ]);
    }
}
