<?php

namespace App\Filament\Resources\Firms;

use App\Filament\Resources\Firms\Pages\CreateFirm;
use App\Filament\Resources\Firms\Pages\EditFirm;
use App\Filament\Resources\Firms\Pages\ListFirms;
use App\Filament\Resources\Firms\RelationManagers\SubsidyFilesRelationManager;
use App\Filament\Resources\Firms\Schemas\FirmForm;
use App\Filament\Resources\Firms\Tables\FirmsTable;
use App\Models\Firm;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class FirmResource extends Resource
{
    protected static ?string $model = Firm::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Client & File Flow';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Clients / Firms';

    protected static ?string $modelLabel = 'Client / Firm';

    protected static ?string $pluralModelLabel = 'Clients & Firms';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can_access_firms;
    }

    public static function form(Schema $schema): Schema
    {
        return FirmForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FirmsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            SubsidyFilesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFirms::route('/'),
            'create' => CreateFirm::route('/create'),
            'edit' => EditFirm::route('/{record}/edit'),
        ];
    }
}
