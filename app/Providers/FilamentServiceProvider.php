<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use App\Models\Trip;
use App\Models\Driver;
use App\Models\Vehicle;

class FilamentServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    // public function boot(): void
    // {
    //     Filament::serving(function () {
    //         Filament::registerTopNavigationItems([
    //             NavigationItem::make()
    //                 ->label('<span class="text-green-600">Active Trips: ' . Trip::active()->count() . '</span>')
    //                 ->icon('heroicon-o-bolt')
    //                 ->url('#')
    //                 ,

    //             NavigationItem::make()
    //                 ->label('<span class="text-blue-600">Available Drivers: ' . Driver::available()->count() . '</span>')
    //                 ->icon('heroicon-o-users')
    //                 ->url('#')
    //                 ,

    //             NavigationItem::make()
    //                 ->label('<span class="text-yellow-600">Available Vehicles: ' . Vehicle::available()->count() . '</span>')
    //                 ->icon('heroicon-o-truck')
    //                 ->url('#'),

    //         ]);
    //     });

    // }
}
