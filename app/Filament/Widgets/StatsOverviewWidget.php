<?php

namespace App\Filament\Widgets;

use App\Models\Member;
use App\Models\Product;
use App\Models\ReturnMedicine;
use App\Models\SoldBilling;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $today      = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();

        // Today's sales total (from sold_billings, only rows with finaltotal set)
        $salesToday = SoldBilling::whereDate('created_at', $today)
            ->whereNotNull('finaltotal')
            ->whereRaw("finaltotal != ''")
            ->select(
                DB::raw('COUNT(DISTINCT bill_num) as bills'),
                DB::raw("SUM(COALESCE(NULLIF(finaltotal, '')::numeric, 0)) as total")
            )
            ->first();

        // This month's sales
        $salesMonth = SoldBilling::whereBetween('created_at', [$monthStart, now()])
            ->whereNotNull('finaltotal')
            ->whereRaw("finaltotal != ''")
            ->select(
                DB::raw('COUNT(DISTINCT bill_num) as bills'),
                DB::raw("SUM(COALESCE(NULLIF(finaltotal, '')::numeric, 0)) as total")
            )
            ->first();

        // Total products in stock
        $totalStock = Product::sum('qty');
        $lowStock   = Product::where('qty', '<=', 10)->where('qty', '>', 0)->count();

        // Total active members/clients
        $totalClients = Member::where('status', 'Active')->count();

        // Returns this month
        $returnsMonth = ReturnMedicine::whereBetween('created_at', [$monthStart, now()])->count();

        return [
            Stat::make('Ventas Hoy', 'S/. ' . number_format((float) ($salesToday->total ?? 0), 2))
                ->description($salesToday->bills . ' facturas emitidas hoy')
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('success'),

            Stat::make('Ventas del Mes', 'S/. ' . number_format((float) ($salesMonth->total ?? 0), 2))
                ->description($salesMonth->bills . ' facturas este mes')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('primary'),

            Stat::make('Productos en Stock', number_format($totalStock))
                ->description($lowStock > 0 ? "{$lowStock} productos con stock bajo (≤10)" : 'Todo el stock en buen nivel')
                ->descriptionIcon('heroicon-m-archive-box')
                ->color($lowStock > 0 ? 'warning' : 'success'),

            Stat::make('Clientes Registrados', number_format($totalClients))
                ->description('Clientes activos')
                ->descriptionIcon('heroicon-m-users')
                ->color('info'),

            Stat::make('Devoluciones del Mes', number_format($returnsMonth))
                ->description('Devoluciones de clientes')
                ->descriptionIcon('heroicon-m-arrow-uturn-left')
                ->color($returnsMonth > 0 ? 'warning' : 'gray'),
        ];
    }
}
