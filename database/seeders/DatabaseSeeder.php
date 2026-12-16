<?php

namespace Database\Seeders;

use App\Support\DemoModules;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (DemoModules::enabled() && class_exists(DemoModulesSeeder::class)) {
            $this->call(DemoModulesSeeder::class);
        }
    }
}
