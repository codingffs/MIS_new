<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\SubsidyFiles\SubsidyFileResource;
use App\Models\SubsidyFile;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentSubsidyFilesWidget extends BaseWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Recent & Active Subsidy Files';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                SubsidyFile::query()
                    ->with(['firm', 'handlingPerson'])
                    ->orderByDesc('updated_at')
            )
            ->columns([
                TextColumn::make('sr_no')->label('Sr. No.')->sortable(),
                TextColumn::make('file_no')->label('File No.')->badge()->color('gray')->searchable(),
                TextColumn::make('firm.name')->label('Firm Name')->weight('bold')->searchable(),
                TextColumn::make('scheme')->badge()->color('info'),
                TextColumn::make('main_stage')->badge()->color('warning'),
                TextColumn::make('sub_stage')
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        str_contains(strtolower($state), 'query') || str_contains(strtolower($state), 'hold') => 'danger',
                        str_contains(strtolower($state), 'outward') || str_contains(strtolower($state), 'approved') => 'success',
                        default => 'warning',
                    }),
                TextColumn::make('handlingPerson.name')->label('Handler'),
                TextColumn::make('loan_amount')->money('INR')->label('Loan Amount'),
                TextColumn::make('target_date')->date('d-M-Y')->label('Target Date'),
            ])
            ->recordActions([
                Action::make('edit')
                    ->label('Open')
                    ->icon('heroicon-o-pencil-square')
                    ->url(fn (SubsidyFile $record): string => SubsidyFileResource::getUrl('edit', ['record' => $record])),
            ])
            ->paginated([5, 10]);
    }
}
