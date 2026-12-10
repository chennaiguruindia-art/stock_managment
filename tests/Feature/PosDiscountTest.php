<?php

namespace Tests\Feature;

use App\Models\Addproduct;
use App\Models\Brand;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosDiscountTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_applies_a_fixed_amount_discount(): void
    {
        $product = $this->createProduct();

        $this->actingAs(User::factory()->create())
            ->from('/sell-pos')
            ->post(route('pos_checkout'), $this->checkoutData($product, [
                'discount_type' => 'amount',
                'discount_amount' => 100,
                'discount_percent' => 10,
            ]))
            ->assertRedirect('/sell-pos');

        $this->assertDatabaseHas('orders', [
            'discount_percent' => 10,
            'discount_amount' => 100,
            'total' => 900,
        ]);
    }

    public function test_fixed_amount_discount_cannot_exceed_the_subtotal(): void
    {
        $product = $this->createProduct();

        $this->actingAs(User::factory()->create())
            ->from('/sell-pos')
            ->post(route('pos_checkout'), $this->checkoutData($product, [
                'discount_type' => 'amount',
                'discount_amount' => 1200,
            ]))
            ->assertRedirect('/sell-pos');

        $this->assertDatabaseHas('orders', [
            'discount_amount' => 1000,
            'total' => 0,
        ]);
    }

    public function test_checkout_still_applies_percentage_discounts(): void
    {
        $product = $this->createProduct();

        $this->actingAs(User::factory()->create())
            ->from('/sell-pos')
            ->post(route('pos_checkout'), $this->checkoutData($product, [
                'discount_type' => 'percent',
                'discount_percent' => 10,
            ]))
            ->assertRedirect('/sell-pos');

        $this->assertDatabaseHas('orders', [
            'discount_percent' => 10,
            'discount_amount' => 100,
            'total' => 900,
        ]);
    }

    public function test_editing_a_fixed_amount_discount_preserves_its_amount(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct(3000);

        $this->actingAs($user)
            ->from('/sell-pos')
            ->post(route('pos_checkout'), $this->checkoutData($product, [
                'discount_type' => 'amount',
                'discount_amount' => 10,
            ]))
            ->assertRedirect('/sell-pos');

        $order = Order::firstOrFail();

        $this->actingAs($user)
            ->from('/invoice')
            ->post(route('invoice_update_discount'), [
                'order_id' => $order->order_id,
                'discount_type' => 'amount',
                'discount_percent' => 0.33,
                'discount_amount' => 10,
            ])
            ->assertRedirect('/invoice');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'discount_amount' => 10,
            'total' => 2990,
        ]);
    }

    private function createProduct(float $price = 1000): Addproduct
    {
        $brand = Brand::create([
            'name' => 'Test Brand',
            'abbreviation' => 'TB',
        ]);

        return Addproduct::create([
            'product_id' => 'TEST-001',
            'product_name' => 'Test Product',
            'brand_id' => $brand->id,
            'brand' => $brand->name,
            'sku' => 'TEST-SKU-001',
            'barcode' => 'TEST-BARCODE-001',
            'selling_price' => $price,
            'stock' => 5,
            'has_dupatta' => false,
        ]);
    }

    private function checkoutData(Addproduct $product, array $discount): array
    {
        return array_merge([
            'customer_name' => 'Test Customer',
            'customer_mobile' => '9876543210',
            'cart' => json_encode([[
                'id' => $product->id,
                'qty' => 1,
            ]]),
        ], $discount);
    }
}
