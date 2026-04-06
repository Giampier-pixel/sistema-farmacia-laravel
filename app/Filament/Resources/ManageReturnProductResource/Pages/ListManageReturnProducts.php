<?php

namespace App\Filament\Resources\ManageReturnProductResource\Pages;

use App\Filament\Resources\ManageReturnProductResource;
use Filament\Resources\Pages\ListRecords;

class ListManageReturnProducts extends ListRecords
{
    protected static string $resource = ManageReturnProductResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
