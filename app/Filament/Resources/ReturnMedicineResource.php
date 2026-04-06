<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReturnMedicineResource\Pages;
use App\Models\FinalBilling;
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

class ReturnMedicineResource extends Resource
{
    protected static ?string $model = FinalBilling::class;

    protected static ?string $navigationIcon  = 'heroicon-o-arrow-uturn-left';
    protected static ?string $navigationLabel = 'Devoluciones de Clientes';
    protected static ?string $navigationGroup = 'Devoluciones';
    protected static ?string $modelLabel      = 'Devolución de Cliente';
    protected static ?string $pluralModelLabel = 'Devoluciones de Clientes';
    protected static ?int    $navigationSort  = 10;
    protected static ?string $slug            = 'return-medicines';

    public static function table(Table $table): Table
    {
        return $table
            ->query(
                FinalBilling::query()
                    ->where('quantity', '>', 0)
                    ->with(['product', 'member'])
                    ->orderByDesc('id')
            )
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
                    ->label('Cant. Disponible')
                    ->alignCenter(),

                TextColumn::make('unitprice')
                    ->label('Precio Unit.')
                    ->money('PEN')
                    ->alignRight(),

                TextColumn::make('customer_name')
                    ->label('Cliente')
                    ->searchable(),

                TextColumn::make('customer_phone')
                    ->label('Teléfono'),

                TextColumn::make('doctor_name')
                    ->label('Médico'),

                TextColumn::make('created_at')
                    ->label('Fecha Venta')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                Filter::make('has_stock')
                    ->label('Solo con stock devolvible')
                    ->query(fn (Builder $query) => $query->where('quantity', '>', 0))
                    ->default(),
            ])
            ->actions([
                Action::make('return')
                    ->label('Devolver')
                    ->icon('heroicon-m-arrow-uturn-left')
                    ->color('warning')
                    ->form([
                        TextInput::make('quantity')
                            ->label('Cantidad a devolver')
                            ->numeric()
                            ->minValue(1)
                            ->required()
                            ->helperText(fn ($record) => "Máximo disponible: {$record->quantity}"),
                    ])
                    ->action(function (FinalBilling $record, array $data): void {
                        try {
                            app(ReturnService::class)->returnFromCustomer(
                                $record->id,
                                (int) $data['quantity']
                            );

                            Notification::make()
                                ->title('Devolución registrada correctamente')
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
                    ->modalHeading('Registrar Devolución de Cliente')
                    ->modalDescription(fn ($record) => "Factura #{$record->bill_num} — {$record->medicine_name}"),
            ])
            ->bulkActions([])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReturnMedicines::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
