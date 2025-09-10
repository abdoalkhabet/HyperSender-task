<?php

namespace App\Filament\Resources\Companies\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

class CompaniesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn ($record) => $record->email),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Email copied!')
                    ->icon('heroicon-m-envelope')
                    ->toggleable(),

                TextColumn::make('phone')
                    ->searchable()
                    ->icon('heroicon-m-phone')
                    ->toggleable(),

                TextColumn::make('drivers_count')
                    ->counts('drivers')
                    ->label('Drivers')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                TextColumn::make('vehicles_count')
                    ->counts('vehicles')
                    ->label('Vehicles')
                    ->badge()
                    ->color('warning')
                    ->sortable(),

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

                IconColumn::make('is_active')
                    ->label('Status')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->boolean()
                    ->trueLabel('Active only')
                    ->falseLabel('Inactive only')
                    ->native(false),

                SelectFilter::make('has_drivers')
                    ->label('Driver Status')
                    ->options([
                        'with_drivers' => 'Has Drivers',
                        'without_drivers' => 'No Drivers',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if ($data['value'] === 'with_drivers') {
                            return $query->has('drivers');
                        } elseif ($data['value'] === 'without_drivers') {
                            return $query->doesntHave('drivers');
                        }
                        return $query;
                    }),

                SelectFilter::make('has_vehicles')
                    ->label('Vehicle Status')
                    ->options([
                        'with_vehicles' => 'Has Vehicles',
                        'without_vehicles' => 'No Vehicles',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if ($data['value'] === 'with_vehicles') {
                            return $query->has('vehicles');
                        } elseif ($data['value'] === 'without_vehicles') {
                            return $query->doesntHave('vehicles');
                        }
                        return $query;
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalHeading('Delete Company')
                    ->modalDescription('Are you sure you want to delete this company? This will also delete all associated drivers, vehicles, and trips.')
                    ->modalSubmitActionLabel('Yes, delete it'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->requiresConfirmation(),

                    BulkAction::make('activate')
                        ->label('Activate Selected')
                        ->icon('heroicon-m-check')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['is_active' => true]))
                        ->requiresConfirmation()
                        ->modalHeading('Activate Companies')
                        ->modalDescription('Are you sure you want to activate the selected companies?')
                        ->modalSubmitActionLabel('Yes, activate them'),

                    BulkAction::make('deactivate')
                        ->label('Deactivate Selected')
                        ->icon('heroicon-m-x-mark')
                        ->color('danger')
                        ->action(fn ($records) => $records->each->update(['is_active' => false]))
                        ->requiresConfirmation()
                        ->modalHeading('Deactivate Companies')
                        ->modalDescription('Are you sure you want to deactivate the selected companies?')
                        ->modalSubmitActionLabel('Yes, deactivate them'),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->paginated([10, 25, 50, 100]);
    }
}
