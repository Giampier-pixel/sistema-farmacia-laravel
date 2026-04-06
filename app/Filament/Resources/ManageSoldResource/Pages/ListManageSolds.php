<?php

namespace App\Filament\Resources\ManageSoldResource\Pages;

use App\Filament\Resources\ManageSoldResource;
use Filament\Resources\Pages\ListRecords;

class ListManageSolds extends ListRecords
{
    protected static string $resource = ManageSoldResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
