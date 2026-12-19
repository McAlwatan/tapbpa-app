<?php

namespace App\Filament\Member\Resources\BoxerResource\Pages;

use App\Filament\Member\Resources\BoxerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBoxers extends ListRecords
{
    protected static string $resource = BoxerResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
