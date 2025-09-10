<?php

namespace App\Filament\Resources\Companies\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use App\Models\Company;

class CompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (string $context, $state, callable $set) {
                        if ($context === 'create' && $state) {
                            $email = strtolower(str_replace(' ', '', $state)) . '@company.com';
                            $set('email', $email);
                        }
                    })
                    ->helperText('Company name will auto-generate email')
                    ->columnSpan(1),

                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(Company::class, 'email', ignoreRecord: true)
                    ->suffixIcon('heroicon-m-envelope')
                    ->columnSpan(1),

                TextInput::make('phone')
                    ->tel()
                    ->maxLength(255)
                    ->suffixIcon('heroicon-m-phone')
                    ->placeholder('+20 123 456 7890')
                    ->columnSpan(1),

                Toggle::make('is_active')
                    ->label('Active Status')
                    ->default(true)
                    ->helperText('Inactive companies cannot create new trips')
                    ->columnSpan(1),

                Textarea::make('address')
                    ->maxLength(500)
                    ->rows(3)
                    ->placeholder('Enter company address...')
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }
}
