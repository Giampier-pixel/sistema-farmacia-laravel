<?php

namespace App\Filament\Widgets;

use App\Models\SoldBilling;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class MonthlySalesChart extends ChartWidget
{
    protected static ?string $heading = 'Ventas Mensuales (últimos 12 meses)';
    protected static ?int $sort = 2;
    protected static ?string $maxHeight = '300px';

    protected function getData(): array
    {
        // Group by year-month using one SQL query — no N+1
        $rows = SoldBilling::query()
            ->select(
                DB::raw("TO_CHAR(created_at, 'YYYY-MM') as month"),
                DB::raw("SUM(COALESCE(NULLIF(finaltotal, '')::numeric, 0)) as total")
            )
            ->whereNotNull('finaltotal')
            ->whereRaw("finaltotal != ''")
            ->where('created_at', '>=', now()->subMonths(11)->startOfMonth())
            ->groupBy(DB::raw("TO_CHAR(created_at, 'YYYY-MM')"))
            ->orderBy('month')
            ->get()
            ->keyBy(function ($row) { return $row->month; });

        $labels = [];
        $data   = [];

        for ($i = 11; $i >= 0; $i--) {
            $key     = now()->subMonths($i)->format('Y-m');
            $label   = now()->subMonths($i)->translatedFormat('M Y');
            $labels[] = $label;
            $data[]   = round((float) ($rows[$key]->total ?? 0), 2);
        }

        return [
            'datasets' => [
                [
                    'label'           => 'Ventas (S/.)',
                    'data'            => $data,
                    'borderColor'     => '#f59e0b',
                    'backgroundColor' => 'rgba(245,158,11,0.15)',
                    'fill'            => true,
                    'tension'         => 0.4,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
