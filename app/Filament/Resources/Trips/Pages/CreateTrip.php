<?php

namespace App\Filament\Resources\Trips\Pages;

use App\Filament\Resources\Trips\TripResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTrip extends CreateRecord
{
    protected static string $resource = TripResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Trip created successfully!';
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Auto-calculate end time if not provided
        if (!empty($data['start_time']) && !empty($data['estimated_duration']) && empty($data['end_time'])) {
            $data['end_time'] = \Carbon\Carbon::parse($data['start_time'])
                ->addMinutes($data['estimated_duration'])
                ->format('Y-m-d H:i:s');
        }

        return $data;
    }
}
