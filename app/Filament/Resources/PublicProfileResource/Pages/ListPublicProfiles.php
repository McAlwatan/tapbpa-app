<?php

namespace App\Filament\Resources\PublicProfileResource\Pages;

use App\Filament\Resources\PublicProfileResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPublicProfiles extends ListRecords
{
    protected static string $resource = PublicProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
