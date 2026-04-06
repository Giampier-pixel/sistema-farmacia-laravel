<?php

namespace App\Filament\Pages;

use App\Models\FinalBilling;
use App\Models\Purchase;
use App\Models\ReturnMedicine;
use App\Models\SoldBilling;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon  = 'heroicon-o-chart-bar-square';
    protected static ?string $navigationLabel = 'Reportes';
    protected static ?string $title           = 'Reportes';
    protected static ?int    $navigationSort  = 30;
    protected static string  $view            = 'filament.pages.reports-page';

    public ?string $reportType = 'sales';
    public ?string $dateFrom   = null;
    public ?string $dateTo     = null;

    // Summary results shown on page
    public array $summaryData = [];
    public bool  $hasResults  = false;

    public function mount(): void
    {
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo   = now()->toDateString();
        $this->form->fill([
            'reportType' => 'sales',
            'dateFrom'   => $this->dateFrom,
            'dateTo'     => $this->dateTo,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('reportType')
                    ->label('Tipo de Reporte')
                    ->options([
                        'sales'    => 'Ventas por período',
                        'cashflow' => 'Flujo de Caja (Ventas vs Compras)',
                        'returns'  => 'Devoluciones de Clientes',
                    ])
                    ->default('sales')
                    ->reactive(),

                DatePicker::make('dateFrom')
                    ->label('Desde')
                    ->default(now()->startOfMonth()),

                DatePicker::make('dateTo')
                    ->label('Hasta')
                    ->default(now()),
            ])
            ->columns(3);
    }

    public function generateReport(): void
    {
        $data = $this->form->getState();
        $this->reportType = $data['reportType'];
        $this->dateFrom   = $data['dateFrom'];
        $this->dateTo     = $data['dateTo'];

        if ($this->reportType === 'sales') {
            $this->summaryData = $this->getSalesSummary();
        } elseif ($this->reportType === 'cashflow') {
            $this->summaryData = $this->getCashflowSummary();
        } elseif ($this->reportType === 'returns') {
            $this->summaryData = $this->getReturnsSummary();
        } else {
            $this->summaryData = [];
        }

        $this->hasResults = !empty($this->summaryData);
    }

    private function getSalesSummary(): array
    {
        $rows = SoldBilling::whereBetween('created_at', [$this->dateFrom . ' 00:00:00', $this->dateTo . ' 23:59:59'])
            ->select(
                DB::raw("TO_CHAR(created_at, 'YYYY-MM-DD') as date"),
                DB::raw('COUNT(DISTINCT bill_num) as bills'),
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw("SUM(COALESCE(NULLIF(finaltotal,'')::numeric, 0)) as total")
            )
            ->groupBy(DB::raw("TO_CHAR(created_at, 'YYYY-MM-DD')"))
            ->orderBy('date')
            ->get()
            ->toArray();

        return $rows;
    }

    private function getCashflowSummary(): array
    {
        $sales = SoldBilling::whereBetween('created_at', [$this->dateFrom . ' 00:00:00', $this->dateTo . ' 23:59:59'])
            ->select(
                DB::raw("TO_CHAR(created_at, 'YYYY-MM-DD') as date"),
                DB::raw("SUM(COALESCE(NULLIF(finaltotal,'')::numeric, 0)) as ventas")
            )
            ->groupBy(DB::raw("TO_CHAR(created_at, 'YYYY-MM-DD')"))
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $purchases = Purchase::whereBetween('created_at', [$this->dateFrom . ' 00:00:00', $this->dateTo . ' 23:59:59'])
            ->select(
                DB::raw("TO_CHAR(created_at, 'YYYY-MM-DD') as date"),
                DB::raw("SUM(COALESCE(NULLIF(price,'')::numeric, 0)) as compras")
            )
            ->groupBy(DB::raw("TO_CHAR(created_at, 'YYYY-MM-DD')"))
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $allDates = collect($sales->keys())->merge($purchases->keys())->unique()->sort()->values();

        return $allDates->map(function ($date) use ($sales, $purchases) {
            $v = (float) ($sales[$date]->ventas ?? 0);
            $c = (float) ($purchases[$date]->compras ?? 0);
            return [
                'date'    => $date,
                'ventas'  => round($v, 2),
                'compras' => round($c, 2),
                'balance' => round($v - $c, 2),
            ];
        })->toArray();
    }

    private function getReturnsSummary(): array
    {
        return ReturnMedicine::whereBetween('created_at', [$this->dateFrom . ' 00:00:00', $this->dateTo . ' 23:59:59'])
            ->select(
                DB::raw("TO_CHAR(created_at, 'YYYY-MM-DD') as date"),
                DB::raw('COUNT(*) as count'),
                DB::raw("SUM(COALESCE(NULLIF(total,'')::numeric, 0)) as total")
            )
            ->groupBy(DB::raw("TO_CHAR(created_at, 'YYYY-MM-DD')"))
            ->orderBy('date')
            ->get()
            ->toArray();
    }

    public function exportCsv(): StreamedResponse
    {
        $data = $this->form->getState();
        $this->reportType = $data['reportType'];
        $this->dateFrom   = $data['dateFrom'];
        $this->dateTo     = $data['dateTo'];

        if ($this->reportType === 'sales') {
            $rows    = $this->getSalesRows();
            $headers = ['Fecha', 'N° Facturas', 'Unidades', 'Total (S/.)'];
        } elseif ($this->reportType === 'cashflow') {
            $rows    = $this->getCashflowRows();
            $headers = ['Fecha', 'Ventas (S/.)', 'Compras (S/.)', 'Balance (S/.)'];
        } elseif ($this->reportType === 'returns') {
            $rows    = $this->getReturnsRows();
            $headers = ['Fecha', 'Devoluciones', 'Total Devuelto (S/.)'];
        } else {
            $rows    = [];
            $headers = [];
        }

        $filename = 'reporte_' . $this->reportType . '_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $fp = fopen('php://output', 'w');
            // BOM for Excel UTF-8 compatibility
            fputs($fp, "\xEF\xBB\xBF");
            fputcsv($fp, $headers);
            foreach ($rows as $row) {
                fputcsv($fp, $row);
            }
            fclose($fp);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ── Raw row generators for CSV ──────────────────────────────────────────

    private function getSalesRows(): array
    {
        return SoldBilling::whereBetween('created_at', [$this->dateFrom . ' 00:00:00', $this->dateTo . ' 23:59:59'])
            ->select('bill_num', 'medicine_name', 'quantity', 'unitprice', 'finaldiscount', 'finaltax', 'finaltotal', 'customer_name', 'customer_id', 'customer_phone', 'doctor_name', 'created_at')
            ->orderBy('bill_num')
            ->get()
            ->map(function ($r) {
                return [
                    $r->created_at ? $r->created_at->format('d/m/Y H:i') : '',
                    $r->bill_num,
                    $r->medicine_name,
                    $r->quantity,
                    $r->unitprice,
                    $r->finaldiscount,
                    $r->finaltax,
                    $r->finaltotal,
                    $r->customer_name,
                    $r->customer_id,
                    $r->customer_phone,
                    $r->doctor_name,
                ];
            })
            ->toArray();
    }

    private function getCashflowRows(): array
    {
        return collect($this->getCashflowSummary())->map(function ($r) {
            return [$r['date'], $r['ventas'], $r['compras'], $r['balance']];
        })->toArray();
    }

    private function getReturnsRows(): array
    {
        return ReturnMedicine::whereBetween('created_at', [$this->dateFrom . ' 00:00:00', $this->dateTo . ' 23:59:59'])
            ->orderBy('created_at')
            ->get()
            ->map(function ($r) {
                return [
                    $r->created_at ? $r->created_at->format('d/m/Y H:i') : '',
                    $r->bill_num,
                    $r->medicine_name,
                    $r->quantity,
                    $r->price,
                    $r->total,
                    $r->customer_name,
                    $r->customer_phone,
                ];
            })
            ->toArray();
    }
}
