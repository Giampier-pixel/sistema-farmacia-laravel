<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ManageSoldResource\Pages;
use App\Models\SoldBilling;
use Filament\Resources\Resource;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ManageSoldResource extends Resource
{
    protected static ?string $model = SoldBilling::class;

    protected static ?string $navigationIcon  = 'heroicon-o-receipt-percent';
    protected static ?string $navigationLabel = 'Historial de Ventas';
    protected static ?string $navigationGroup = 'Auditoría';
    protected static ?string $modelLabel      = 'Venta';
    protected static ?string $pluralModelLabel = 'Historial de Ventas';
    protected static ?int    $navigationSort  = 20;
    protected static ?string $slug            = 'manage-sold';

    public static function table(Table $table): Table
    {
        return $table
            ->query(
                SoldBilling::query()
                    ->select(
                        'bill_num',
                        \Illuminate\Support\Facades\DB::raw('MIN(id) as id'),
                        \Illuminate\Support\Facades\DB::raw('MAX(created_at) as created_at'),
                        \Illuminate\Support\Facades\DB::raw('MAX(customer_name) as customer_name'),
                        \Illuminate\Support\Facades\DB::raw('MAX(customer_id) as customer_id'),
                        \Illuminate\Support\Facades\DB::raw('MAX(finaltotal) as finaltotal'),
                        \Illuminate\Support\Facades\DB::raw('SUM(quantity) as total_qty')
                    )
                    ->groupBy('bill_num')
                    ->orderByRaw('MIN(id) DESC')
            )
            ->columns([
                TextColumn::make('bill_num')
                    ->label('N° Factura')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('customer_name')
                    ->label('Cliente'),

                TextColumn::make('customer_id')
                    ->label('ID Cliente'),

                TextColumn::make('total_qty')
                    ->label('Unidades')
                    ->alignCenter(),

                TextColumn::make('finaltotal')
                    ->label('Total Pagado')
                    ->formatStateUsing(function ($state) { return 'S/. ' . number_format((float) $state, 2); })
                    ->alignRight(),

                TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->actions([
                Action::make('print')
                    ->label('Imprimir')
                    ->icon('heroicon-m-printer')
                    ->color('gray')
                    ->url(function (SoldBilling $record) { return route('billing.print', $record->bill_num); })
                    ->openUrlInNewTab(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListManageSolds::route('/'),
        ];
    }

    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return false; }
    public static function canDelete($record): bool { return false; }
}
