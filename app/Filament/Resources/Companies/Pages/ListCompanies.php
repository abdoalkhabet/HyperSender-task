<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Models\Company;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCompanies extends ListRecords
{
    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->icon('heroicon-m-plus')
                ->label('New Company'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All Companies')
                ->badge(Company::count()),

            'active' => Tab::make('Active')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', true))
                ->badge(Company::where('is_active', true)->count())
                ->badgeColor('success'),

            'inactive' => Tab::make('Inactive')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false))
                ->badge(Company::where('is_active', false)->count())
                ->badgeColor('danger'),

            'with_drivers' => Tab::make('With Drivers')
                ->modifyQueryUsing(fn (Builder $query) => $query->has('drivers'))
                ->badge(Company::has('drivers')->count())
                ->badgeColor('info'),

            'with_vehicles' => Tab::make('With Vehicles')
                ->modifyQueryUsing(fn (Builder $query) => $query->has('vehicles'))
                ->badge(Company::has('vehicles')->count())
                ->badgeColor('warning'),
        ];
    }
}
