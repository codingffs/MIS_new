<?php

namespace App\Filament\Resources\SubsidyFiles\Tables;

use App\Exports\SubsidyFilesExport;
use App\Imports\SubsidyFilesImport;
use App\Models\SubsidyFile;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class SubsidyFilesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sr_no', 'asc')
            ->columns([
                TextColumn::make('sr_no')
                    ->label('Sr. No.')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('file_no')
                    ->label('File No.')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('firm.name')
                    ->label('Firm Name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('scheme')
                    ->badge()
                    ->color('info')
                    ->searchable(),
                TextColumn::make('main_stage')
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        str_contains(strtolower($state), 'claim') => 'success',
                        str_contains(strtolower($state), 'complete') => 'primary',
                        default => 'warning',
                    })
                    ->sortable(),
                TextColumn::make('sub_stage')
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        str_contains(strtolower($state), 'query') || str_contains(strtolower($state), 'hold') => 'danger',
                        str_contains(strtolower($state), 'outward') || str_contains(strtolower($state), 'approved') => 'success',
                        str_contains(strtolower($state), 'pending') => 'warning',
                        default => 'gray',
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('handlingPerson.name')
                    ->label('Handler')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('loan_amount')
                    ->label('Loan Amount')
                    ->money('INR')
                    ->sortable(),
                TextColumn::make('government_office')
                    ->label('Govt. Office')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('target_date')
                    ->label('Target Date')
                    ->date('d-M-Y')
                    ->color(fn (?SubsidyFile $record): string => $record?->target_date && $record->target_date->isPast() ? 'danger' : 'gray')
                    ->sortable(),
                TextColumn::make('priority_type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Offline-Urgent' => 'danger',
                        'Direct follow-up' => 'warning',
                        default => 'gray',
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('scheme')
                    ->options([
                        'ANMSME-2022' => 'ANMSME-2022',
                        'GOGTP-2024' => 'GOGTP-2024',
                        'SSSTVC-2019' => 'SSSTVC-2019',
                        'GIP-2026' => 'GIP-2026',
                        'GIP-2026 & EDE' => 'GIP-2026 & EDE',
                        'Electric Duty' => 'Electric Duty',
                    ]),
                SelectFilter::make('main_stage')
                    ->options([
                        'Application' => 'Application',
                        'Claim' => 'Claim',
                        'Advance Claim' => 'Advance Claim',
                        'Application-Offline' => 'Application-Offline',
                        'File Complete' => 'File Complete',
                    ]),
                SelectFilter::make('handling_person_id')
                    ->relationship('handlingPerson', 'name')
                    ->label('Handling Person'),
                SelectFilter::make('government_office')
                    ->options([
                        'Surat DIC' => 'Surat DIC',
                        'Navsari DIC' => 'Navsari DIC',
                        'Bharuch DIC' => 'Bharuch DIC',
                        'Valsad DIC' => 'Valsad DIC',
                        'Gandhinagar HO' => 'Gandhinagar HO',
                    ]),
                Filter::make('overdue')
                    ->label('Overdue Target Date')
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('target_date')->whereDate('target_date', '<', now())),
            ])
            ->headerActions([
                Action::make('import_excel')
                    ->label('Import Excel')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('primary')
                    ->modalHeading('Import Subsidy Files (Excel / CSV)')
                    ->modalDescription('Upload an .xlsx, .xls, or .csv file matching the Phoenix File Data format. Existing firms and file numbers will be updated; new ones will be created.')
                    ->schema([
                        FileUpload::make('file')
                            ->label('Excel / CSV File')
                            ->disk('local')
                            ->directory('imports')
                            ->rules([
                                function () {
                                    return function (string $attribute, $value, \Closure $fail): void {
                                        if (! $value) {
                                            return;
                                        }
                                        $ext = strtolower($value->getClientOriginalExtension());
                                        if (! in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
                                            $fail('Please upload a valid .xlsx, .xls, or .csv file.');
                                        }
                                    };
                                },
                            ])
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $relativePath = $data['file'];
                        $fullPath = Storage::disk('local')->path($relativePath);

                        try {
                            $import = new SubsidyFilesImport;
                            $import->importFile($fullPath);

                            Notification::make()
                                ->title('Excel Import Complete')
                                ->body("Created: {$import->createdCount} | Updated: {$import->updatedCount} | Skipped: {$import->skippedCount}")
                                ->success()
                                ->send();
                        } finally {
                            Storage::disk('local')->delete($relativePath);
                        }
                    }),
                Action::make('export_excel')
                    ->label('Export Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(fn () => Excel::download(new SubsidyFilesExport, 'subsidy-files-' . now()->format('Y-m-d') . '.xlsx')),
                Action::make('export_pdf')
                    ->label('Export PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('danger')
                    ->action(function () {
                        $files = SubsidyFile::with(['firm', 'handlingPerson'])->orderBy('sr_no')->get();
                        $pdf = Pdf::loadView('exports.subsidy-files-pdf', ['files' => $files])->setPaper('a4', 'landscape');
                        return response()->streamDownload(fn () => print($pdf->output()), 'subsidy-files-' . now()->format('Y-m-d') . '.pdf');
                    }),
            ])
            ->recordActions([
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
