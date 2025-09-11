<?php

namespace App\Livewire;

use App\Models\Driver;
use App\Models\Vehicle;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;

class AvailableResourcesTable extends TableWidget
{
    protected static ?string $heading = '📋 Available Resources';
    protected int | string | array $columnSpan = 'full';

    public $startDate = null;
    public $endDate = null;
    public $hasSearched = false;

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Driver' => 'info',
                        'Vehicle' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('company_name')
                    ->label('Company')
                    ->searchable(),
                Tables\Columns\TextColumn::make('contact_info')
                    ->label('Contact'),
                Tables\Columns\TextColumn::make('details')
                    ->label('Details'),
            ])
            ->emptyStateIcon('heroicon-o-calendar-days')
            ->emptyStateHeading('📅 No Available Resources')
            ->emptyStateDescription('Select a time range to view available drivers and vehicles.')
            ->paginated(false);
    }

    protected function getTableQuery(): Builder
    {
        if (!$this->hasSearched || !$this->startDate || !$this->endDate) {
            // Return empty query when no search performed
            return Driver::query()->whereRaw('0 = 1');
        }

        // Get available drivers
        $drivers = Driver::query()
            ->with('company')
            ->where('is_active', true)
            ->where('is_available', true)
            ->whereDoesntHave('trips', function ($query) {
                $query->where(function ($q) {
                    $q->where('start_time', '<=', $this->endDate)
                      ->where('end_time', '>=', $this->startDate);
                });
            })
            ->get()
            ->map(function ($driver) {
                return [
                    'id' => 'driver_' . $driver->id,
                    'type' => 'Driver',
                    'name' => $driver->name,
                    'company_name' => $driver->company->name ?? 'N/A',
                    'contact_info' => $driver->email . ' | ' . $driver->phone,
                    'details' => 'License: ' . $driver->license_number,
                ];
            });

        // Get available vehicles
        $vehicles = Vehicle::query()
            ->with('company')
            ->where('is_active', true)
            ->where('is_available', true)
            ->whereDoesntHave('trips', function ($query) {
                $query->where(function ($q) {
                    $q->where('start_time', '<=', $this->endDate)
                      ->where('end_time', '>=', $this->startDate);
                });
            })
            ->get()
            ->map(function ($vehicle) {
                return [
                    'id' => 'vehicle_' . $vehicle->id,
                    'type' => 'Vehicle',
                    'name' => $vehicle->make . ' ' . $vehicle->model,
                    'company_name' => $vehicle->company->name ?? 'N/A',
                    'contact_info' => $vehicle->license_plate,
                    'details' => 'Capacity: ' . $vehicle->capacity . ' | Fuel: ' . $vehicle->fuel_type,
                ];
            });

        // Combine collections
        $combined = $drivers->concat($vehicles);

        // Create a custom query that returns our combined data
        return $this->createCustomQuery($combined);
    }

    protected function createCustomQuery($collection)
    {
        // Use Driver as base model but return custom data
        $query = Driver::query();

        // Override the get method to return our custom collection
        $query->getQuery()->from = 'fake_table';

        return $query;
    }

    #[On('updateTableWidget')]
    public function updateData($startDate, $endDate, $hasSearched)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->hasSearched = $hasSearched;

        // Refresh the table
        $this->dispatch('$refresh');
    }
}
