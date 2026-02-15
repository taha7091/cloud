<?php

namespace Database\Seeders;

use App\Models\InvDivision;
use App\Models\InvCategory;
use Illuminate\Database\Seeder;

class InvDivisionSeeder extends Seeder
{
    private $brandId = 1;

    /**
     * Set the brand ID for seeding
     */
    public function setBrandId($brandId)
    {
        $this->brandId = $brandId;
        return $this;
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $category = InvCategory::where('brand_id', $this->brandId)->first(); // Get first category for this brand

        if ($category) {
            InvDivision::updateOrCreate(
                [
                    'brand_id' => $this->brandId,
                    'name' => 'Main Inventory Division'
                ],
                [
                    'inv_category_id' => $category->id,
                    'name' => 'Main Inventory Division',
                    'description' => 'Primary inventory division for all items',
                    'color' => '#10b981',
                    'icon' => 'inventory',
                    'sort_order' => 1,
                    'is_active' => true,
                ]
            );
        }
    }
}
