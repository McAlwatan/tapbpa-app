<?php

namespace App\Filament\Member\Resources\BoxerTripResource\Pages;

use App\Filament\Member\Resources\BoxerTripResource;
use App\Models\BoxerTrip;
use Filament\Resources\Pages\CreateRecord;

class CreateBoxerTrip extends CreateRecord
{
    protected static string $resource = BoxerTripResource::class;

    protected function handleRecordCreation(array $data): BoxerTrip
    {
        $t = new BoxerTrip($data);
        $t->user_id = auth()->id();
        $t->status = 'draft';
        $t->save();

        return $t;
    }
}
