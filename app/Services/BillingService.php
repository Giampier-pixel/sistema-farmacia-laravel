<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\FinalBilling;
use App\Models\Member;
use App\Models\MwalletHistory;
use App\Models\Product;
use App\Models\SoldBilling;
use Illuminate\Support\Facades\DB;

class BillingService
{
    /**
     * Add a product to the current user's cart.
     * Reserves quantity from stock immediately.
     */
    public function addToCart(int $productId, int $quantity, array $extra = []): Cart
    {
        return DB::transaction(function () use ($productId, $quantity, $extra) {
            $product = Product::lockForUpdate()->findOrFail($productId);

            if ($product->qty < $quantity) {
                throw new \Exception("Stock insuficiente para: {$product->name}");
            }

            $tprice = (float) $product->price_one_piece * $quantity;
            $discount = (float) ($product->discount ?? 0);
            $tax = (float) ($product->tax ?? 0);

            // Deduct reserved stock
            $product->qty -= $quantity;
            $product->save();

            return Cart::create([
                'user_id'        => auth()->id(),
                'product_id'     => $productId,
                'medicine_tax'   => $extra['medicine_tax'] ?? null,
                'customer_id'    => $extra['customer_id'] ?? null,
                'cus_type'       => $extra['cus_type'] ?? null,
                'customer_name'  => $extra['customer_name'] ?? null,
                'customer_phone' => $extra['customer_phone'] ?? null,
                'doctor_name'    => $extra['doctor_name'] ?? null,
                'quantity'       => $quantity,
                'price1'         => $product->mrp,
                'price'          => $product->price_one_piece,
                'discount'       => $discount,
                'tax'            => $tax,
                'tprice'         => number_format($tprice, 2, '.', ''),
            ]);
        });
    }

    /**
     * Remove an item from the cart, restoring stock.
     */
    public function removeFromCart(int $cartId): void
    {
        DB::transaction(function () use ($cartId) {
            $item = Cart::where('user_id', auth()->id())->findOrFail($cartId);

            $product = Product::lockForUpdate()->findOrFail($item->product_id);
            $product->qty += $item->quantity;
            $product->save();

            $item->delete();
        });
    }

    /**
     * Clear all cart items for the current user, restoring stock.
     */
    public function clearCart(): void
    {
        DB::transaction(function () {
            $items = Cart::where('user_id', auth()->id())->get();

            foreach ($items as $item) {
                if ($item->product_id) {
                    $product = Product::lockForUpdate()->find($item->product_id);
                    if ($product) {
                        $product->qty += $item->quantity;
                        $product->save();
                    }
                }
            }

            Cart::where('user_id', auth()->id())->delete();
        });
    }

