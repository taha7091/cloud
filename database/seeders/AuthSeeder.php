<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Company;
use App\Models\Brand;
use App\Models\Branch;
use App\Models\User;

class AuthSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Master Admin User (Force ID to be 1) - No company association
        $masterAdmin = new User([
            'company_id' => null, // Master admin is not tied to any company
            'branch_id' => null,
            'role' => 'master_admin',
            'name' => 'Master Administrator',
            'email' => 'admin@erp-system.com',
            'password' => Hash::make('master123')
        ]);
        $masterAdmin->id = 50; // Force ID to 1 for master admin
        $masterAdmin->save();

        // Create Additional Master Admin with password 123123
        User::create([
            'company_id' => null,
            'branch_id' => null,
            'role' => 'master_admin',
            'name' => 'Master taha ',
            'email' => 'mastertaha@example.com',
            'password' => Hash::make('123123')
        ]);

       
        $this->command->info('Authentication seeder completed successfully!');
        $this->command->info('=== MASTER ADMINS ===');
        $this->command->info('Master Admin: admin@erp-system.com / master123 (No Company ID needed)');
        $this->command->info('Master Admin 123: masteradmin@example.com / 123123 (No Company ID needed)');
       
    }
}
