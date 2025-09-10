<?php

namespace App\Filament\Widgets;

use App\Models\Trip;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions\Action;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ActiveTripsTable extends TableWidget
{
    protected int | string | array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public function table(Table $table): Table
    {
        return $table
            ->query(Trip::query()->active()->with(['company', 'driver', 'vehicle']))
            ->defaultSort('start_time', 'asc')
            ->columns([
                Tables\Columns\TextColumn::make('company.name')
                    ->label('Company')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('origin')
                    ->label('Route')
                    ->formatStateUsing(fn ($record) => "{$record->origin} → {$record->destination}")
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('driver.name')
                    ->label('Driver')
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('vehicle.license_plate')
                    ->label('Vehicle')
                    ->badge()
                    ->color('warning'),

                Tables\Columns\TextColumn::make('start_time')
                    ->label('Start Time')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'scheduled' => 'info',
                        'in_progress' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->actions([
                Action::make('view')
                    ->label('View')
                    ->icon('heroicon-m-eye')
                    ->url(fn (Trip $record): string => "/admin/trips/{$record->id}/edit"),
            ])
            ->paginated([5, 10, 25]);
    }

    protected function getTableHeading(): string
    {
        return 'Active Trips';
    }
}
