<?php

namespace App\Filament\Resources\RemittanceResource\Pages;

use App\Filament\Resources\RemittanceResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRemittance extends CreateRecord
{
    protected static string $resource = RemittanceResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['recorded_by'] = auth()->id();

        return $data;
    }
}
