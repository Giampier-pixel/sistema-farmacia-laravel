<?php

use App\Models\Configuration;
use App\Models\SoldBilling;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

Route::middleware('auth')->get('/billing/print/{billNum}', function (string $billNum) {
    $items = SoldBilling::where('bill_num', $billNum)->get();

    if ($items->isEmpty()) {
        abort(404);
    }

    $first     = $items->first();
    $config    = Configuration::first();

    return view('billing.print-bill', [
        'billNum'    => $billNum,
        'items'      => $items,
        'date'       => $first->created_at?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i'),
        'docName'    => $first->doctor_name,
        'cusId'      => $first->customer_id,
        'cusName'    => $first->customer_name,
        'cusPhone'   => $first->customer_phone,
        'cashback'   => $first->cashback,
        'finaldiscount' => $first->finaldiscount,
        'finaltax'   => $first->finaltax,
        'finalTotal' => $first->finaltotal,
        'config'     => $config,
    ]);
})->name('billing.print');
