<?php

namespace App\Filament\Resources\ReturnMedicineResource\Pages;

use App\Filament\Resources\ReturnMedicineResource;
use Filament\Resources\Pages\ListRecords;

class ListReturnMedicines extends ListRecords
{
    protected static string $resource = ReturnMedicineResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
