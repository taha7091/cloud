<?php

namespace Database\Seeders;

use App\Models\InvCategory;
use Illuminate\Database\Seeder;

class InvCategorySeeder extends Seeder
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
        $categories = [
            [
                'brand_id' => $this->brandId,
                'name' => 'Food Ingredients',
                'description' => 'Raw food ingredients and supplies',
                'color' => '#10b981',
                'icon' => 'food',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'brand_id' => $this->brandId,
                'name' => 'Beverage Supplies',
                'description' => 'Beverage ingredients and supplies',
                'color' => '#3b82f6',
                'icon' => 'drink',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'brand_id' => $this->brandId,
                'name' => 'Packaging Materials',
                'description' => 'Packaging and disposable items',
                'color' => '#f59e0b',
                'icon' => 'package',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'brand_id' => $this->brandId,
                'name' => 'Cleaning Supplies',
                'description' => 'Cleaning and maintenance supplies',
                'color' => '#ef4444',
                'icon' => 'clean',
                'sort_order' => 4,
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            InvCategory::updateOrCreate(
                [
                    'brand_id' => $category['brand_id'],
                    'name' => $category['name']
                ],
                $category
            );
        }
    }
}
