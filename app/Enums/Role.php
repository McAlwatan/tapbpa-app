<?php

namespace App\Enums;

enum Role: string
{
    case Mwenyekiti = 'mwenyekiti';
    case Katibu = 'katibu';
    case MwekaHazina = 'mweka_hazina';
    case Promoter = 'promoter';
    case Agent = 'agent';

    public function isOffice(): bool
    {
        return in_array($this, [self::Mwenyekiti, self::Katibu, self::MwekaHazina], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Mwenyekiti => 'Mwenyekiti',
            self::Katibu => 'Katibu',
            self::MwekaHazina => 'Mweka Hazina',
            self::Promoter => 'Promota',
            self::Agent => 'Wakala',
        };
    }
}
