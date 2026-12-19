<?php

namespace App\Filament\Member\Resources\BoxerTripResource\Pages;

use App\Filament\Member\Resources\BoxerTripResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBoxerTrips extends ListRecords
{
    protected static string $resource = BoxerTripResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
