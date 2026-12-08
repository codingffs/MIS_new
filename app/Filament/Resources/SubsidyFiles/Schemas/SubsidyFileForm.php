<?php

namespace App\Filament\Resources\SubsidyFiles\Schemas;

use App\Models\DropdownOption;
use App\Models\Firm;
use App\Models\SubsidyFile;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class SubsidyFileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('File & Stage Tracking')
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        TextInput::make('sr_no')
                            ->numeric()
                            ->label('Sr. No.')
                            ->default(fn () => SubsidyFile::nextSrNo())
                            ->required(),
                        TextInput::make('file_no')
                            ->label('File No.')
                            ->default(fn () => SubsidyFile::nextFileNo())
                            ->required()
                            ->maxLength(50),
                        TextInput::make('source_reference')
                            ->label('Ref. Name')
                            ->placeholder('e.g. Manish, Sumit'),
                        Select::make('priority_type')
                            ->options(fn () => DropdownOption::forCategory('priority_type'))
                            ->searchable()
                            ->default('Regular')
                            ->required()
                            ->createOptionForm([
                                TextInput::make('label')->label('New Priority Type')->required(),
                            ])
                            ->createOptionUsing(fn (array $data): string => DropdownOption::addOption('priority_type', $data['label'])),
                        DatePicker::make('inward_date')
                            ->label('Inward Date')
                            ->default(now()),
                        Select::make('firm_id')
                            ->label('Client / Firm')
                            ->relationship('firm', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (?string $state, Set $set) {
                                if (! $state) {
                                    return;
                                }
                                $firm = Firm::find($state);
                                if ($firm) {
                                    $set('handling_person_id', $firm->marketing_person_id);
                                    $set('source_reference', $firm->ref_name);
                                    $set('project_cost_lakhs', $firm->project_cost);
                                }
                            })
                            ->createOptionForm([
                                TextInput::make('name')->required()->label('Firm / Client Name'),
                                TextInput::make('owner_name')->label('Owner Name'),
                                TextInput::make('owner_phone')->label('Mobile')->tel(),
                                TextInput::make('ref_name')->label('Ref. Name'),
                                TextInput::make('project_cost')->label('Project Cost')->numeric(),
                            ])
                            ->createOptionUsing(function (array $data): int {
                                $firm = Firm::create([
                                    'name' => $data['name'],
                                    'owner_name' => $data['owner_name'] ?? $data['name'],
                                    'owner_phone' => $data['owner_phone'] ?? null,
                                    'contact_person' => $data['owner_name'] ?? $data['name'],
                                    'contact_phone' => $data['owner_phone'] ?? null,
                                    'ref_name' => $data['ref_name'] ?? null,
                                    'project_cost' => $data['project_cost'] ?? null,
                                    'status' => 'Converted',
                                ]);
                                return $firm->id;
                            }),
                        Select::make('handling_person_id')
                            ->relationship('handlingPerson', 'name')
                            ->searchable()
                            ->preload()
                            ->label('Handling Person')
                            ->createOptionForm([
                                TextInput::make('name')->required(),
                                TextInput::make('email')->email()->required()->unique('users', 'email'),
                                TextInput::make('phone')->tel(),
                            ])
                            ->createOptionUsing(function (array $data): int {
                                $user = User::create([
                                    'name' => $data['name'],
                                    'email' => $data['email'],
                                    'phone' => $data['phone'] ?? null,
                                    'role' => 'handler',
                                    'password' => Hash::make('password'),
                                ]);
                                return $user->id;
                            }),
                        Select::make('main_stage')
                            ->options(fn () => DropdownOption::forCategory('main_stage'))
                            ->searchable()
                            ->default('Application')
                            ->required()
                            ->createOptionForm([
                                TextInput::make('label')->label('New Main Stage')->required(),
                            ])
                            ->createOptionUsing(fn (array $data): string => DropdownOption::addOption('main_stage', $data['label'])),
                        Select::make('sub_stage')
                            ->options(fn () => DropdownOption::forCategory('sub_stage'))
                            ->searchable()
                            ->default('Paper Pending')
                            ->required()
                            ->createOptionForm([
                                TextInput::make('label')->label('New Sub-Stage')->required(),
                            ])
                            ->createOptionUsing(fn (array $data): string => DropdownOption::addOption('sub_stage', $data['label'])),
                        TextInput::make('current_stage')->label('Current Stage (AO/CLAIM/PENDING)'),
                        TextInput::make('next_stage_target')->label('Next Stage Target'),
                        DatePicker::make('target_date')->label('Target Date'),
                        TextInput::make('target_date_raw')->label('Target Note (if non-date)'),
                    ]),

                Section::make('Scheme, Bank & Loan Details')
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        Select::make('scheme')
                            ->options(fn () => DropdownOption::forCategory('scheme'))
                            ->searchable()
                            ->createOptionForm([
                                TextInput::make('label')->label('New Scheme')->required(),
                            ])
                            ->createOptionUsing(fn (array $data): string => DropdownOption::addOption('scheme', $data['label'])),
                        TextInput::make('product')->label('Subsidy Product / Benefits')->columnSpan(2),
                        Select::make('bank_name')
                            ->label('Bank')
                            ->options(fn () => DropdownOption::forCategory('bank'))
                            ->searchable()
                            ->createOptionForm([
                                TextInput::make('label')->label('New Bank Name')->required(),
                            ])
                            ->createOptionUsing(fn (array $data): string => DropdownOption::addOption('bank', $data['label'])),
                        TextInput::make('bank_branch')->label('Branch'),
                        TextInput::make('account_no')->label('Account No.'),
                        TextInput::make('loan_amount')->numeric()->minValue(0)->prefix('₹')->label('Loan Amount'),
                        TextInput::make('project_cost_lakhs')->numeric()->minValue(0)->label('Project Cost')->placeholder('Enter any amount'),
                        DatePicker::make('loan_sanction_date')->label('Loan Sanction Date'),
                        DatePicker::make('first_disbursement_date')->label('1st Disbursement Date'),
                    ]),

                Section::make('Portal Credentials, Office & Fees')
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        TextInput::make('application_no')->label('Govt. Application No.'),
                        Select::make('government_office')
                            ->options(fn () => DropdownOption::forCategory('government_office'))
                            ->searchable()
                            ->createOptionForm([
                                TextInput::make('label')->label('New Government Office')->required(),
                            ])
                            ->createOptionUsing(fn (array $data): string => DropdownOption::addOption('government_office', $data['label'])),
                        TextInput::make('fee_rate')->label('Fee Rate (e.g. 5%, 0.07)'),
                        TextInput::make('registered_email')->email()->label('Registered Mail ID'),
                        TextInput::make('email_password')->password()->revealable()->label('Mail Password'),
                        TextInput::make('portal_username')->label('Portal User Name / PAN'),
                        TextInput::make('portal_password')->password()->revealable()->label('Portal Password'),
                        Textarea::make('remark')->columnSpanFull(),
                    ]),
            ]);
    }
}
