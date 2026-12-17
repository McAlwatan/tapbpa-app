<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityLogResource\Pages\ListActivityLogs;
use App\Models\ActivityLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Lang;

/** Read-only list of what happened in the system. Nobody can edit or delete entries from here. */
class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 90;

    public static function getNavigationLabel(): string
    {
        return __('portal.audit.nav');
    }

    public static function getModelLabel(): string
    {
        return __('portal.audit.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('portal.audit.nav');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->role->canViewAuditLog() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        $actionLabel = fn (string $key): string => Lang::has('portal.audit.actions.' . $key)
            ? __('portal.audit.actions.' . $key)
            : $key;

        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('portal.audit.when'))
                    ->dateTime('d M Y, H:i')
                    ->timezone('Africa/Dar_es_Salaam')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label(__('portal.audit.who'))
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('action')
                    ->label(__('portal.audit.what'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $actionLabel($state))
                    ->sortable(),
                TextColumn::make('properties.phone')
                    ->label(__('portal.audit.phone'))
                    ->placeholder('-'),
                TextColumn::make('description')
                    ->label(__('portal.audit.details'))
                    ->wrap()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ip_address')
                    ->label('IP')
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->label(__('portal.audit.what'))
                    ->options(fn (): array => collect(['login', 'logout', 'login_failed', 'registered', 'password_changed', 'fee_changed', 'setting_changed', 'application_submitted', 'application_approved', 'application_needs_correction', 'application_rejected'])
                        ->mapWithKeys(fn (string $key) => [$key => $actionLabel($key)])
                        ->all()),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivityLogs::route('/'),
        ];
    }
}
