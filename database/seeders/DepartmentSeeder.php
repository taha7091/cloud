<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first company or create one if none exists
        $company = Company::first();
        if (!$company) {
            $company = Company::create([
                'name' => 'Default Company',
                'license_key' => 'DEFAULT-LICENSE',
                'is_active' => true,
                'device_limit' => 10,
                'transaction_limit' => 1000,
            ]);
        }

        // Update existing departments to have proper order_type_slug values
        // This will help existing departments work with the new department selection logic
        $existingDepartments = Department::where('company_id', $company->id)->get();

        foreach ($existingDepartments as $department) {
            // If department doesn't have order_type_slug, set a default based on name
            if (empty($department->order_type_slug)) {
                $name = strtolower($department->name);

                if (str_contains($name, 'table') && !str_contains($name, 'take') && !str_contains($name, 'away')) {
                    $department->update(['order_type_slug' => 'table-management']);
                } elseif (str_contains($name, 'delivery') || str_contains($name, 'home')) {
                    $department->update(['order_type_slug' => 'delivery']);
                } elseif (str_contains($name, 'take') || str_contains($name, 'away') || str_contains($name, 'quick')) {
                    $department->update(['order_type_slug' => 'quick-service']);
                } else {
                    $department->update(['order_type_slug' => 'table-management']); // Default to table management
                }
            }
        }

        // Create default departments
        $departments = [
            [
                'company_id' => $company->id,
                'name' => 'Table Management',
                'description' => 'Restaurant table management for dine-in orders',
                'price_mode' => 1,
                'pos_order_type_enabled' => true,
                'is_active' => true,
                'icon' => 'table',
                'color' => '#10b981',
                'sort_order' => 1,
                'order_type_slug' => 'table-management',
            ],
            [
                'company_id' => $company->id,
                'name' => 'Quick Service',
                'description' => 'Quick service for takeaway orders',
                'price_mode' => 1,
                'pos_order_type_enabled' => true,
                'is_active' => true,
                'icon' => 'fast-food',
                'color' => '#f59e0b',
                'sort_order' => 2,
                'order_type_slug' => 'quick-service',
            ],
            [
                'company_id' => $company->id,
                'name' => 'Delivery',
                'description' => 'Delivery service for home delivery orders',
                'price_mode' => 1,
                'pos_order_type_enabled' => true,
                'is_active' => true,
                'icon' => 'delivery',
                'color' => '#ef4444',
                'sort_order' => 3,
                'order_type_slug' => 'delivery',
            ],
        ];

        foreach ($departments as $departmentData) {
            Department::updateOrCreate(
                [
                    'company_id' => $company->id,
                    'order_type_slug' => $departmentData['order_type_slug']
                ],
                $departmentData
            );
        }
    }
}
