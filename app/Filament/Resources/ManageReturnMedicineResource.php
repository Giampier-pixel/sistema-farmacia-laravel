<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ManageReturnMedicineResource\Pages;
use App\Models\ReturnMedicine;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ManageReturnMedicineResource extends Resource
{
    protected static ?string $model = ReturnMedicine::class;

    protected static ?string $navigationIcon  = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationLabel = 'Historial Devoluciones Clientes';
    protected static ?string $navigationGroup = 'Auditoría';
    protected static ?string $modelLabel      = 'Devolución';
    protected static ?string $pluralModelLabel = 'Historial Devoluciones Clientes';
    protected static ?int    $navigationSort  = 21;
    protected static ?string $slug            = 'manage-return-medicines';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('bill_num')
                    ->label('N° Factura')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('medicine_name')
                    ->label('Medicamento')
                    ->searchable()
                    ->limit(35),

                TextColumn::make('quantity')
                    ->label('Cantidad')
                    ->alignCenter(),

                TextColumn::make('price')
                    ->label('Precio Unit.')
                    ->money('PEN')
                    ->alignRight(),

                TextColumn::make('total')
                    ->label('Total Devuelto')
                    ->money('PEN')
                    ->alignRight(),

                TextColumn::make('doctor_name')
                    ->label('Médico'),

                TextColumn::make('customer_name')
                    ->label('Cliente')
                    ->searchable(),

                TextColumn::make('customer_phone')
                    ->label('Teléfono'),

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
            'index' => Pages\ListManageReturnMedicines::route('/'),
        ];
    }

    public static function canCreate(): bool { return false; }
    public static function canEdit($record): bool { return false; }
    public static function canDelete($record): bool { return false; }
}
