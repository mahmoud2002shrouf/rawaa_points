<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Demo credentials and demo data for a developer machine only; never seeded elsewhere.
        if (! app()->isLocal()) {
            return;
        }

        if (User::query()->doesntExist()) {
            User::factory()->admin()->create([
                'name' => 'Local Admin',
                'email' => 'admin@rawaa.test',
                'password' => 'password',
            ]);
        }

        $this->call(DemoDataSeeder::class);
    }
}
