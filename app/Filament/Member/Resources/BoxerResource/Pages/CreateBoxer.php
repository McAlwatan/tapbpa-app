<?php

namespace App\Filament\Member\Resources\BoxerResource\Pages;

use App\Filament\Member\Resources\BoxerResource;
use App\Models\Boxer;
use Filament\Resources\Pages\CreateRecord;

class CreateBoxer extends CreateRecord
{
    protected static string $resource = BoxerResource::class;

    protected function handleRecordCreation(array $data): Boxer
    {
        $b = new Boxer($data);
        $b->user_id = auth()->id();
        $b->save();

        return $b;
    }
}
