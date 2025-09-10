<?php

namespace App\Filament\Resources\Vehicles\Pages;

use App\Filament\Resources\Vehicles\VehicleResource;
use App\Models\Vehicle;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListVehicles extends ListRecords
{
    protected static string $resource = VehicleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('New Vehicle'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All Vehicles')
                ->badge(Vehicle::count()),

            'available' => Tab::make('Available')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_available', true)->where('is_active', true))
                ->badge(Vehicle::where('is_available', true)->where('is_active', true)->count())
                ->badgeColor('success'),

            'busy' => Tab::make('Busy')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_available', false)->where('is_active', true))
                ->badge(Vehicle::where('is_available', false)->where('is_active', true)->count())
                ->badgeColor('warning'),

            'inactive' => Tab::make('Inactive')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false))
                ->badge(Vehicle::where('is_active', false)->count())
                ->badgeColor('danger'),

            'small' => Tab::make('Small Vehicles')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('capacity', '<=', 6))
                ->badge(Vehicle::where('capacity', '<=', 6)->count())
                ->badgeColor('info'),

            'large' => Tab::make('Large Vehicles')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('capacity', '>=', 16))
                ->badge(Vehicle::where('capacity', '>=', 16)->count())
                ->badgeColor('primary'),
        ];
    }
}
