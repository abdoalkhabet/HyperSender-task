<?php

namespace App\Filament\Resources\Drivers\Tables;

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
use Carbon\Carbon;

class DriversTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('company.name')
                    ->label('Company')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info'),

                TextColumn::make('email')
                    ->searchable()
                    ->copyable()
                    ->icon('heroicon-m-envelope')
                    ->toggleable(),

                TextColumn::make('phone')
                    ->searchable()
                    ->icon('heroicon-m-phone')
                    ->toggleable(),

                TextColumn::make('license_number')
                    ->label('License')
                    ->searchable()
                    ->copyable()
                    ->badge()
                    ->color('gray'),

                TextColumn::make('license_expiry')
                    ->label('License Expiry')
                    ->date('d/m/Y')
                    ->sortable()
                    ->color(fn ($record) =>
                        Carbon::parse($record->license_expiry)->isPast() ? 'danger' :
                        (Carbon::parse($record->license_expiry)->diffInDays() < 30 ? 'warning' : 'success')
                    )
                    ->badge(),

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
                    ->label('Joined')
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

                SelectFilter::make('license_status')
                    ->label('License Status')
                    ->options([
                        'valid' => 'Valid License',
                        'expiring_soon' => 'Expiring Soon (30 days)',
                        'expired' => 'Expired License',
                    ])
                    ->query(function (Builder $query, array $data) {
                        $value = $data['value'];
                        if ($value === 'valid') {
                            return $query->where('license_expiry', '>', Carbon::now()->addDays(30));
                        } elseif ($value === 'expiring_soon') {
                            return $query->whereBetween('license_expiry', [Carbon::now(), Carbon::now()->addDays(30)]);
                        } elseif ($value === 'expired') {
                            return $query->where('license_expiry', '<', Carbon::now());
                        }
                        return $query;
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
