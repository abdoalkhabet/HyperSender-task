<?php

namespace App\Filament\Resources\Vehicles\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use App\Models\Company;
use App\Models\Vehicle;

class VehicleForm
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

                TextInput::make('make')
                    ->label('Make')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('Toyota, Ford, Mercedes')
                    ->columnSpan(1),

                TextInput::make('model')
                    ->label('Model')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('Hiace, Transit, Sprinter')
                    ->columnSpan(1),

                TextInput::make('year')
                    ->label('Year')
                    ->required()
                    ->numeric()
                    ->minValue(1990)
                    ->maxValue(date('Y') + 1)
                    ->placeholder('2024')
                    ->columnSpan(1),

                TextInput::make('license_plate')
                    ->label('License Plate')
                    ->required()
                    ->maxLength(255)
                    ->unique(Vehicle::class, 'license_plate', ignoreRecord: true)
                    ->placeholder('ABC-1234')
                    ->columnSpan(1),

                TextInput::make('vin')
                    ->label('VIN Number')
                    ->maxLength(255)
                    ->unique(Vehicle::class, 'vin', ignoreRecord: true)
                    ->placeholder('1HGBH41JXMN109186')
                    ->columnSpan(1),

                TextInput::make('capacity')
                    ->label('Passenger Capacity')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(50)
                    ->default(4)
                    ->suffix('passengers')
                    ->columnSpan(1),

                Select::make('fuel_type')
                    ->label('Fuel Type')
                    ->options([
                        'gasoline' => 'Gasoline',
                        'diesel' => 'Diesel',
                        'electric' => 'Electric',
                        'hybrid' => 'Hybrid',
                    ])
                    ->required()
                    ->default('gasoline')
                    ->columnSpan(1),

                Toggle::make('is_available')
                    ->label('Available for Trips')
                    ->default(true)
                    ->helperText('Available vehicles can be assigned to new trips')
                    ->columnSpan(1),

                Toggle::make('is_active')
                    ->label('Active Status')
                    ->default(true)
                    ->helperText('Inactive vehicles cannot be assigned to trips')
                    ->columnSpan(1),
            ])
            ->columns(2);
    }
}
