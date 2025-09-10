<?php

namespace App\Filament\Widgets;

use App\Models\Trip;
use App\Models\Driver;
use App\Models\Company;
use App\Models\Vehicle;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;

class StatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Total Companies', Company::count())
                ->description('Active: ' . Company::where('is_active', true)->count())
                ->descriptionIcon('heroicon-m-building-office')
                ->color('info')
                ->chart([7, 2, 10, 3, 15, 4, 17]),

            Stat::make('Total Drivers', Driver::count())
                ->description('Available: ' . Driver::where('is_available', true)->where('is_active', true)->count())
                ->descriptionIcon('heroicon-m-user-group')
                ->color('success')
                ->chart([15, 4, 10, 2, 12, 4, 12]),

            Stat::make('Total Vehicles', Vehicle::count())
                ->description('Available: ' . Vehicle::where('is_available', true)->where('is_active', true)->count())
                ->descriptionIcon('heroicon-m-truck')
                ->color('warning')
                ->chart([3, 8, 15, 12, 14, 7, 9]),

            Stat::make('Active Trips', Trip::active()->count())
                ->description('Completed this month: ' . Trip::thisMonth()->completed()->count())
                ->descriptionIcon('heroicon-m-map-pin')
                ->color('primary')
                ->chart([2, 5, 3, 8, 4, 9, 6]),
        ];
    }
}
