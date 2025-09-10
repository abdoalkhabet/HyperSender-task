<?php

namespace App\Filament\Resources\Trips\Tables;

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
use App\Models\Trip;
use Carbon\Carbon;

class TripsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company.name')
                    ->label('Company')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info'),

                TextColumn::make('origin')
                    ->label('Route')
                    ->searchable()
                    ->formatStateUsing(fn ($record) => "{$record->origin} → {$record->destination}")
                    ->weight('bold')
                    ->wrap(),

                TextColumn::make('driver.name')
                    ->label('Driver')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('success'),

                TextColumn::make('vehicle.license_plate')
                    ->label('Vehicle')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn ($record) => "{$record->vehicle?->license_plate} ({$record->vehicle?->make})")
                    ->badge()
                    ->color('warning'),

                TextColumn::make('start_time')
                    ->label('Start Time')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->color(fn ($record) =>
                        $record->start_time->isPast() && $record->status === Trip::STATUS_SCHEDULED ? 'danger' : 'gray'
                    ),

                TextColumn::make('end_time')
                    ->label('End Time')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('duration_in_hours')
                    ->label('Duration')
                    ->formatStateUsing(fn ($record) => $record->duration_in_hours . 'h')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('distance')
                    ->label('Distance')
                    ->formatStateUsing(fn ($state) => $state ? $state . ' km' : '-')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Trip::STATUS_SCHEDULED => 'info',
                        Trip::STATUS_IN_PROGRESS => 'warning',
                        Trip::STATUS_COMPLETED => 'success',
                        Trip::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Trip::STATUS_SCHEDULED => 'Scheduled',
                        Trip::STATUS_IN_PROGRESS => 'In Progress',
                        Trip::STATUS_COMPLETED => 'Completed',
                        Trip::STATUS_CANCELLED => 'Cancelled',
                        default => $state,
                    }),

                IconColumn::make('is_overdue')
                    ->label('Overdue')
                    ->boolean()
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Created')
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

                SelectFilter::make('driver_id')
                    ->label('Driver')
                    ->relationship('driver', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        Trip::STATUS_SCHEDULED => 'Scheduled',
                        Trip::STATUS_IN_PROGRESS => 'In Progress',
                        Trip::STATUS_COMPLETED => 'Completed',
                        Trip::STATUS_CANCELLED => 'Cancelled',
                    ]),

                SelectFilter::make('time_period')
                    ->label('Time Period')
                    ->options([
                        'today' => 'Today',
                        'tomorrow' => 'Tomorrow',
                        'this_week' => 'This Week',
                        'this_month' => 'This Month',
                        'overdue' => 'Overdue',
                    ])
                    ->query(function (Builder $query, array $data) {
                        $value = $data['value'];
                        $now = Carbon::now();

                        return match ($value) {
                            'today' => $query->whereDate('start_time', $now->toDateString()),
                            'tomorrow' => $query->whereDate('start_time', $now->addDay()->toDateString()),
                            'this_week' => $query->whereBetween('start_time', [
                                $now->startOfWeek(),
                                $now->endOfWeek()
                            ]),
                            'this_month' => $query->whereBetween('start_time', [
                                $now->startOfMonth(),
                                $now->endOfMonth()
                            ]),
                            'overdue' => $query->where('start_time', '<', $now)
                                ->where('status', Trip::STATUS_SCHEDULED),
                            default => $query,
                        };
                    }),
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

                    BulkAction::make('mark_in_progress')
                        ->label('Mark In Progress')
                        ->icon('heroicon-m-play')
                        ->color('warning')
                        ->action(fn ($records) => $records->each->update(['status' => Trip::STATUS_IN_PROGRESS]))
                        ->requiresConfirmation(),

                    BulkAction::make('mark_completed')
                        ->label('Mark Completed')
                        ->icon('heroicon-m-check')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => Trip::STATUS_COMPLETED]))
                        ->requiresConfirmation(),

                    BulkAction::make('cancel')
                        ->label('Cancel Trips')
                        ->icon('heroicon-m-x-mark')
                        ->color('danger')
                        ->action(fn ($records) => $records->each->update(['status' => Trip::STATUS_CANCELLED]))
                        ->requiresConfirmation(),
                ]),
            ])
            ->defaultSort('start_time', 'desc')
            ->striped()
            ->paginated([10, 25, 50, 100]);
    }
}
