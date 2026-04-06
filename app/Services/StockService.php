<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Purchase;
use Illuminate\Support\Facades\DB;

class StockService
{
    /**
     * Add new inventory and log purchase.
     *
     * @param array $data The data for the product and purchase
     * @return Product
     * @throws \Exception
     */
    public function addInventory(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            $product = Product::create($data);

            // Log to purchases table as historical record
            Purchase::create(array_merge($data, [
                'user_id' => auth()->id() ?? $data['user_id'] ?? null,
            ]));

            return $product;
        });
    }

    /**
     * Decrease inventory after a sale.
     *
     * @param int $productId
     * @param int $quantity
     * @return void
     * @throws \Exception
     */
    public function deductStock(int $productId, int $quantity): void
    {
        DB::transaction(function () use ($productId, $quantity) {
            $product = Product::lockForUpdate()->findOrFail($productId);
            
            if ($product->qty < $quantity) {
                throw new \Exception("Insufficient stock for product: {$product->name}");
            }
            
            $product->qty -= $quantity;
            $product->save();
        });
    }

    /**
     * Restore inventory after a return.
     *
     * @param int $productId
     * @param int $quantity
     * @return void
     */
    public function restoreStock(int $productId, int $quantity): void
    {
        DB::transaction(function () use ($productId, $quantity) {
            $product = Product::lockForUpdate()->findOrFail($productId);
            $product->qty += $quantity;
            $product->save();
        });
    }
}
