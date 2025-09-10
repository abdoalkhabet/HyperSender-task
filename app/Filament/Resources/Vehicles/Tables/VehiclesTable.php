<?php

namespace App\Filament\Resources\Vehicles\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

class VehiclesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('license_plate')
                    ->label('License Plate')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('company.name')
                    ->label('Company')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info'),

                TextColumn::make('full_name')
                    ->label('Vehicle')
                    ->getStateUsing(fn ($record) => "{$record->year} {$record->make} {$record->model}")
                    ->searchable(['make', 'model', 'year'])
                    ->sortable(),

                TextColumn::make('capacity')
                    ->label('Capacity')
                    ->sortable()
                    ->suffix(' passengers')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('fuel_type')
                    ->label('Fuel Type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'gasoline' => 'warning',
                        'diesel' => 'info',
                        'electric' => 'success',
                        'hybrid' => 'primary',
                        default => 'gray',
                    }),

                TextColumn::make('trips_count')
                    ->counts('trips')
                    ->label('Total Trips')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                TextColumn::make('active_trips_count')
                    ->counts(['trips' => fn (Builder $query) => $query->whereIn('status', ['scheduled', 'in_progress'])])
                    ->label('Active Trips')
                    ->badge()
                    ->color('success')
                    ->sortable(),

                TextColumn::make('drivers_count')
                    ->counts('drivers')
                    ->label('Assigned Drivers')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                IconColumn::make('is_available')
                    ->label('Available')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-clock')
                    ->trueColor('success')
                    ->falseColor('warning'),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                TextColumn::make('created_at')
                    ->label('Added')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('company_id')
                    ->label('Company')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('fuel_type')
                    ->label('Fuel Type')
                    ->options([
                        'gasoline' => 'Gasoline',
                        'diesel' => 'Diesel',
                        'electric' => 'Electric',
                        'hybrid' => 'Hybrid',
                    ]),

                SelectFilter::make('make')
                    ->label('Make')
                    ->options(function () {
                        return \App\Models\Vehicle::distinct()
                            ->pluck('make', 'make')
                            ->toArray();
                    })
                    ->searchable(),

                SelectFilter::make('capacity_range')
                    ->label('Capacity Range')
                    ->options([
                        'small' => 'Small (1-6 passengers)',
                        'medium' => 'Medium (7-15 passengers)',
                        'large' => 'Large (16+ passengers)',
                    ])
                    ->query(function (Builder $query, array $data) {
                        $value = $data['value'];
                        if ($value === 'small') {
                            return $query->where('capacity', '<=', 6);
                        } elseif ($value === 'medium') {
                            return $query->whereBetween('capacity', [7, 15]);
                        } elseif ($value === 'large') {
                            return $query->where('capacity', '>=', 16);
                        }
                        return $query;
                    }),

                TernaryFilter::make('is_available')
                    ->label('Availability')
                    ->boolean()
                    ->trueLabel('Available only')
                    ->falseLabel('Unavailable only'),

                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->boolean()
                    ->trueLabel('Active only')
                    ->falseLabel('Inactive only'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->requiresConfirmation(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->requiresConfirmation(),

                    BulkAction::make('make_available')
                        ->label('Make Available')
                        ->icon('heroicon-m-check')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['is_available' => true]))
                        ->requiresConfirmation(),

                    BulkAction::make('make_unavailable')
                        ->label('Make Unavailable')
                        ->icon('heroicon-m-clock')
                        ->color('warning')
                        ->action(fn ($records) => $records->each->update(['is_available' => false]))
                        ->requiresConfirmation(),

                    BulkAction::make('activate')
                        ->label('Activate')
                        ->icon('heroicon-m-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['is_active' => true]))
                        ->requiresConfirmation(),

                    BulkAction::make('deactivate')
                        ->label('Deactivate')
                        ->icon('heroicon-m-x-circle')
                        ->color('danger')
                        ->action(fn ($records) => $records->each->update(['is_active' => false]))
                        ->requiresConfirmation(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->paginated([10, 25, 50, 100]);
    }
}
