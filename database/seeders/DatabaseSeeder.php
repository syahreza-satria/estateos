<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        // Data contoh hanya untuk lingkungan non-produksi.
        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
