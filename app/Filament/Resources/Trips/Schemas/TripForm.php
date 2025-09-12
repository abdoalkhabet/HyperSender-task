<?php

namespace App\Filament\Resources\Trips\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use App\Models\Company;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\Trip;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Builder;

class TripForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(3)
                    ->schema([
                        Select::make('company_id')
                            ->label('Company')
                            ->relationship('company', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set) {
                                $set('driver_id', null);
                                $set('vehicle_id', null);
                            })
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->required()
                                    ->maxLength(255),
                                TextInput::make('email')
                                    ->email()
                                    ->required()
                                    ->unique(Company::class, 'email'),
                            ]),

                        Select::make('driver_id')
                            ->label('Driver')
                            ->relationship(
                                'driver',
                                'name',
                                fn (Builder $query, Get $get) => $query
                                    ->where('company_id', $get('company_id'))
                                    ->where('is_active', true)
                                    ->where('is_available', true)
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->name} - {$record->license_number}")
                            ->disabled(fn (Get $get) => !$get('company_id'))
                            ->helperText(function (Get $get) {
                                if (!$get('company_id')) {
                                    return 'Please select a company first';
                                }

                                $totalDrivers = Driver::where('company_id', $get('company_id'))->count();
                                $activeDrivers = Driver::where('company_id', $get('company_id'))
                                    ->where('is_active', true)->count();
                                $availableDrivers = Driver::where('company_id', $get('company_id'))
                                    ->where('is_active', true)
                                    ->where('is_available', true)->count();

                                return "Total: {$totalDrivers} | Active: {$activeDrivers} | Available: {$availableDrivers}";
                            }),

                        Select::make('vehicle_id')
                            ->label('Vehicle')
                            ->relationship(
                                'vehicle',
                                'license_plate',
                                fn (Builder $query, Get $get) => $query
                                    ->where('company_id', $get('company_id'))
                                    ->where('is_active', true)
                                    ->where('is_available', true)
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->license_plate} - {$record->year} {$record->make} {$record->model}")
                            ->disabled(fn (Get $get) => !$get('company_id'))
                            ->helperText(function (Get $get) {
                                if (!$get('company_id')) {
                                    return 'Please select a company first';
                                }

                                $totalVehicles = Vehicle::where('company_id', $get('company_id'))->count();
                                $activeVehicles = Vehicle::where('company_id', $get('company_id'))
                                    ->where('is_active', true)->count();
                                $availableVehicles = Vehicle::where('company_id', $get('company_id'))
                                    ->where('is_active', true)
                                    ->where('is_available', true)->count();

                                return "Total: {$totalVehicles} | Active: {$activeVehicles} | Available: {$availableVehicles}";
                            }),
                    ]),

                Grid::make(2)
                    ->schema([
                        TextInput::make('origin')
                            ->label('Origin')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Starting location'),

                        TextInput::make('destination')
                            ->label('Destination')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Ending location'),
                    ]),

                Grid::make(3)
                    ->schema([
                        DateTimePicker::make('start_time')
                            ->label('Start Time')
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                if ($state && $get('estimated_duration')) {
                                    $endTime = \Carbon\Carbon::parse($state)->addMinutes($get('estimated_duration'));
                                    $set('end_time', $endTime->format('Y-m-d H:i:s'));
                                }
                            }),

                        DateTimePicker::make('end_time')
                            ->label('End Time')
                            ->required()
                            ->afterOrEqual('start_time'),

                        TextInput::make('estimated_duration')
                            ->label('Duration (Minutes)')
                            ->numeric()
                            ->minValue(15)
                            ->maxValue(1440)
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                if ($state && $get('start_time')) {
                                    $endTime = \Carbon\Carbon::parse($get('start_time'))->addMinutes($state);
                                    $set('end_time', $endTime->format('Y-m-d H:i:s'));
                                }
                            })
                            ->placeholder('120'),
                    ]),

                Grid::make(2)
                    ->schema([
                        TextInput::make('distance')
                            ->label('Distance (KM)')
                            ->numeric()
                            ->minValue(0)
                            ->step(0.1)
                            ->placeholder('50.5'),

                        Select::make('status')
                            ->label('Status')
                            ->options([
                                Trip::STATUS_SCHEDULED => 'Scheduled',
                                Trip::STATUS_IN_PROGRESS => 'In Progress',
                                Trip::STATUS_COMPLETED => 'Completed',
                                Trip::STATUS_CANCELLED => 'Cancelled',
                            ])
                            ->default(Trip::STATUS_SCHEDULED)
                            ->required(),
                    ]),

                Textarea::make('notes')
                    ->label('Notes')
                    ->maxLength(1000)
                    ->rows(3)
                    ->placeholder('Additional trip information...')
                    ->columnSpanFull(),
            ]);
    }
}
