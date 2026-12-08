<?php

namespace App\Filament\Resources\SubsidyFiles\Pages;

use App\Filament\Resources\SubsidyFiles\SubsidyFileResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSubsidyFile extends CreateRecord
{
    protected static string $resource = SubsidyFileResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
