<?php

namespace App\Filament\Member\Resources\FightNightResource\Pages;

use App\Filament\Member\Resources\FightNightResource;
use App\Models\FightNight;
use Filament\Resources\Pages\CreateRecord;

class CreateFightNight extends CreateRecord
{
    protected static string $resource = FightNightResource::class;

    protected function handleRecordCreation(array $data): FightNight
    {
        $fn = new FightNight($data);
        $fn->user_id = auth()->id();
        $fn->status = 'draft';
        $fn->save();

        return $fn;
    }
}
