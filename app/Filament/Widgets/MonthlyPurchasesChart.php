<?php

namespace App\Filament\Widgets;

use App\Models\Purchase;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class MonthlyPurchasesChart extends ChartWidget
{
    protected static ?string $heading = 'Compras Mensuales (últimos 12 meses)';
    protected static ?int $sort = 3;
    protected static ?string $maxHeight = '300px';

    protected function getData(): array
    {
        // GROUP BY month — single query, no N+1
        $rows = Purchase::query()
            ->select(
                DB::raw("TO_CHAR(created_at, 'YYYY-MM') as month"),
                DB::raw("SUM(COALESCE(NULLIF(price, '')::numeric, 0)) as total")
            )
            ->where('created_at', '>=', now()->subMonths(11)->startOfMonth())
            ->groupBy(DB::raw("TO_CHAR(created_at, 'YYYY-MM')"))
            ->orderBy('month')
            ->get()
            ->keyBy(function ($row) { return $row->month; });

        $labels = [];
        $data   = [];

        for ($i = 11; $i >= 0; $i--) {
            $key      = now()->subMonths($i)->format('Y-m');
            $label    = now()->subMonths($i)->translatedFormat('M Y');
            $labels[] = $label;
            $data[]   = round((float) ($rows[$key]->total ?? 0), 2);
        }

        return [
            'datasets' => [
                [
                    'label'           => 'Compras (S/.)',
                    'data'            => $data,
                    'borderColor'     => '#3b82f6',
                    'backgroundColor' => 'rgba(59,130,246,0.15)',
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
