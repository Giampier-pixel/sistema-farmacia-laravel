<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReturnProductResource\Pages;
use App\Models\Product;
use App\Services\ReturnService;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReturnProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon  = 'heroicon-o-truck';
    protected static ?string $navigationLabel = 'Devoluciones a Proveedores';
    protected static ?string $navigationGroup = 'Devoluciones';
    protected static ?string $modelLabel      = 'Devolución a Proveedor';
    protected static ?string $pluralModelLabel = 'Devoluciones a Proveedores';
    protected static ?int    $navigationSort  = 11;
    protected static ?string $slug            = 'return-products';

    public static function table(Table $table): Table
    {
        return $table
            ->query(
                Product::query()
                    ->where('qty', '>', 0)
                    ->with(['supplier'])
                    ->orderByDesc('id')
            )
            ->columns([
                TextColumn::make('name')
                    ->label('Medicamento')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('batch_no')
                    ->label('Lote')
                    ->searchable(),

                TextColumn::make('invoice_no')
                    ->label('N° Factura Compra'),

                TextColumn::make('qty')
                    ->label('Stock Actual')
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('price_one_piece')
                    ->label('Precio Unit.')
                    ->money('PEN')
                    ->alignRight(),

                TextColumn::make('supplier.name')
                    ->label('Proveedor')
                    ->searchable(),

                TextColumn::make('created_at')
                    ->label('Fecha Ingreso')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                Filter::make('with_stock')
                    ->label('Solo con stock disponible')
                    ->query(fn (Builder $query) => $query->where('qty', '>', 0))
                    ->default(),
            ])
            ->actions([
                Action::make('return_to_supplier')
                    ->label('Devolver a Proveedor')
                    ->icon('heroicon-m-truck')
                    ->color('warning')
                    ->form([
                        TextInput::make('quantity')
                            ->label('Cantidad a devolver')
                            ->numeric()
                            ->minValue(1)
                            ->required()
                            ->helperText(fn ($record) => "Stock disponible: {$record->qty}"),
                    ])
                    ->action(function (Product $record, array $data): void {
                        try {
                            app(ReturnService::class)->returnToSupplier(
                                $record->id,
                                (int) $data['quantity']
                            );

                            Notification::make()
                                ->title('Devolución a proveedor registrada correctamente')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    })
                    ->requiresConfirmation()
                    ->modalHeading('Devolver Producto a Proveedor')
                    ->modalDescription(fn ($record) => "{$record->name} — Proveedor: " . ($record->supplier?->name ?? '—')),
            ])
            ->bulkActions([])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReturnProducts::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
