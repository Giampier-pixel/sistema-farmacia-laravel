<?php

namespace Tests\Feature;

use App\Models\FinalBilling;
use App\Models\Member;
use App\Models\MwalletHistory;
use App\Models\Product;
use App\Models\User;
use App\Services\ReturnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturnServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReturnService $returns;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->returns = app(ReturnService::class);
        $this->user    = User::factory()->create();
        $this->actingAs($this->user);
    }

    // ── returnFromCustomer ────────────────────────────────────────────────────

    public function test_return_from_customer_restores_product_stock(): void
    {
        $product = Product::factory()->create(['qty' => 10]);

        $billing = FinalBilling::factory()->create([
            'product_id' => $product->id,
            'quantity'   => 5,
            'unitprice'  => 10.00,
        ]);

        $this->returns->returnFromCustomer($billing->id, 2);

        $this->assertEquals(12, $product->fresh()->qty);

        $this->assertDatabaseHas('return_medicines', [
            'product_id' => $product->id,
            'quantity'   => 2,
        ]);
    }

    public function test_return_from_customer_reduces_billing_quantity(): void
    {
        $product = Product::factory()->create(['qty' => 10]);

        $billing = FinalBilling::factory()->create([
            'product_id' => $product->id,
            'quantity'   => 5,
        ]);

        $this->returns->returnFromCustomer($billing->id, 3);

        $this->assertEquals(2, $billing->fresh()->quantity);
    }

    public function test_return_from_customer_fails_when_quantity_exceeds_billed(): void
    {
        $product = Product::factory()->create(['qty' => 10]);

        $billing = FinalBilling::factory()->create([
            'product_id' => $product->id,
            'quantity'   => 3,
        ]);

        $this->expectException(\Exception::class);

        $this->returns->returnFromCustomer($billing->id, 5);
    }

    public function test_return_from_customer_debits_mwallet_when_cashback_set(): void
    {
        $member  = Member::factory()->create();
        $product = Product::factory()->create(['qty' => 10]);

        $billing = FinalBilling::factory()->create([
            'product_id'          => $product->id,
            'quantity'            => 4,
            'unitprice'           => 20.00,
            'member_id'           => $member->id,
            'cashback_percentage' => 5,
        ]);

        // Pre-load mwallet so balance is available
        MwalletHistory::create([
            'member_id' => $member->id,
            'amount'    => 50.00,
            'type'      => 'CR',
            'date'      => now(),
            'remarks'   => 'test credit',
        ]);

        $this->returns->returnFromCustomer($billing->id, 2);

        // Should debit: 2 × 20.00 × 5% = 2.00
        $this->assertDatabaseHas('mwallet_histories', [
            'member_id' => $member->id,
            'type'      => 'DR',
        ]);
    }

    // ── returnToSupplier ──────────────────────────────────────────────────────

    public function test_return_to_supplier_deducts_stock(): void
    {
        $product = Product::factory()->create(['qty' => 20]);

        $this->returns->returnToSupplier($product->id, 5);

        $this->assertEquals(15, $product->fresh()->qty);

        $this->assertDatabaseHas('return_products', [
            'medicine_name' => $product->name,
            'qty'           => 5,
        ]);
    }

    public function test_return_to_supplier_fails_when_quantity_exceeds_stock(): void
    {
        $product = Product::factory()->create(['qty' => 3]);

        $this->expectException(\Exception::class);

        $this->returns->returnToSupplier($product->id, 10);
    }
}
