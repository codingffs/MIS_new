<?php

namespace App\Filament\Resources\SubsidyFiles\Pages;

use App\Filament\Resources\SubsidyFiles\SubsidyFileResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSubsidyFiles extends ListRecords
{
    protected static string $resource = SubsidyFileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
