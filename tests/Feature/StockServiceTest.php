<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    private StockService $stock;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stock = app(StockService::class);
        $this->user  = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_add_inventory_creates_product_and_purchase_record(): void
    {
        $data = [
            'name'            => 'Paracetamol 500mg',
            'qty'             => 100,
            'price_one_piece' => '2.50',
            'batch_no'        => 'BATCH-001',
        ];

        $product = $this->stock->addInventory($data);

        $this->assertDatabaseHas('products',  ['name' => 'Paracetamol 500mg', 'qty' => 100]);
        $this->assertDatabaseHas('purchases', ['name' => 'Paracetamol 500mg']);
        $this->assertEquals(100, $product->qty);
    }

    public function test_deduct_stock_decreases_product_stock(): void
    {
        $product = Product::factory()->create(['qty' => 15]);

        $this->stock->deductStock($product->id, 5);

        $this->assertEquals(10, $product->fresh()->qty);
    }

    public function test_deduct_stock_fails_when_insufficient(): void
    {
        $product = Product::factory()->create(['qty' => 3]);

        $this->expectException(\Exception::class);

        $this->stock->deductStock($product->id, 10);
    }

    public function test_restore_stock_increases_product_stock(): void
    {
        $product = Product::factory()->create(['qty' => 5]);

        $this->stock->restoreStock($product->id, 8);

        $this->assertEquals(13, $product->fresh()->qty);
    }
}
