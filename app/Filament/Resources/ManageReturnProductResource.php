<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ManageReturnProductResource\Pages;
use App\Models\ReturnProduct;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ManageReturnProductResource extends Resource
{
    protected static ?string $model = ReturnProduct::class;

    protected static ?string $navigationIcon  = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationLabel = 'Historial Devoluciones Proveedores';
    protected static ?string $navigationGroup = 'Auditoría';
    protected static ?string $modelLabel      = 'Devolución a Proveedor';
    protected static ?string $pluralModelLabel = 'Historial Devoluciones Proveedores';
    protected static ?int    $navigationSort  = 22;
    protected static ?string $slug            = 'manage-return-products';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_no')
                    ->label('N° Factura Compra')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('medicine_name')
                    ->label('Medicamento')
                    ->searchable()
                    ->limit(35),

                TextColumn::make('supplier.name')
                    ->label('Proveedor')
                    ->searchable(),

                TextColumn::make('qty')
                    ->label('Cantidad')
                    ->alignCenter(),

                TextColumn::make('price_one_piece')
                    ->label('Precio Unit.')
                    ->money('PEN')
                    ->alignRight(),

                TextColumn::make('price')
                    ->label('Total Devuelto')
                    ->money('PEN')
                    ->alignRight(),

                TextColumn::make('expiry')
                    ->label('Vencimiento')
                    ->date('d/m/Y'),

                TextColumn::make('created_at')
                    ->label('Fecha Devolución')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListManageReturnProducts::route('/'),
        ];
    }

    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return false; }
    public static function canDelete($record): bool { return false; }
}
