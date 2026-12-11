<?php

namespace App\Filament\Auth;

use App\Support\Phone;
use Filament\Auth\Pages\Login;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

class PhoneLogin extends Login
{
    // The form field keeps the key "email" so Filament's error messages still attach to it.
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Namba ya simu')
            ->placeholder('0712 345 678')
            ->tel()
            ->required()
            ->autocomplete('tel')
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'phone' => Phone::normalize($data['email']),
            'password' => $data['password'],
            'is_active' => true,
        ];
    }
}
