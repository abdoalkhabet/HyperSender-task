<?php

namespace App\Filament\Resources\Drivers\Pages;

use App\Filament\Resources\Drivers\DriverResource;
use App\Models\Driver;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class ListDrivers extends ListRecords
{
    protected static string $resource = DriverResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('New Driver'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All Drivers')
                ->badge(Driver::count()),

            'available' => Tab::make('Available')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_available', true)->where('is_active', true))
                ->badge(Driver::where('is_available', true)->where('is_active', true)->count())
                ->badgeColor('success'),

            'busy' => Tab::make('Busy')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_available', false)->where('is_active', true))
                ->badge(Driver::where('is_available', false)->where('is_active', true)->count())
                ->badgeColor('warning'),

            'inactive' => Tab::make('Inactive')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false))
                ->badge(Driver::where('is_active', false)->count())
                ->badgeColor('danger'),

            'license_expiring' => Tab::make('License Expiring')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('license_expiry', '<=', Carbon::now()->addDays(30)))
                ->badge(Driver::where('license_expiry', '<=', Carbon::now()->addDays(30))->count())
                ->badgeColor('warning'),
        ];
    }
}
