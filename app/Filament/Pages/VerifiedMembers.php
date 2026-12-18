<?php

namespace App\Filament\Pages;

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\MemberProfile;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * LST-01 / PUB-09 / BR-15: Internal-only Verified Members Directory.
 * Visible to all signed-in officials and active members (names, role, approved organisations, region, status ONLY — never phone numbers or amounts).
 */
class VerifiedMembers extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-check-badge';

    protected static ?int $navigationSort = 25;

    protected string $view = 'filament.pages.verified-members';

    public static function getNavigationLabel(): string
    {
        return app()->getLocale() === 'en' ? 'Verified Members' : 'Wanachama Waliothibitishwa';
    }

    public function getTitle(): string
    {
        return static::getNavigationLabel();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                MemberProfile::query()
                    ->with(['user:id,name,role', 'user.promotionOrganisations' => fn ($q) => $q->where('status', 'approved')])
                    ->whereIn('status', [MemberStatus::Active->value, MemberStatus::Approved->value])
                    ->whereHas('user', fn (Builder $q) => $q->whereIn('role', [Role::Promoter->value, Role::Agent->value]))
            )
            ->columns([
                TextColumn::make('user.name')
                    ->label(app()->getLocale() === 'en' ? 'Member Name' : 'Jina la Mwanachama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.role')
                    ->label(app()->getLocale() === 'en' ? 'Category' : 'Aina')
                    ->formatStateUsing(fn ($state) => $state instanceof Role ? $state->label() : (string) $state)
                    ->badge()
                    ->color('info'),
                TextColumn::make('organisations')
                    ->label(app()->getLocale() === 'en' ? 'Approved Organisations' : 'Kampuni Zilizoidhinishwa')
                    ->state(function (MemberProfile $record): string {
                        $names = $record->user?->promotionOrganisations?->pluck('name')->all() ?? [];

                        return count($names) > 0 ? implode(', ', $names) : '—';
                    })
                    ->wrap(),
                TextColumn::make('region')
                    ->label(app()->getLocale() === 'en' ? 'Region' : 'Mkoa')
                    ->placeholder('Tanzania')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(app()->getLocale() === 'en' ? 'Status' : 'Hali')
                    ->formatStateUsing(fn ($state) => $state instanceof MemberStatus ? ucfirst($state->value) : ucfirst((string) $state))
                    ->badge()
                    ->color('success'),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label(app()->getLocale() === 'en' ? 'Category' : 'Aina')
                    ->options([
                        Role::Promoter->value => 'Promota',
                        Role::Agent->value => 'Wakala',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'])
                        ? $query->whereHas('user', fn (Builder $q) => $q->where('role', $data['value']))
                        : $query),
            ])
            ->defaultSort('approved_at', 'desc');
    }
}
