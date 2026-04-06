<x-filament-panels::page>

    {{-- Filter Form --}}
    <x-filament::section>
        <x-slot name="heading">Filtros</x-slot>

        <form wire:submit.prevent="generateReport">
            {{ $this->form }}

            <div class="mt-4 flex gap-3">
                <x-filament::button type="submit" icon="heroicon-m-magnifying-glass">
                    Generar Reporte
                </x-filament::button>

                @if ($hasResults)
                    <x-filament::button
                        wire:click="exportCsv"
                        color="success"
                        icon="heroicon-m-arrow-down-tray"
                    >
                        Descargar CSV
                    </x-filament::button>
                @endif
            </div>
        </form>
    </x-filament::section>

    {{-- Results --}}
    @if ($hasResults)
        <x-filament::section>
            <x-slot name="heading">
                Resultados
                @if ($dateFrom && $dateTo)
                    <span class="text-sm font-normal text-gray-500 ml-2">
                        {{ \Carbon\Carbon::parse($dateFrom)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($dateTo)->format('d/m/Y') }}
                    </span>
                @endif
            </x-slot>

            <div class="overflow-x-auto">
                {{-- Sales Report --}}
                @if ($reportType === 'sales')
                    @php
                        $grandTotal = collect($summaryData)->sum('total');
                        $grandBills = collect($summaryData)->sum('bills');
                        $grandQty   = collect($summaryData)->sum('total_qty');
                    @endphp

                    <div class="mb-4 grid grid-cols-3 gap-4">
                        <div class="rounded-lg bg-amber-50 dark:bg-amber-900/20 p-3 text-center">
                            <div class="text-2xl font-bold text-amber-700 dark:text-amber-400">S/. {{ number_format($grandTotal, 2) }}</div>
                            <div class="text-xs text-gray-500">Total Ventas</div>
                        </div>
                        <div class="rounded-lg bg-blue-50 dark:bg-blue-900/20 p-3 text-center">
                            <div class="text-2xl font-bold text-blue-700 dark:text-blue-400">{{ $grandBills }}</div>
                            <div class="text-xs text-gray-500">Facturas Emitidas</div>
                        </div>
                        <div class="rounded-lg bg-green-50 dark:bg-green-900/20 p-3 text-center">
                            <div class="text-2xl font-bold text-green-700 dark:text-green-400">{{ $grandQty }}</div>
                            <div class="text-xs text-gray-500">Unidades Vendidas</div>
                        </div>
                    </div>

                    <table class="w-full text-sm">
                        <thead class="border-b text-xs uppercase text-gray-500">
                            <tr>
                                <th class="pb-2 pr-4 text-left">Fecha</th>
                                <th class="pb-2 pr-4 text-center">Facturas</th>
                                <th class="pb-2 pr-4 text-center">Unidades</th>
                                <th class="pb-2 text-right">Total (S/.)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($summaryData as $row)
                                <tr>
                                    <td class="py-1.5 pr-4">{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}</td>
                                    <td class="py-1.5 pr-4 text-center">{{ $row['bills'] }}</td>
                                    <td class="py-1.5 pr-4 text-center">{{ $row['total_qty'] }}</td>
                                    <td class="py-1.5 text-right font-medium">S/. {{ number_format((float)$row['total'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t-2 font-bold">
                            <tr>
                                <td class="pt-2 pr-4">TOTAL</td>
                                <td class="pt-2 pr-4 text-center">{{ $grandBills }}</td>
                                <td class="pt-2 pr-4 text-center">{{ $grandQty }}</td>
                                <td class="pt-2 text-right">S/. {{ number_format($grandTotal, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>

                {{-- Cashflow Report --}}
                @elseif ($reportType === 'cashflow')
                    @php
                        $totalVentas  = collect($summaryData)->sum('ventas');
                        $totalCompras = collect($summaryData)->sum('compras');
                        $totalBalance = $totalVentas - $totalCompras;
                    @endphp

                    <div class="mb-4 grid grid-cols-3 gap-4">
                        <div class="rounded-lg bg-green-50 dark:bg-green-900/20 p-3 text-center">
                            <div class="text-2xl font-bold text-green-700 dark:text-green-400">S/. {{ number_format($totalVentas, 2) }}</div>
                            <div class="text-xs text-gray-500">Total Ventas</div>
                        </div>
                        <div class="rounded-lg bg-red-50 dark:bg-red-900/20 p-3 text-center">
                            <div class="text-2xl font-bold text-red-700 dark:text-red-400">S/. {{ number_format($totalCompras, 2) }}</div>
                            <div class="text-xs text-gray-500">Total Compras</div>
                        </div>
                        <div class="rounded-lg {{ $totalBalance >= 0 ? 'bg-blue-50 dark:bg-blue-900/20' : 'bg-orange-50 dark:bg-orange-900/20' }} p-3 text-center">
                            <div class="text-2xl font-bold {{ $totalBalance >= 0 ? 'text-blue-700 dark:text-blue-400' : 'text-orange-700 dark:text-orange-400' }}">
                                S/. {{ number_format($totalBalance, 2) }}
                            </div>
                            <div class="text-xs text-gray-500">Balance Neto</div>
                        </div>
                    </div>

                    <table class="w-full text-sm">
                        <thead class="border-b text-xs uppercase text-gray-500">
                            <tr>
                                <th class="pb-2 pr-4 text-left">Fecha</th>
                                <th class="pb-2 pr-4 text-right">Ventas (S/.)</th>
                                <th class="pb-2 pr-4 text-right">Compras (S/.)</th>
                                <th class="pb-2 text-right">Balance (S/.)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($summaryData as $row)
                                <tr>
                                    <td class="py-1.5 pr-4">{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}</td>
                                    <td class="py-1.5 pr-4 text-right text-green-600">S/. {{ number_format($row['ventas'], 2) }}</td>
                                    <td class="py-1.5 pr-4 text-right text-red-600">S/. {{ number_format($row['compras'], 2) }}</td>
                                    <td class="py-1.5 text-right font-medium {{ $row['balance'] >= 0 ? 'text-blue-600' : 'text-orange-600' }}">
                                        S/. {{ number_format($row['balance'], 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                {{-- Returns Report --}}
                @elseif ($reportType === 'returns')
                    @php
                        $totalDev   = collect($summaryData)->sum('count');
                        $totalMonto = collect($summaryData)->sum('total');
                    @endphp

                    <div class="mb-4 grid grid-cols-2 gap-4">
                        <div class="rounded-lg bg-orange-50 dark:bg-orange-900/20 p-3 text-center">
                            <div class="text-2xl font-bold text-orange-700 dark:text-orange-400">{{ $totalDev }}</div>
                            <div class="text-xs text-gray-500">Total Devoluciones</div>
                        </div>
                        <div class="rounded-lg bg-red-50 dark:bg-red-900/20 p-3 text-center">
                            <div class="text-2xl font-bold text-red-700 dark:text-red-400">S/. {{ number_format($totalMonto, 2) }}</div>
                            <div class="text-xs text-gray-500">Monto Total Devuelto</div>
                        </div>
                    </div>

                    <table class="w-full text-sm">
                        <thead class="border-b text-xs uppercase text-gray-500">
                            <tr>
                                <th class="pb-2 pr-4 text-left">Fecha</th>
                                <th class="pb-2 pr-4 text-center">Cantidad</th>
                                <th class="pb-2 text-right">Total (S/.)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach ($summaryData as $row)
                                <tr>
                                    <td class="py-1.5 pr-4">{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y') }}</td>
                                    <td class="py-1.5 pr-4 text-center">{{ $row['count'] }}</td>
                                    <td class="py-1.5 text-right">S/. {{ number_format((float)$row['total'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </x-filament::section>
    @elseif (request()->isMethod('post') || $hasResults === false)
        {{-- No results shown initially, just the form --}}
    @endif

</x-filament-panels::page>
