<?php

namespace Database\Seeders;

use App\Models\Discount;
use Illuminate\Database\Seeder;

class DiscountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $discounts = [
            [
                'name' => 'Amount Discount',
                'discount_type' => 'amount',
                'is_fixed' => true,
                'value' => 5.00, // $5 off
            ],
            [
                'name' => 'Percentage Discount',
                'discount_type' => 'percentage',
                'is_fixed' => false,
                'value' => 10.00, // 10% off
            ],
            [
                'name' => 'By Item Discount',
                'discount_type' => 'item',
                'is_fixed' => true,
                'value' => 2.00, // $2 off per item
            ],
        ];

        foreach ($discounts as $discount) {
            Discount::updateOrCreate(
                [
                    'name' => $discount['name'],
                    'discount_type' => $discount['discount_type']
                ],
                $discount
            );
        }
    }
}
