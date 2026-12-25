<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Two accounts to try the API with. They have a public password, so they exist on your own machine only. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal()) {
            return;
        }

        foreach (['admin' => true, 'member' => false] as $name => $isAdmin) {
            User::firstOrCreate(
                ['email' => "$name@example.com"],
                ['name' => ucfirst($name), 'password' => 'password', 'is_admin' => $isAdmin],
            );
        }
    }
}
