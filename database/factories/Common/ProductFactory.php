<?php

namespace Database\Factories\Common;

use App\Enums\Accounting\AccountCategory;
use App\Enums\Accounting\AccountType;
use App\Enums\Accounting\AdjustmentType;
use App\Enums\Common\ProductType;
use App\Models\Accounting\Account;
use App\Models\Accounting\Adjustment;
use App\Models\Common\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Offering>
 */
class ProductFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = Product::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => 1,
            'name' => $this->faker->words(3, true),
            'description' => $this->faker->sentence,
            'type' => $this->faker->randomElement(ProductType::cases()),
            'price' => $this->faker->numberBetween(500, 50000), // $5.00 to $500.00
            'sellable' => false,
            'purchasable' => false,
            'income_account_id' => null,
            'expense_account_id' => null,
            'created_by' => 1,
            'updated_by' => 1,
        ];
    }

    public function withSalesAdjustments(): self
    {
        return $this->afterCreating(function (Product $product) {
            $incomeAccount = Account::query()
                ->where('company_id', $product->company_id)
                ->where('category', AccountCategory::Revenue)
                ->where('type', AccountType::OperatingRevenue)
                ->inRandomOrder()
                ->firstOrFail();

            $product->updateQuietly([
                'sellable' => true,
                'income_account_id' => $incomeAccount->id,
            ]);

            $adjustments = $product->company?->adjustments()
                ->where('type', AdjustmentType::Sales)
                ->pluck('id');

            $adjustmentsToAttach = $adjustments->isNotEmpty()
                ? $adjustments->random(min(2, $adjustments->count()))
                : Adjustment::factory()->salesTax()->count(2)->create()->pluck('id');

            $product->salesAdjustments()->attach($adjustmentsToAttach);
        });
    }

    public function withPurchaseAdjustments(): self
    {
        return $this->afterCreating(function (Product $product) {
            $expenseAccount = Account::query()
                ->where('company_id', $product->company_id)
                ->where('category', AccountCategory::Expense)
                ->where('type', AccountType::OperatingExpense)
                ->inRandomOrder()
                ->firstOrFail();

            $product->updateQuietly([
                'purchasable' => true,
                'expense_account_id' => $expenseAccount->id,
            ]);

            $adjustments = $product->company?->adjustments()
                ->where('type', AdjustmentType::Purchase)
                ->pluck('id');

            $adjustmentsToAttach = $adjustments->isNotEmpty()
                ? $adjustments->random(min(2, $adjustments->count()))
                : Adjustment::factory()->purchaseTax()->count(2)->create()->pluck('id');

            $product->purchaseAdjustments()->attach($adjustmentsToAttach);
        });
    }
}
