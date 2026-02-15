<?php

namespace Database\Seeders;

use App\Models\InvGroup;
use App\Models\InvDivision;
use Illuminate\Database\Seeder;

class InvGroupSeeder extends Seeder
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
        $division = InvDivision::where('brand_id', $this->brandId)->first(); // Get first division for this brand

        if ($division) {
            InvGroup::updateOrCreate(
                [
                    'inv_division_id' => $division->id,
                    'name' => 'Main Inventory Group'
                ],
                [
                    'name' => 'Main Inventory Group',
                    'description' => 'Primary inventory group for all items',
                    'color' => '#10b981',
                    'icon' => 'group',
                    'sort_order' => 1,
                    'is_active' => true,
                ]
            );
        }
    }
}
