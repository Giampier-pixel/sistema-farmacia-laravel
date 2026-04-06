<?php

namespace App\Services;

use App\Models\FinalBilling;
use App\Models\MwalletHistory;
use App\Models\Product;
use App\Models\ReturnMedicine;
use App\Models\ReturnProduct;
use Illuminate\Support\Facades\DB;

class ReturnService
{
    /**
     * Process a customer medicine return.
     *
     * Decrements quantity in final_billings, restores stock in products,
     * debits earned cashback from mWallet, and logs to return_medicines.
     *
     * @param int   $finalBillingId  The FinalBilling row being returned
     * @param int   $quantity        Units to return
     * @throws \Exception
     */
    public function returnFromCustomer(int $finalBillingId, int $quantity): ReturnMedicine
    {
        return DB::transaction(function () use ($finalBillingId, $quantity) {
            $billing = FinalBilling::lockForUpdate()->findOrFail($finalBillingId);

            if ($quantity <= 0 || $quantity > $billing->quantity) {
                throw new \Exception("Cantidad de devolución inválida. Máximo: {$billing->quantity}");
            }

            // Unit price from the original billing record
            $unitPrice = (float) ($billing->unitprice ?? $billing->price ?? 0);
            $total     = $unitPrice * $quantity;

            // Restore stock
            if ($billing->product_id) {
                $product = Product::lockForUpdate()->find($billing->product_id);
                if ($product) {
                    $product->qty += $quantity;
                    $product->save();
                }
            }

            // Decrement quantity on the billing record
            $billing->quantity -= $quantity;
            $billing->save();

            // Log the return
            $returnRecord = ReturnMedicine::create([
                'product_id'     => $billing->product_id,
                'user_id'        => auth()->id(),
                'bill_num'       => $billing->bill_num,
                'medicine_name'  => $billing->medicine_name,
                'doctor_name'    => $billing->doctor_name,
                'customer_name'  => $billing->customer_name,
                'customer_phone' => $billing->customer_phone,
                'quantity'       => $quantity,
                'price'          => number_format($unitPrice, 2, '.', ''),
                'total'          => number_format($total, 2, '.', ''),
            ]);

            // Debit cashback from mWallet if the original sale had cashback
            if ($billing->member_id && $billing->cashback_percentage) {
                $cashbackPct    = (float) $billing->cashback_percentage;
                $cashbackAmount = round(($total * $cashbackPct) / 100, 2);

                if ($cashbackAmount > 0) {
                    MwalletHistory::create([
                        'member_id'       => $billing->member_id,
                        'sold_billing_id' => null,
                        'amount'          => $cashbackAmount,
                        'type'            => 'DR',
                        'date'            => now(),
                        'remarks'         => "Deducción S/.{$cashbackAmount} por devolución de medicamento - Factura #{$billing->bill_num}",
                    ]);
                }
            }

            return $returnRecord;
        });
    }

    /**
     * Process a return to supplier (reduce inventory, log return_products).
     *
     * @param int $productId   Product being returned to supplier
     * @param int $quantity    Units to return
     * @throws \Exception
     */
    public function returnToSupplier(int $productId, int $quantity): ReturnProduct
    {
        return DB::transaction(function () use ($productId, $quantity) {
            $product = Product::lockForUpdate()->findOrFail($productId);

            if ($quantity <= 0 || $quantity > $product->qty) {
                throw new \Exception("Cantidad de devolución inválida. Stock disponible: {$product->qty}");
            }

            $price = (float) ($product->price_one_piece ?? 0) * $quantity;

            // Deduct from inventory
            $product->qty -= $quantity;
            $product->save();

            // Log the return to supplier
            return ReturnProduct::create([
                'supplier_id'    => $product->supplier_id,
                'user_id'        => auth()->id(),
                'invoice_no'     => $product->invoice_no,
                'medicine_name'  => $product->name,
                'qty'            => $quantity,
                'price_one_piece'=> $product->price_one_piece,
                'price'          => number_format($price, 2, '.', ''),
                'expiry'         => null,
            ]);
        });
    }
}
