<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\RelationManagers;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Get;
use Filament\Forms\Set;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->relationship('user', 'name')
                    ->default(auth()->id())
                    ->disabled()
                    ->dehydrated()
                    ->required(),
                Forms\Components\Select::make('supplier_id')
                    ->relationship('supplier', 'name')
                    ->searchable(),
                Forms\Components\Select::make('rack_id')
                    ->relationship('rack', 'name')
                    ->searchable(),
                Forms\Components\Select::make('category_id')
                    ->relationship('category', 'name')
                    ->searchable(),
                Forms\Components\Select::make('name')
                    ->label('Medicine Name')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => \App\Models\Medicine::where('name', 'like', "%{$search}%")->limit(50)->pluck('name', 'name')->toArray())
                    ->getOptionLabelUsing(fn ($value): ?string => $value)
                    ->required(),
                Forms\Components\TextInput::make('batch_no')
                    ->maxLength(100),
                Forms\Components\TextInput::make('packet')
                    ->maxLength(200),
                Forms\Components\TextInput::make('quantity_piece')
                    ->label('Qty per packet')
                    ->numeric()
                    ->default(1)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        self::calculateTotals($get, $set);
                    }),
                Forms\Components\TextInput::make('qty')
                    ->label('Total Packets/Items')
                    ->numeric()
                    ->default(1)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        self::calculateTotals($get, $set);
                    }),
                Forms\Components\TextInput::make('mrp')
                    ->label('MRP')
                    ->numeric()
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        self::calculateTotals($get, $set);
                    }),
                Forms\Components\TextInput::make('discount')
                    ->label('Discount (%)')
                    ->numeric()
                    ->default(0)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        self::calculateTotals($get, $set);
                    }),
                Forms\Components\TextInput::make('tax')
                    ->label('Tax (%)')
                    ->numeric()
                    ->default(0)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        self::calculateTotals($get, $set);
                    }),
                Forms\Components\TextInput::make('onlyprice')
                    ->label('Unit Price (excl. tax/discount)')
                    ->readonly()
                    ->numeric(),
                Forms\Components\TextInput::make('price')
                    ->label('Final Price')
                    ->readonly()
                    ->numeric(),
                Forms\Components\TextInput::make('price_one_piece')
                    ->label('Price per piece')
                    ->readonly()
                    ->numeric(),
                Forms\Components\TextInput::make('invoice_no')
                    ->maxLength(100),
            ]);
    }

    public static function calculateTotals(Get $get, Set $set): void
    {
        $qty = (float) ($get('qty') ?: 1);
        $qtyPerPacket = (float) ($get('quantity_piece') ?: 1);
        $mrp = (float) ($get('mrp') ?: 0);
        $discountPercent = (float) ($get('discount') ?: 0);
        $taxPercent = (float) ($get('tax') ?: 0);

        // Basic calculation logic:
        $discountAmount = $mrp * ($discountPercent / 100);
        $priceAfterDiscount = $mrp - $discountAmount;
        
        $taxAmount = $priceAfterDiscount * ($taxPercent / 100);
        $finalPrice = $priceAfterDiscount + $taxAmount;

        $set('onlyprice', round($mrp, 2));
        $set('price', round($finalPrice, 2));
        
        $totalPieces = $qty * $qtyPerPacket;
        if ($totalPieces > 0) {
            $set('price_one_piece', round($finalPrice / $totalPieces, 2));
        } else {
            $set('price_one_piece', 0);
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('category.name')
                    ->sortable(),
                Tables\Columns\TextColumn::make('supplier.name')
                    ->sortable(),
                Tables\Columns\TextColumn::make('qty')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('price')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
