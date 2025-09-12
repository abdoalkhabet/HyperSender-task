<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\ActiveTripsTable;
use App\Filament\Widgets\TripsChart;
use Filament\Navigation\NavigationGroup;
use App\Models\Trip;
use App\Models\Driver;
use App\Models\Vehicle;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession as AuthenticateSessionAlias;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('/admin')
            ->login()
            ->colors([
                'primary' => match(session('theme', request('theme', 'orange'))) {
                    'blue' => Color::Blue,
                    'green' => Color::Emerald,
                    'orange' => Color::Orange,
                    'red' => Color::Red,
                    'purple' => Color::Purple,
                    default => Color::Orange
                },
                'secondary' => Color::Gray,
                'success' => Color::Green,
                'warning' => Color::Amber,
                'danger' => Color::Red,
            ])
            ->font('Inter')
            ->brandName('HyperSender Transport')
            ->darkMode(true)
            ->topNavigation()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                StatsOverview::class,
                ActiveTripsTable::class,
                TripsChart::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSessionAlias::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->navigationGroups([
                NavigationGroup::make('Transportation Management')
                    ->icon('heroicon-o-truck')
                    ->collapsed(false),
                NavigationGroup::make('Reports & Analytics')
                    ->icon('heroicon-o-chart-bar')
                    ->collapsed(true),
            ])
            ->renderHook(
                'panels::user-menu.before',
                fn () => view('filament.components.stats-badges')->render()
            )
            ->renderHook(
                'panels::topbar.end',
                fn () => view('filament.components.theme-switcher')
            )->renderHook(
                'panels::styles.after',
                fn () => '<style>
                    * { font-size: .9rem !important; }

                    .fi-topbar {
                        height: 7.5rem !important;
                        padding: 0.5rem 3rem !important;
                    }

                    .fi-nav-item {
                        font-size: 0.8rem !important;
                        padding: 0.5rem 0.75rem !important;
                    }

                      .debug-info {
                        position: fixed;
                        top: 10px;
                        right: 10px;
                        background: rgba(0,0,0,0.8);
                        color: white;
                        padding: 10px;
                        border-radius: 5px;
                        font-size: 12px;
                        z-index: 9999;
                    }
                </style>'
            );;
    }
}
