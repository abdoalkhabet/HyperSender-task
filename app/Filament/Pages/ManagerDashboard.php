<?php

namespace App\Filament\Pages;

use UnitEnum;
use BackedEnum;
use Carbon\Carbon;
use App\Models\Trip;
use App\Models\Driver;
use App\Models\Vehicle;
// use Filament\Forms\Components\Section;
use Filament\Pages\Page;
use Filament\Tables\Table;
use Filament\Actions\ExportAction;
use Filament\Tables\Filters\Filter;
use Filament\Support\Icons\Heroicon;
// use App\Filament\Pages\Form;
// use Filament\Tables\Actions\ExportAction;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
// use Filament\Forms\Components\Section;

use Illuminate\Database\Eloquent\Builder;
use Filament\Forms\Components\DateTimePicker;
// use Filament\Forms\Form;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Tables\Concerns\InteractsWithTable;
// use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
// use Illuminate\Support\Collection as SupportCollection;
use Filament\Actions\Action;
use App\Filament\Widgets\AvailableResourcesStats;
use App\Filament\Widgets\AvailableResourcesTable;


class ManagerDashboard extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;
    protected static ?string $navigationLabel = 'Manager Dashboard';
    protected static ?string $title = 'Manager Dashboard';
    // protected static string|UnitEnum|null $navigationGroup= 'Reports & Analytics';
    protected static ?int $navigationSort = 1;

    protected  string $view = 'filament.pages.manager-dashboard';

    public ?array $data = [];
    public $startDate = null;
    public $endDate = null;
    public $hasSearched = false;

    public function mount(): void
    {
        // لا نضع قيم افتراضية للتواريخ
        $this->form->fill([]);
    }

    public function form(Schema $form): Schema
    {
        return $form
            ->schema([
                Section::make('Select Time Range')
                    ->description('Choose date and time range to view available drivers and vehicles')
                    ->schema([
                        DateTimePicker::make('start_date')
                            ->label('Start Date & Time')
                            ->required()
                            ->live(),

                        DateTimePicker::make('end_date')
                            ->label('End Date & Time')
                            ->required()
                            ->live()
                            ->after('start_date'),
                    ])
                    ->columns(2)
            ])
            ->statePath('data');
    }

    public function searchAction(): Action
    {
        return Action::make('search')
            ->label('🔍 Search Available Resources')
            ->color('primary')
            ->size('lg')
            ->action(function () {
                $this->validate([
                    'data.start_date' => 'required|date',
                    'data.end_date' => 'required|date|after:data.start_date',
                ]);

                $this->startDate = $this->data['start_date'];
                $this->endDate = $this->data['end_date'];
                $this->hasSearched = true;

                // Update both widgets
                $this->dispatch('updateStatsWidget', 
                    startDate: $this->startDate,
                    endDate: $this->endDate,
                    hasSearched: $this->hasSearched
                );

                $this->dispatch('updateResourcesTable', 
                    startDate: $this->startDate,
                    endDate: $this->endDate,
                    hasSearched: $this->hasSearched
                );
            });
    }

    protected function getActions(): array
    {
        return [
            $this->searchAction(),
        ];
    }

    public function getTableData()
    {
        if (!$this->hasSearched || !$this->startDate || !$this->endDate) {
            return collect();
        }

        $resources = $this->getAvailableDrivers()->map(function ($driver) {
            return [
                'type' => 'Driver',
                'name' => $driver->name,
                'company_name' => $driver->company->name ?? 'N/A',
                'contact_info' => $driver->email . ' | ' . $driver->phone,
                'details' => 'License: ' . $driver->license_number,
            ];
        })->concat($this->getAvailableVehicles()->map(function ($vehicle) {
            return [
                'type' => 'Vehicle',
                'name' => $vehicle->make . ' ' . $vehicle->model,
                'company_name' => $vehicle->company->name ?? 'N/A',
                'contact_info' => $vehicle->license_plate,
                'details' => 'Capacity: ' . $vehicle->capacity . ' | Fuel: ' . $vehicle->fuel_type,
            ];
        }));

        return $resources;
    }

    public function getQuickStats(): array
    {
        if (!$this->hasSearched || !$this->startDate || !$this->endDate) {
            return [
                'drivers' => 0,
                'vehicles' => 0,
                'total' => 0,
                'companies' => 0,
            ];
        }

        $drivers = $this->getAvailableDrivers()->count();
        $vehicles = $this->getAvailableVehicles()->count();
        $companies = collect()
            ->concat($this->getAvailableDrivers()->pluck('company.name'))
            ->concat($this->getAvailableVehicles()->pluck('company.name'))
            ->unique()
            ->filter()
            ->count();

        return [
            'drivers' => $drivers,
            'vehicles' => $vehicles,
            'total' => $drivers + $vehicles,
            'companies' => $companies,
        ];
    }

    public function getTableRecordsQuery(): EloquentCollection
    {
        $startDate = $this->startDate ?? now()->startOfDay();
        $endDate = $this->endDate ?? now()->endOfDay();

        // Get available drivers
        $availableDrivers = Driver::query()
            ->with('company')
            ->where('is_active', true)
            ->where('is_available', true)
            ->whereDoesntHave('trips', function ($query) use ($startDate, $endDate) {
                $query->where(function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('start_time', [$startDate, $endDate])
                      ->orWhereBetween('end_time', [$startDate, $endDate])
                      ->orWhere(function ($q2) use ($startDate, $endDate) {
                          $q2->where('start_time', '<=', $startDate)
                             ->where('end_time', '>=', $endDate);
                      });
                })
                ->whereIn('status', ['scheduled', 'in_progress']);
            })
            ->get()
            ->map(function ($driver) {
                return [
                    'key' => 'driver_' . $driver->id,
                    'id' => 'driver_' . $driver->id,
                    'type' => 'Driver',
                    'name' => $driver->name,
                    'company_name' => $driver->company->name ?? 'N/A',
                    'contact_info' => $driver->email . ' | ' . $driver->phone,
                    'is_available' => $driver->is_available,
                    'details' => 'License: ' . $driver->license_number . ' (Expires: ' . $driver->license_expiry->format('Y-m-d') . ')',
                ];
            });

        // Get available vehicles
        $availableVehicles = Vehicle::query()
            ->with('company')
            ->where('is_active', true)
            ->where('is_available', true)
            ->whereDoesntHave('trips', function ($query) use ($startDate, $endDate) {
                $query->where(function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('start_time', [$startDate, $endDate])
                      ->orWhereBetween('end_time', [$startDate, $endDate])
                      ->orWhere(function ($q2) use ($startDate, $endDate) {
                          $q2->where('start_time', '<=', $startDate)
                             ->where('end_time', '>=', $endDate);
                      });
                })
                ->whereIn('status', ['scheduled', 'in_progress']);
            })
            ->get()
            ->map(function ($vehicle) {
                return [
                    'key' => 'vehicle_' . $vehicle->id,
                    'id' => 'vehicle_' . $vehicle->id,
                    'type' => 'Vehicle',
                    'name' => $vehicle->make . ' ' . $vehicle->model . ' (' . $vehicle->year . ')',
                    'company_name' => $vehicle->company->name ?? 'N/A',
                    'contact_info' => $vehicle->license_plate,
                    'is_available' => $vehicle->is_available,
                    'details' => 'Capacity: ' . $vehicle->capacity . ' | Fuel: ' . ucfirst($vehicle->fuel_type),
                ];
            });

        // Combine and return as collection
        return $availableDrivers->concat($availableVehicles);
    }

    public function getAvailableDrivers(): EloquentCollection
    {
        if (!$this->startDate || !$this->endDate) {
            return collect();
        }

        return Driver::query()
            ->with('company')
            ->where('is_active', true)
            ->where('is_available', true)
            ->whereDoesntHave('trips', function ($query) {
                $query->where(function ($q) {
                    $q->where('start_time', '<=', $this->endDate)
                      ->where('end_time', '>=', $this->startDate);
                });
            })
            ->get();
    }

    public function getAvailableVehicles(): EloquentCollection
    {
        if (!$this->startDate || !$this->endDate) {
            return collect();
        }

        return Vehicle::query()
            ->with('company')
            ->where('is_active', true)
            ->where('is_available', true)
            ->whereDoesntHave('trips', function ($query) {
                $query->where(function ($q) {
                    $q->where('start_time', '<=', $this->endDate)
                      ->where('end_time', '>=', $this->startDate);
                });
            })
            ->get();
    }

    protected function getFooterWidgets(): array
    {
        return [
            AvailableResourcesStats::class,
            AvailableResourcesTable::class,
        ];
    }
}
