<?php

namespace App\Filament\Resources\Firms\RelationManagers;

use App\Filament\Resources\SubsidyFiles\Schemas\SubsidyFileForm;
use App\Filament\Resources\SubsidyFiles\SubsidyFileResource;
use App\Models\Firm;
use App\Models\SubsidyFile;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SubsidyFilesRelationManager extends RelationManager
{
    protected static string $relationship = 'subsidyFiles';

    protected static ?string $title = 'Subsidy Files';

    public function form(Schema $schema): Schema
    {
        return SubsidyFileForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sr_no')->label('Sr. No.')->sortable(),
                TextColumn::make('file_no')->label('File No.')->badge()->color('gray'),
                TextColumn::make('scheme')->badge()->color('info'),
                TextColumn::make('main_stage')->badge()->color('warning'),
                TextColumn::make('sub_stage')->badge()->color('success'),
                TextColumn::make('handlingPerson.name')->label('Handler'),
                TextColumn::make('loan_amount')->money('INR')->label('Loan Amount'),
                TextColumn::make('target_date')->date('d-M-Y')->label('Target Date'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Add Subsidy File')
                    ->fillForm(function (): array {
                        /** @var Firm $firm */
                        $firm = $this->getOwnerRecord();
                        $nextSr = SubsidyFile::nextSrNo();

                        return [
                            'sr_no' => $nextSr,
                            'file_no' => SubsidyFile::nextFileNo($nextSr),
                            'firm_id' => $firm->id,
                            'handling_person_id' => $firm->marketing_person_id,
                            'source_reference' => $firm->ref_name,
                            'project_cost_lakhs' => $firm->project_cost,
                            'inward_date' => now()->toDateString(),
                            'priority_type' => 'Regular',
                            'main_stage' => 'Application',
                            'sub_stage' => 'Paper Pending',
                        ];
                    }),
            ])
            ->recordActions([
                Action::make('open_file')
                    ->label('Edit File')
                    ->icon('heroicon-o-pencil-square')
                    ->url(fn (SubsidyFile $record): string => SubsidyFileResource::getUrl('edit', ['record' => $record])),
                DeleteAction::make(),
            ]);
    }
}