    /**
     * Complete the sale: persist to final_billings + sold_billings,
     * handle mWallet credit/debit, and clear the cart.
     *
     * @param array $paymentData {
     *   bill_num, customer_id, cus_type, customer_name, customer_phone,
     *   doctor_name, totaldiscount, totaltax, cashbackamount,
     *   use_cashback (bool), add_cashback (bool), cashback_percentage
     * }
     * @return string The bill_num used
     */
    public function processPayment(array $paymentData): string
    {
        return DB::transaction(function () use ($paymentData) {
            $userId    = auth()->id();
            $billNum   = $paymentData['bill_num'] ?? (string) rand(1000000, 9999999);
            $items     = Cart::where('user_id', $userId)->with('product')->get();

            if ($items->isEmpty()) {
                throw new \Exception('El carrito está vacío.');
            }

            // Resolve member
            $memberId = null;
            if (($paymentData['cus_type'] ?? '') === 'New') {
                $member   = Member::create([
                    'status'    => 'Active',
                    'member_id' => $paymentData['customer_id'] ?? null,
                    'name'      => $paymentData['customer_name'] ?? null,
                    'mobile'    => $paymentData['customer_phone'] ?? null,
                ]);
                $memberId = $member->id;
            } elseif (!empty($paymentData['customer_id'])) {
                $member   = Member::where('member_id', trim($paymentData['customer_id']))->first();
                $memberId = $member?->id;
            }

            $finaldiscount      = (float) ($paymentData['totaldiscount'] ?? 0);
            $finaltax           = (float) ($paymentData['totaltax'] ?? 0);
            $cashbackAmount     = (float) ($paymentData['cashbackamount'] ?? 0);
            $cashbackPct        = (float) ($paymentData['cashback_percentage'] ?? 0);
            $sumQuantity        = $items->sum('quantity');
            $finaltotal         = (float) ($paymentData['paidamount'] ?? 0);

            $records = [];
            $isFirst = true;

            foreach ($items as $item) {
                $actualtprice = (float) $item->tprice;

                if ($finaldiscount > 0 || $finaltax > 0 || $cashbackAmount > 0) {
                    $calCashback = $sumQuantity > 0
                        ? ($cashbackAmount / $sumQuantity) * $item->quantity
                        : 0;
                    $tprice   = $actualtprice - $calCashback;
                    $calcD1   = $tprice - ($tprice * $finaldiscount / 100);
                    $calcD2   = $calcD1 * $finaltax / 100;
                    $calcD    = $calcD1 + $calcD2;
                    $unitPrice = $item->quantity > 0 ? $calcD / $item->quantity : 0;
                } else {
                    $tprice    = $actualtprice;
                    $calcD     = $tprice;
                    $unitPrice = $item->quantity > 0 ? $tprice / $item->quantity : 0;
                }

                $billTax   = $isFirst ? ($paymentData['bill_tax'] ?? null) : null;
                $rowTotal  = $isFirst ? $finaltotal : null;

                $records[] = [
                    'bill_num'            => $billNum,
                    'bill_tax'            => $billTax,
                    'medicine_tax'        => $item->medicine_tax,
                    'actualprice'         => number_format($actualtprice, 2, '.', ''),
                    'member_id'           => $memberId,
                    'cashback_percentage' => $cashbackPct,
                    'cashback'            => $cashbackAmount > 0 ? $cashbackAmount : null,
                    'product_id'          => $item->product_id,
                    'user_id'             => $userId,
                    'finaldiscount'       => $finaldiscount > 0 ? $finaldiscount : null,
                    'finaltax'            => $finaltax > 0 ? $finaltax : null,
                    'finaltotal'          => $rowTotal ? number_format($rowTotal, 2, '.', '') : null,
                    'calcD'               => number_format($calcD, 2, '.', ''),
                    'unitprice'           => number_format($unitPrice, 2, '.', ''),
                    'price'               => $item->price,
                    'discount'            => $item->discount,
                    'tax'                 => $item->tax,
                    'quantity'            => $item->quantity,
                    'medicine_name'       => $item->product?->name,
                    'doctor_name'         => $paymentData['doctor_name'] ?? null,
                    'customer_id'         => $paymentData['customer_id'] ?? null,
                    'customer_name'       => $paymentData['customer_name'] ?? null,
                    'customer_phone'      => $paymentData['customer_phone'] ?? null,
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ];

                $isFirst = false;
            }

            FinalBilling::insert($records);
            SoldBilling::insert($records);

            // Get the last inserted sold billing for mwallet reference
            $lastSold = SoldBilling::where('bill_num', $billNum)->latest()->first();

            // Credit cashback to mWallet
            if (!empty($paymentData['add_cashback']) && $memberId && $finaltotal > 0) {
                $earnedAmount = round(($finaltotal * $cashbackPct) / 100, 2);
                if ($earnedAmount > 0) {
                    MwalletHistory::create([
                        'member_id'       => $memberId,
                        'sold_billing_id' => $lastSold?->id,
                        'amount'          => $earnedAmount,
                        'type'            => 'CR',
                        'date'            => now(),
                        'remarks'         => "Cashback S/.{$earnedAmount} por factura #{$billNum}",
                    ]);
                }
            }

            // Debit cashback from mWallet
            if ($cashbackAmount > 0 && $memberId) {
                MwalletHistory::create([
                    'member_id'       => $memberId,
                    'sold_billing_id' => $lastSold?->id,
                    'amount'          => $cashbackAmount,
                    'type'            => 'DR',
                    'date'            => now(),
                    'remarks'         => "Deducción S/.{$cashbackAmount} de monedero por factura #{$billNum}",
                ]);
            }

            // Clear cart (stock was already deducted on addToCart)
            Cart::where('user_id', $userId)->delete();

            return $billNum;
        });
    }

    /**
     * Calculate current cart totals for the authenticated user.
     */
    public function getCartTotals(float $discount = 0, float $tax = 0, float $cashback = 0): array
    {
        $items       = Cart::where('user_id', auth()->id())->get();
        $subtotal    = $items->sum(function ($i) { return (float) $i->tprice; });
        $sumQuantity = $items->sum('quantity');

        $afterCashback  = $subtotal - $cashback;
        $afterDiscount  = $afterCashback - ($afterCashback * $discount / 100);
        $taxAmount      = $afterDiscount * $tax / 100;
        $total          = $afterDiscount + $taxAmount;

        return [
            'subtotal'     => round($subtotal, 2),
            'sum_quantity' => $sumQuantity,
            'after_cashback' => round($afterCashback, 2),
            'after_discount' => round($afterDiscount, 2),
            'tax_amount'   => round($taxAmount, 2),
            'total'        => round($total, 2),
        ];
    }
}
