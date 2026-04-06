<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\FinalBilling;
use App\Models\Member;
use App\Models\MwalletHistory;
use App\Models\Product;
use App\Models\SoldBilling;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingServiceTest extends TestCase
{
    use RefreshDatabase;

    private BillingService $billing;
    private User $user;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->billing = app(BillingService::class);

        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        $this->product = Product::factory()->create([
            'qty'             => 50,
            'price_one_piece' => 10.00,
            'mrp'             => 12.00,
            'discount'        => 0,
            'tax'             => 0,
        ]);
    }

    // ── addToCart ──────────────────────────────────────────────────────────────

    public function test_add_to_cart_reserves_stock(): void
    {
        $this->billing->addToCart($this->product->id, 3);

        $this->assertDatabaseHas('carts', [
            'user_id'    => $this->user->id,
            'product_id' => $this->product->id,
            'quantity'   => 3,
        ]);

        $this->assertEquals(47, $this->product->fresh()->qty);
    }

    public function test_add_to_cart_fails_when_insufficient_stock(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessageMatches('/Stock insuficiente/');

        $this->billing->addToCart($this->product->id, 100);
    }

    // ── removeFromCart ────────────────────────────────────────────────────────

    public function test_remove_from_cart_restores_stock(): void
    {
        $cart = $this->billing->addToCart($this->product->id, 5);

        $this->billing->removeFromCart($cart->id);

        $this->assertDatabaseMissing('carts', ['id' => $cart->id]);
        $this->assertEquals(50, $this->product->fresh()->qty);
    }

    // ── clearCart ─────────────────────────────────────────────────────────────

    public function test_clear_cart_restores_all_stock(): void
    {
        $product2 = Product::factory()->create(['qty' => 20, 'price_one_piece' => 5.00, 'mrp' => 6.00]);

        $this->billing->addToCart($this->product->id, 4);
        $this->billing->addToCart($product2->id, 2);

        $this->billing->clearCart();

        $this->assertDatabaseCount('carts', 0);
        $this->assertEquals(50, $this->product->fresh()->qty);
        $this->assertEquals(20, $product2->fresh()->qty);
    }

    // ── processPayment ────────────────────────────────────────────────────────

    public function test_process_payment_creates_billing_records(): void
    {
        $this->billing->addToCart($this->product->id, 2);

        $billNum = $this->billing->processPayment([
            'bill_num'      => 'TEST-001',
            'customer_id'   => '',
            'cus_type'      => 'Walk-in',
            'customer_name' => 'Juan Perez',
            'paidamount'    => 20.00,
            'bill_tax'      => 0,
            'totaldiscount' => 0,
            'totaltax'      => 0,
            'cashbackamount' => 0,
        ]);

        $this->assertEquals('TEST-001', $billNum);

        $this->assertDatabaseHas('final_billings', ['bill_num' => 'TEST-001']);
        $this->assertDatabaseHas('sold_billings',  ['bill_num' => 'TEST-001']);
        $this->assertDatabaseCount('carts', 0);
    }

    public function test_process_payment_fails_with_empty_cart(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessageMatches('/carrito está vacío/');

        $this->billing->processPayment([
            'bill_num'   => 'TEST-002',
            'paidamount' => 0,
        ]);
    }

    public function test_process_payment_creates_new_member_when_cus_type_is_new(): void
    {
        $this->billing->addToCart($this->product->id, 1);

        $this->billing->processPayment([
            'bill_num'       => 'TEST-003',
            'cus_type'       => 'New',
            'customer_id'    => 'CLI-999',
            'customer_name'  => 'Maria Garcia',
            'customer_phone' => '999888777',
            'paidamount'     => 10.00,
            'bill_tax'       => 0,
            'totaldiscount'  => 0,
            'totaltax'       => 0,
            'cashbackamount' => 0,
        ]);

        $this->assertDatabaseHas('members', ['member_id' => 'CLI-999', 'name' => 'Maria Garcia']);
    }

    public function test_process_payment_credits_cashback_to_mwallet(): void
    {
        $member = Member::factory()->create(['member_id' => 'CLI-500']);

        $this->billing->addToCart($this->product->id, 1);

        $this->billing->processPayment([
            'bill_num'           => 'TEST-004',
            'cus_type'           => 'Old',
            'customer_id'        => 'CLI-500',
            'customer_name'      => $member->name,
            'paidamount'         => 10.00,
            'bill_tax'           => 0,
            'totaldiscount'      => 0,
            'totaltax'           => 0,
            'cashbackamount'     => 0,
            'add_cashback'       => true,
            'cashback_percentage' => 5,
        ]);

        // Should have credited 5% of 10.00 = 0.50 to mwallet
        $this->assertDatabaseHas('mwallet_histories', [
            'member_id' => $member->id,
            'type'      => 'CR',
            'amount'    => 0.50,
        ]);
    }

    // ── getCartTotals ─────────────────────────────────────────────────────────

    public function test_get_cart_totals_calculates_correctly(): void
    {
        $this->billing->addToCart($this->product->id, 3); // 3 × 10 = 30

        $totals = $this->billing->getCartTotals(discount: 10, tax: 5, cashback: 0);

        $this->assertEquals(30.00, $totals['subtotal']);
        // after 10% discount: 27.00
        $this->assertEquals(27.00, $totals['after_discount']);
        // 5% tax on 27.00 = 1.35
        $this->assertEquals(1.35, $totals['tax_amount']);
        $this->assertEquals(28.35, $totals['total']);
    }
}
