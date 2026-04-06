<?php

namespace App\Filament\Pages;

use App\Models\Cart;
use App\Models\Member;
use App\Models\MwalletHistory;
use App\Models\Product;
use App\Services\BillingService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class PointOfSale extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';
    protected static ?string $navigationLabel = 'Punto de Venta';
    protected static ?string $title = 'Punto de Venta (POS)';
    protected static ?int $navigationSort = 1;
    protected static string $view = 'filament.pages.point-of-sale';

    // Product search
    public string $productSearch = '';
    public array $productResults = [];

    // Customer
    public string $cusType = 'Walk-in';
    public string $memberId = '';
    public string $customerName = '';
    public string $customerPhone = '';
    public string $doctorName = '';
    public float $walletBalance = 0;
    public bool $memberFound = false;
    public ?int $resolvedMemberId = null;

    // Payment
    public float $totalDiscount = 0;
    public float $totalTax = 0;
    public float $cashbackAmount = 0;
    public bool $addCashback = false;
    public float $cashbackPercentage = 0;

    // Computed totals (refreshed on render)
    public float $subtotal = 0;
    public float $taxAmount = 0;
    public float $paidAmount = 0;

    public function mount(): void
    {
        $this->refreshTotals();
    }

    // ── Product Search ──────────────────────────────────────────────────────

    public function updatedProductSearch(): void
    {
        if (strlen($this->productSearch) < 2) {
            $this->productResults = [];
            return;
        }

        $this->productResults = Product::where('name', 'like', $this->productSearch . '%')
            ->where('qty', '>', 0)
            ->select('id', 'name', 'batch_no', 'price_one_piece', 'qty', 'discount', 'tax', 'mrp')
            ->limit(10)
            ->get()
            ->toArray();
    }

    public function selectProduct(int $productId): void
    {
        try {
            /** @var BillingService $service */
            $service = app(BillingService::class);
            $service->addToCart($productId, 1, [
                'customer_id'    => $this->memberId,
                'cus_type'       => $this->cusType,
                'customer_name'  => $this->customerName,
                'customer_phone' => $this->customerPhone,
                'doctor_name'    => $this->doctorName,
            ]);

            $this->productSearch   = '';
            $this->productResults  = [];
            $this->refreshTotals();

            Notification::make()->title('Producto agregado')->success()->send();
        } catch (\Exception $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    // ── Cart Management ─────────────────────────────────────────────────────

    public function removeItem(int $cartId): void
    {
        try {
            app(BillingService::class)->removeFromCart($cartId);
            $this->refreshTotals();
        } catch (\Exception $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function clearCart(): void
    {
        try {
            app(BillingService::class)->clearCart();
            $this->refreshTotals();
        } catch (\Exception $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    // ── Member Lookup ────────────────────────────────────────────────────────

    public function updatedMemberId(): void
    {
        if (strlen($this->memberId) === 0) {
            $this->resetMember();
            return;
        }

        $member = Member::where('member_id', trim($this->memberId))->first();

        if ($member) {
            $this->customerName      = $member->name ?? '';
            $this->customerPhone     = $member->mobile ?? '';
            $this->walletBalance     = MwalletHistory::balanceFor($member->id);
            $this->resolvedMemberId  = $member->id;
            $this->memberFound       = true;
            $this->cusType           = 'Old';
        } else {
            $this->resetMember();
        }
    }

    private function resetMember(): void
    {
        $this->customerName     = '';
        $this->customerPhone    = '';
        $this->walletBalance    = 0;
        $this->resolvedMemberId = null;
        $this->memberFound      = false;
        $this->cashbackAmount   = 0;
        $this->refreshTotals();
    }

    // ── Totals ────────────────────────────────────────────────────────────────

    public function updatedTotalDiscount(): void  { $this->refreshTotals(); }
    public function updatedTotalTax(): void        { $this->refreshTotals(); }
    public function updatedCashbackAmount(): void
    {
        $this->cashbackAmount = min($this->cashbackAmount, $this->walletBalance);
        $this->refreshTotals();
    }

    private function refreshTotals(): void
    {
        $totals = app(BillingService::class)->getCartTotals(
            $this->totalDiscount,
            $this->totalTax,
            $this->cashbackAmount,
        );

        $this->subtotal   = $totals['subtotal'];
        $this->taxAmount  = $totals['tax_amount'];
        $this->paidAmount = $totals['total'];
    }

    // ── Getters ───────────────────────────────────────────────────────────────

    public function getCartItems(): Collection
    {
        return Cart::where('user_id', auth()->id())
            ->with('product')
            ->get();
    }

    // ── Payment ───────────────────────────────────────────────────────────────

    public function processPayment(): void
    {
        $items = Cart::where('user_id', auth()->id())->count();

        if ($items === 0) {
            Notification::make()->title('El carrito está vacío')->warning()->send();
            return;
        }

        if ($this->cashbackAmount > $this->walletBalance) {
            Notification::make()->title('Saldo de monedero insuficiente')->danger()->send();
            return;
        }

        try {
            $billNum = app(BillingService::class)->processPayment([
                'bill_num'          => (string) rand(1000000, 9999999),
                'customer_id'       => $this->memberId,
                'cus_type'          => $this->cusType,
                'customer_name'     => $this->customerName,
                'customer_phone'    => $this->customerPhone,
                'doctor_name'       => $this->doctorName,
                'totaldiscount'     => $this->totalDiscount,
                'totaltax'          => $this->totalTax,
                'cashbackamount'    => $this->cashbackAmount,
                'add_cashback'      => $this->addCashback,
                'cashback_percentage' => $this->cashbackPercentage,
                'paidamount'        => $this->paidAmount,
                'bill_tax'          => $this->taxAmount,
            ]);

            Notification::make()
                ->title("Venta completada - Factura #{$billNum}")
                ->success()
                ->send();

            // Open print window
            $this->dispatch('open-print-bill', billNum: $billNum);

            // Reset POS
            $this->reset([
                'memberId', 'customerName', 'customerPhone', 'doctorName',
                'totalDiscount', 'totalTax', 'cashbackAmount', 'addCashback',
                'walletBalance', 'memberFound', 'resolvedMemberId', 'cusType',
            ]);
            $this->cusType = 'Walk-in';
            $this->refreshTotals();
        } catch (\Exception $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }
}
