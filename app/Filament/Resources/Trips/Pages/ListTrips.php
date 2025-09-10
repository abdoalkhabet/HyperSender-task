<?php

namespace App\Filament\Resources\Trips\Pages;

use App\Filament\Resources\Trips\TripResource;
use App\Models\Trip;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class ListTrips extends ListRecords
{
    protected static string $resource = TripResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('New Trip'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All Trips')
                ->badge(Trip::count()),

            'scheduled' => Tab::make('Scheduled')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Trip::STATUS_SCHEDULED))
                ->badge(Trip::where('status', Trip::STATUS_SCHEDULED)->count())
                ->badgeColor('info'),

            'in_progress' => Tab::make('In Progress')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Trip::STATUS_IN_PROGRESS))
                ->badge(Trip::where('status', Trip::STATUS_IN_PROGRESS)->count())
                ->badgeColor('warning'),

            'completed' => Tab::make('Completed')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Trip::STATUS_COMPLETED))
                ->badge(Trip::where('status', Trip::STATUS_COMPLETED)->count())
                ->badgeColor('success'),

            'today' => Tab::make('Today')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('start_time', Carbon::today()))
                ->badge(Trip::whereDate('start_time', Carbon::today())->count())
                ->badgeColor('primary'),

            'overdue' => Tab::make('Overdue')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('start_time', '<', Carbon::now())->where('status', Trip::STATUS_SCHEDULED))
                ->badge(Trip::where('start_time', '<', Carbon::now())->where('status', Trip::STATUS_SCHEDULED)->count())
                ->badgeColor('danger'),
        ];
    }
}
