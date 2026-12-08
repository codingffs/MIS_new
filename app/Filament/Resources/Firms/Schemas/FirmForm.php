<?php

namespace App\Filament\Resources\Firms\Schemas;

use App\Models\DropdownOption;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class FirmForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Lead & Client Details')
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        TextInput::make('name')
                            ->label('Firm / Client Name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('owner_phone')
                            ->label('Mobile / Owner Phone')
                            ->tel()
                            ->maxLength(20),
                        Select::make('status')
                            ->label('Status')
                            ->options(fn () => DropdownOption::forCategory('firm_status'))
                            ->searchable()
                            ->default('New')
                            ->required()
                            ->createOptionForm([
                                TextInput::make('label')->label('New Status')->required(),
                            ])
                            ->createOptionUsing(fn (array $data): string => DropdownOption::addOption('firm_status', $data['label'])),
                        TextInput::make('project_cost')
                            ->label('Project Cost')
                            ->numeric()
                            ->minValue(0)
                            ->placeholder('Enter any amount'),
                        TextInput::make('ref_name')
                            ->label('Ref. Name')
                            ->placeholder('e.g. Manish, Sumit, Harshal')
                            ->maxLength(255),
                        Select::make('marketing_person_id')
                            ->label('Marketing Person (Synced with Handling Person)')
                            ->relationship('marketingPerson', 'name')
                            ->searchable()
                            ->preload()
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
                                    'role' => 'marketing',
                                    'password' => Hash::make('password'),
                                ]);
                                return $user->id;
                            }),
                    ]),

                Section::make('Contact, Recovery & KYC Details')
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        TextInput::make('owner_name')->label('Owner Name')->maxLength(255),
                        TextInput::make('contact_person')->label('Contact Person')->maxLength(255),
                        TextInput::make('contact_phone')->label('Contact Phone')->tel()->maxLength(20),
                        TextInput::make('recovery_phone')->label('Recovery Phone')->tel()->maxLength(20),
                        TextInput::make('recovery_email')->label('Recovery Email')->email()->maxLength(255),
                        TextInput::make('pan_number')->label('PAN Number')->maxLength(20),
                        Textarea::make('notes')
                            ->label('Note / Remarks')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
