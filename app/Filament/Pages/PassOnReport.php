<?php

namespace App\Filament\Pages;

use App\Models\Remittance;
use BackedEnum;
use Filament\Pages\Page;

/** M11 (REM) & M14 (LST-04): Live BMT & Boxers' Association Pass-On Report + CSV/Excel Exports. */
class PassOnReport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?int $navigationSort = 19;

    protected string $view = 'filament.pages.pass-on-report';

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Pass-On & Finance Reports' : 'Ripoti za Fedha na BMT';
    }

    public function getTitle(): string
    {
        return static::getNavigationLabel();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->role->canViewPayments() ?? false;
    }

    public function getSummary(): array
    {
        return Remittance::summaryByReceiver(app()->getLocale() === 'en');
    }
}
