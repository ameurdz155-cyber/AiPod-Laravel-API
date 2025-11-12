<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class UpdateAdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Update existing admin user
        User::where('email', 'admin@aipod.art')->update([
            'role' => 'admin',
            'credit_points' => 1000.00
        ]);

        $this->command->info('Admin user updated successfully!');
    }
}
