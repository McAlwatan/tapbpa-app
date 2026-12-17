<?php

namespace App\Filament\Resources;

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Filament\Resources\MemberApplicationResource\Pages\ListMemberApplications;
use App\Filament\Resources\MemberApplicationResource\Pages\ViewMemberApplication;
use App\Models\MemberProfile;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Office review queue for promoter and agent membership applications (M5). */
class MemberApplicationResource extends Resource
{
    protected static ?string $model = MemberProfile::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?int $navigationSort = 10;

    public static function getNavigationLabel(): string
    {
        return __('portal.review.nav');
    }

    public static function getModelLabel(): string
    {
        return __('portal.review.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('portal.review.nav');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = MemberProfile::where('status', MemberStatus::Submitted)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->role->canViewApplications() ?? false;
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user', 'reviewer']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label(__('portal.review.applicant'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.phone')
                    ->label(__('portal.phone'))
                    ->searchable(),
                TextColumn::make('user.role')
                    ->label(__('portal.review.type'))
                    ->badge()
                    ->formatStateUsing(fn (?Role $state): string => $state?->label() ?? '-'),
                TextColumn::make('region')
                    ->label(__('portal.onboarding.region'))
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('brela_number')
                    ->label(__('portal.onboarding.brela'))
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('status')
                    ->label(__('portal.review.status'))
                    ->badge()
                    ->color(fn (MemberStatus $state): string => match ($state) {
                        MemberStatus::Submitted => 'warning',
                        MemberStatus::NeedsCorrection => 'warning',
                        MemberStatus::Approved, MemberStatus::Active => 'success',
                        MemberStatus::Rejected => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (MemberStatus $state): string => $state->label())
                    ->sortable(),
                TextColumn::make('submitted_at')
                    ->label(__('portal.review.submitted_at'))
                    ->dateTime('d M Y, H:i')
                    ->timezone('Africa/Dar_es_Salaam')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('portal.review.status'))
                    ->options(collect(MemberStatus::cases())
                        ->mapWithKeys(fn (MemberStatus $s) => [$s->value => $s->label()])
                        ->all()),
                SelectFilter::make('type')
                    ->label(__('portal.review.type'))
                    ->options([
                        Role::Promoter->value => Role::Promoter->label(),
                        Role::Agent->value => Role::Agent->label(),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('user', fn (Builder $u) => $u->where('role', $data['value']))
                        : $query),
            ])
            ->defaultSort('submitted_at', 'desc')
            ->recordUrl(fn (MemberProfile $record): string => static::getUrl('view', ['record' => $record]))
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMemberApplications::route('/'),
            'view' => ViewMemberApplication::route('/{record}'),
        ];
    }
}
