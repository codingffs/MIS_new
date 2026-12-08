<?php

namespace App\Filament\Resources\SubsidyFiles;

use App\Filament\Resources\SubsidyFiles\Pages\CreateSubsidyFile;
use App\Filament\Resources\SubsidyFiles\Pages\EditSubsidyFile;
use App\Filament\Resources\SubsidyFiles\Pages\ListSubsidyFiles;
use App\Filament\Resources\SubsidyFiles\Schemas\SubsidyFileForm;
use App\Filament\Resources\SubsidyFiles\Tables\SubsidyFilesTable;
use App\Models\SubsidyFile;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SubsidyFileResource extends Resource
{
    protected static ?string $model = SubsidyFile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Client & File Flow';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Subsidy Files';

    protected static ?string $recordTitleAttribute = 'file_no';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can_access_subsidy_files;
    }

    public static function form(Schema $schema): Schema
    {
        return SubsidyFileForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SubsidyFilesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubsidyFiles::route('/'),
            'create' => CreateSubsidyFile::route('/create'),
            'edit' => EditSubsidyFile::route('/{record}/edit'),
        ];
    }
}
