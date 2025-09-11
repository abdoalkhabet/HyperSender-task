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

    public function getTableRecords(): Collection|Paginator|CursorPaginator
    {
        if (!$this->hasSearched || !$this->startDate || !$this->endDate) {
            return collect();
        }

        $allRecords = $this->getAllRecords();


        $currentPage = request()->get('page', 1);
        $perPage = $this->getTableRecordsPerPage();

        $offset = ($currentPage - 1) * $perPage;

        $items = $allRecords->slice($offset, $perPage)->values();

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

        $this->dispatch('$refresh');
    }
}
