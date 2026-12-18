<?php

namespace App\Filament\Member\Resources\FightNightResource\Pages;

use App\Filament\Member\Resources\FightNightResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFightNights extends ListRecords
{
    protected static string $resource = FightNightResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
