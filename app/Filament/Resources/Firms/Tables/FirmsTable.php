<?php

namespace App\Filament\Resources\Firms\Tables;

use App\Filament\Resources\SubsidyFiles\SubsidyFileResource;
use App\Models\DropdownOption;
use App\Models\Firm;
use App\Models\SubsidyFile;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FirmsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Firm / Client Name')->searchable()->sortable()->weight('bold'),
                TextColumn::make('owner_phone')->label('Mobile')->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'New' => 'info',
                        'Follow-Up' => 'warning',
                        'Interested' => 'primary',
                        'Converted' => 'success',
                        'Lost' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('project_cost')->label('Project Cost')->numeric(2)->sortable(),
                TextColumn::make('ref_name')->label('Ref. Name')->searchable(),
                TextColumn::make('marketingPerson.name')->label('Marketing Person')->searchable()->sortable(),
                TextColumn::make('subsidy_files_count')
                    ->counts('subsidyFiles')
                    ->label('Files')
                    ->badge()
                    ->color('info'),
                TextColumn::make('notes')->label('Note')->limit(30)->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(fn () => DropdownOption::forCategory('firm_status'))
                    ->searchable(),
                SelectFilter::make('marketing_person_id')
                    ->relationship('marketingPerson', 'name')
                    ->searchable()
                    ->preload()
                    ->label('Marketing Person'),
            ])
            ->recordActions([
                Action::make('create_file')
                    ->label('Create File')
                    ->icon('heroicon-o-document-plus')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Create File')
                    ->modalDescription('This will mark the client as Converted and open a new Subsidy File pre-filled with their details.')
                    ->action(function (Firm $record) {
                        if ($record->status !== 'Converted') {
                            $record->update(['status' => 'Converted']);
                        }

                        $nextSr = SubsidyFile::nextSrNo();
                        $file = SubsidyFile::create([
                            'sr_no' => $nextSr,
                            'file_no' => SubsidyFile::nextFileNo($nextSr),
                            'firm_id' => $record->id,
                            'handling_person_id' => $record->marketing_person_id,
                            'handling_person_name' => $record->marketingPerson?->name,
                            'priority_type' => 'Regular',
                            'source_reference' => $record->ref_name,
                            'inward_date' => now()->toDateString(),
                            'main_stage' => 'Application',
                            'sub_stage' => 'Paper Pending',
                            'project_cost_lakhs' => $record->project_cost,
                            'remark' => $record->notes,
                        ]);

                        Notification::make()
                            ->title('Subsidy File ' . $file->file_no . ' created for ' . $record->name)
                            ->success()
                            ->send();

                        return redirect(SubsidyFileResource::getUrl('edit', ['record' => $file]));
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
