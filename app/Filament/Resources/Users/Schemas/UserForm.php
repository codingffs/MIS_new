<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('User Details')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->required()->maxLength(255),
                        TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
                        TextInput::make('phone')->tel()->maxLength(20),
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->minLength(6)
                            ->maxLength(255),
                    ]),

                Section::make('Module Permissions')
                    ->description('Toggle ON to show the module menu and allow access for this user.')
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        Toggle::make('can_access_firms')
                            ->label('Clients / Firms')
                            ->default(true)
                            ->inline(false),
                        Toggle::make('can_access_subsidy_files')
                            ->label('Subsidy Files')
                            ->default(true)
                            ->inline(false),
                        Toggle::make('can_access_users')
                            ->label('Users & Staff')
                            ->default(false)
                            ->inline(false),
                    ]),
            ]);
    }
}
