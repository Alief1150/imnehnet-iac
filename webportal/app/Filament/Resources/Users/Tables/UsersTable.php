<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class UsersTable
{
    // Konfigurasi kolom, filter, dan aksi pengelolaan pengguna Admin.
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('avatar')

                    ->label('Avatar')

                    ->state(fn (User $record): string => \Filament\Facades\Filament::getUserAvatarUrl($record))

                    ->circular()

                    ->size(36),



                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('role')
                    ->badge()
                    // The column is cast to a UserRole enum, so the value is
                    // unwrapped explicitly rather than assumed to be a string.
                    ->formatStateUsing(fn (mixed $state): string => self::asString($state))
                    ->color(fn (User $record): string => $record->isAdmin() ? 'teal' : 'gray')
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => self::asString($state))
                    ->color(fn (User $record): string => $record->isActive() ? 'success' : 'danger')
                    ->sortable(),
                // A computed column, so it is deliberately not sortable or
                // searchable: there is no matching database column to query.
                TextColumn::make('environments_summary')
                    ->label('Environments')
                    ->state(fn (User $record): string => $record->environments()->count() === 0
                        ? 'None'
                        : (string) $record->environments()->count())
                    ->badge()
                    ->color(fn (User $record): string => $record->environments()->count() === 0 ? 'warning' : 'success')
                    ->toggleable(),

                // Presence and Last Seen share one compact column.
                TextColumn::make('presence')
                    ->label('Presence')
                    ->state(function (User $record): HtmlString {
                        $online = \App\Support\UserPresence::online(
                            (int) $record->getKey()
                        );

                        $lastSeen = $record->last_seen_at;

                        $badge = $online ? 'Online' : 'Offline';

                        $time = $online
                            ? 'Now'
                            : ($lastSeen
                                ? $lastSeen->diffForHumans(
                                    null, null, true
                                )
                                : 'Never');

                        $tooltip = $lastSeen
                            ? 'Last seen: '.$lastSeen->format('d M Y, H:i:s T')
                            : 'No activity recorded';

                        $style = $online
                            ? 'background:rgba(34,197,94,.12);'
                                .'color:#22c55e;'
                                .'border:1px solid rgba(34,197,94,.3);'
                            : 'background:rgba(148,163,184,.12);'
                                .'color:#94a3b8;'
                                .'border:1px solid rgba(148,163,184,.25);';

                        return new HtmlString(
                            '<div style="display:flex;'
                            .'flex-direction:column;'
                            .'align-items:center;'
                            .'gap:3px;">'

                            .'<span style="display:inline-flex;'
                            .'padding:2px 7px;'
                            .'border-radius:5px;'
                            .'font-size:11px;'
                            .'font-weight:600;'
                            .$style.'">'
                            .e($badge)
                            .'</span>'

                            .'<span title="'.e($tooltip).'" '
                            .'style="font-size:10px;'
                            .'color:#94a3b8;'
                            .'white-space:nowrap;">'
                            .e($time)
                            .'</span>'

                            .'</div>'
                        );
                    })
                    ->html(),

                TextColumn::make('last_login_at')
                    ->label('Last login')
                    ->since()
                    ->placeholder('Never signed in')
                    ->sortable()
                    ->toggleable(),

            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('role')
                    ->label('Role')
                    ->options([
                        UserRole::Admin->value => 'Administrator',
                        UserRole::Student->value => 'Student',
                    ]),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        UserStatus::Active->value => 'Active',
                        UserStatus::Disabled->value => 'Disabled',
                    ]),
            ])
            ->recordActions([
                // Aksi View membuka detail pengguna.
                ViewAction::make(),
                // Aksi Edit membuka formulir perubahan pengguna.
                EditAction::make(),
                // Two accounts are never offered a delete: the one being used, and
                // the last active administrator. The first would lock you out
                // mid-session and the second would leave nobody able to manage
                // the compute plane, so neither is something to confirm away.
                //
                // Deleting the account does not delete its environments. That is
                // deliberate: removing a container goes through the environment,
                // which runs OpenTofu, verifies the result and logs it. Removing
                // infrastructure as a side effect of removing a login would be a
                // quieter and less accountable path to the same outcome.
                // Aksi Delete memulai alur penghapusan pengguna.
                Action::make('delete')
                    ->label('Delete')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->visible(fn (User $record): bool => ListUsers::mayDelete($record->getKey()))
                    ->requiresConfirmation()
                    ->modalHeading('Delete user and all owned labs?')
                    ->modalDescription('Account access will be disabled immediately. Attacker/Victim and standalone environments are queued for verified teardown. The account is deleted only after cleanup succeeds. This may take time.')
                    ->action(function (User $record): void {
                        try {
                            app(\App\Services\UserAccountDeletionService::class)->request(auth()->user(), $record);
                            \Filament\Notifications\Notification::make()->title('Cleanup queued')
                                ->body('User disabled. Lab teardown and final account removal are processing.')
                                ->success()->send();
                        } catch (\Throwable $e) {
                            \Filament\Notifications\Notification::make()->title('Delete blocked')
                                ->body($e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->paginated([10, 25, 50]);
    }

    /**
     * Badge labels are rendered uppercase, so a role reads as ADMIN or STUDENT
     * rather than Admin. Enum and null states are both handled.
     */
    private static function asString(mixed $state): string
    {
        $value = $state instanceof \BackedEnum ? (string) $state->value : (is_scalar($state) ? (string) $state : '');

        return strtoupper($value);
    }
}
