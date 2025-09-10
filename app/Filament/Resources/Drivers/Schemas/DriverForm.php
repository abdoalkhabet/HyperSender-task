<?php

namespace App\Filament\Resources\Drivers\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use App\Models\Company;
use App\Models\Driver;

class DriverForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('company_id')
                    ->label('Company')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->createOptionForm([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->email()
                            ->required()
                            ->unique(Company::class, 'email'),
                    ])
                    ->columnSpan(2),

                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->columnSpan(1),

                TextInput::make('email')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(Driver::class, 'email', ignoreRecord: true)
                    ->suffixIcon('heroicon-m-envelope')
                    ->columnSpan(1),

                TextInput::make('phone')
                    ->tel()
                    ->required()
                    ->maxLength(255)
                    ->suffixIcon('heroicon-m-phone')
                    ->placeholder('+20 123 456 7890')
                    ->columnSpan(1),

                TextInput::make('license_number')
                    ->label('License Number')
                    ->required()
                    ->maxLength(255)
                    ->unique(Driver::class, 'license_number', ignoreRecord: true)
                    ->placeholder('LIC-123456')
                    ->columnSpan(1),

                DatePicker::make('license_expiry')
                    ->label('License Expiry Date')
                    ->required()
                    ->after('today')
                    ->displayFormat('d/m/Y')
                    ->columnSpan(1),

                Toggle::make('is_available')
                    ->label('Available for Trips')
                    ->default(true)
                    ->helperText('Available drivers can be assigned to new trips')
                    ->columnSpan(1),

                Toggle::make('is_active')
                    ->label('Active Status')
                    ->default(true)
                    ->helperText('Inactive drivers cannot be assigned to trips')
                    ->columnSpan(1),
            ])
            ->columns(2);
    }
}
