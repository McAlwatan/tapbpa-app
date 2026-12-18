<?php

namespace App\Filament\Member\Resources\PromotionOrganisationResource\Pages;

use App\Filament\Member\Resources\PromotionOrganisationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPromotionOrganisations extends ListRecords
{
    protected static string $resource = PromotionOrganisationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
