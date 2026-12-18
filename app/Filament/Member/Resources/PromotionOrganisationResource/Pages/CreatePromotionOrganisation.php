<?php

namespace App\Filament\Member\Resources\PromotionOrganisationResource\Pages;

use App\Filament\Member\Resources\PromotionOrganisationResource;
use App\Models\PromotionOrganisation;
use Filament\Resources\Pages\CreateRecord;

class CreatePromotionOrganisation extends CreateRecord
{
    protected static string $resource = PromotionOrganisationResource::class;

    protected function handleRecordCreation(array $data): PromotionOrganisation
    {
        $org = new PromotionOrganisation($data);
        $org->user_id = auth()->id();
        $org->status = 'pending';
        $org->save();

        return $org;
    }
}
