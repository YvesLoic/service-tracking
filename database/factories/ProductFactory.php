<?php

namespace Database\Factories;

use App\Enums\ProductCategory;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $category = fake()->randomElement(ProductCategory::cases());
        $purchasePrice = fake()->randomFloat(2, 5000, 500000);
        $margin = fake()->randomFloat(2, 1.15, 1.60);

        return [
            'name' => fake()->words(3, true),
            'reference' => strtoupper(fake()->unique()->bothify('REF-####-??')),
            'description' => fake()->sentence(),
            'category' => $category,
            'purchase_price' => $purchasePrice,
            'selling_price' => round($purchasePrice * $margin, 2),
            'warranty_duration_months' => $category === ProductCategory::Materiel ? 6 : 0,
            'stock_quantity' => $category === ProductCategory::Materiel ? fake()->numberBetween(0, 100) : null,
            'stock_alert_threshold' => $category === ProductCategory::Materiel ? 5 : null,
            'is_active' => true,
        ];
    }
}
