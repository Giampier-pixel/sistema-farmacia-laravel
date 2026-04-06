<?php

namespace App\Filament\Resources\ManageReturnMedicineResource\Pages;

use App\Filament\Resources\ManageReturnMedicineResource;
use Filament\Resources\Pages\ListRecords;

class ListManageReturnMedicines extends ListRecords
{
    protected static string $resource = ManageReturnMedicineResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
