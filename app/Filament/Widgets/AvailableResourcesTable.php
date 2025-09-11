<?php

namespace App\Filament\Widgets;

use App\Models\Driver;
use App\Models\Vehicle;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;
use Illuminate\Support\Collection;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Pagination\LengthAwarePaginator;

class AvailableResourcesTable extends TableWidget
{
    protected static  bool $isDiscovered  = false;
    protected int | string | array $columnSpan = 'full';
    protected static ?int $sort = 3;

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
                    ->label('Name')
                    ->weight('bold')
                    ->searchable(),

                Tables\Columns\TextColumn::make('company_name')
                    ->label('Company')
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('contact_info')
                    ->label('Contact')
                    ->limit(30),

                Tables\Columns\TextColumn::make('details')
                    ->label('Details')
                    ->limit(40),
            ])
            ->emptyStateIcon('heroicon-o-calendar-days')
            ->emptyStateHeading('📅 No Available Resources')
            ->emptyStateDescription('Select a time range to view available drivers and vehicles.')
            ->paginated([10, 25, 50])
            ->defaultPaginationPageOption(10);
    }

    protected function getTableQuery(): Builder
    {
        return Driver::query()->whereRaw('0 = 1');
    }

    // Override this method to provide custom paginated data
    public function getTableRecords(): Collection|Paginator|CursorPaginator
    {
        if (!$this->hasSearched || !$this->startDate || !$this->endDate) {
            return collect();
        }

        // Get all data first
        $allRecords = $this->getAllRecords();

        // Get current page from request
        $currentPage = request()->get('page', 1);
        $perPage = $this->getTableRecordsPerPage();

        // Calculate offset
        $offset = ($currentPage - 1) * $perPage;

        // Get paginated slice
        $items = $allRecords->slice($offset, $perPage)->values();

        // Create paginator
        return new LengthAwarePaginator(
            $items,
            $allRecords->count(),
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'pageName' => 'page',
            ]
        );
    }

    protected function getAllRecords(): Collection
    {
        // Get drivers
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
            ->each(function ($driver) {
                $driver->type = 'Driver';
                $driver->company_name = $driver->company->name ?? 'N/A';
                $driver->contact_info = $driver->email . ' | ' . $driver->phone;
                $driver->details = 'License: ' . $driver->license_number;
            });

        // Get vehicles as fake drivers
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
                // Create a new Driver instance with vehicle data
                $fakeDriver = new Driver();
                $fakeDriver->forceFill([
                    'id' => 'vehicle_' . $vehicle->id,
                    'name' => $vehicle->make . ' ' . $vehicle->model,
                    'email' => '',
                    'phone' => '',
                    'license_number' => '',
                    'license_expiry' => now(),
                    'is_active' => true,
                    'is_available' => true,
                ]);

                // Add custom attributes
                $fakeDriver->type = 'Vehicle';
                $fakeDriver->company_name = $vehicle->company->name ?? 'N/A';
                $fakeDriver->contact_info = $vehicle->license_plate;
                $fakeDriver->details = 'Capacity: ' . $vehicle->capacity . ' | Fuel: ' . $vehicle->fuel_type;
                $fakeDriver->exists = true;

                return $fakeDriver;
            });

        return $drivers->concat($vehicles);
    }

    protected function getTableHeading(): string
    {
        return '📋 Available Resources';
    }

    #[On('updateResourcesTable')]
    public function updateData($startDate, $endDate, $hasSearched)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->hasSearched = $hasSearched;

        // Refresh the table
        $this->dispatch('$refresh');
    }
}
