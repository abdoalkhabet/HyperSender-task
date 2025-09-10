<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCompany extends CreateRecord
{
    protected static string $resource = CompanyResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Company created successfully!';
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Auto-generate email if not provided
        if (empty($data['email']) && !empty($data['name'])) {
            $data['email'] = strtolower(str_replace(' ', '', $data['name'])) . '@company.com';
        }

        return $data;
    }
}
