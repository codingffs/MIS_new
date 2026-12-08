<?php

namespace App\Filament\Resources\SubsidyFiles\Pages;

use App\Filament\Resources\SubsidyFiles\SubsidyFileResource;
use Filament\Resources\Pages\EditRecord;

class EditSubsidyFile extends EditRecord
{
    protected static string $resource = SubsidyFileResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
