<?php

namespace App\Filament\Resources\Environments\Pages;

use App\Enums\EnvironmentStatus;
use App\Filament\Resources\Environments\EnvironmentResource;
use App\Models\LabEnvironment;
use App\Models\User;
use App\Services\AdminEnvironmentPairCreator;
use App\Services\GuidedCtf\AdminStudentLabProvisioner;
use Filament\Notifications\Notification;
use App\Support\Lucide;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;

use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListEnvironments extends ListRecords
{
    protected static string $resource = EnvironmentResource::class;

    /**
     * @return array<Filament\Actions\Action>
     */


    protected function getHeaderActions(): array
    {
        return [
            Action::make('createLab')
                ->label('Create Lab')
                ->icon(Lucide::icon('plus'))
                ->color('primary')
                ->modalHeading('Create Lab')
                ->modalDescription(
                    'Create an Admin Pair or assign a Guided CTF lab '
                    .'to an eligible Student.'
                )
                ->modalWidth('3xl')
                ->form([
                    Grid::make(['default' => 1, 'md' => 2])
                        ->schema([
                            Select::make('target_type')
                                ->label('Lab Type')
                                ->options([
                                    'admin' => 'For Admin',
                                    'student' => 'For Student',
                                ])
                                ->default('admin')
                                ->required()
                                ->native(false)
                                ->live(),

                            TextInput::make('pair_name')
                                ->label('Pair Name')
                                ->placeholder('admin-001')
                                ->required(fn (Get $get): bool =>
                                    $get('target_type') === 'admin'
                                )
                                ->regex('/^[a-z][a-z0-9-]{2,38}$/')
                                ->visible(fn (Get $get): bool =>
                                    $get('target_type') === 'admin'
                                ),

                            Select::make('student_id')
                                ->label('Student Account')
                                ->placeholder('Select Student')
                                ->options(fn (): array =>
                                    app(AdminStudentLabProvisioner::class)
                                        ->eligibleStudents()
                                )
                                ->searchable()
                                ->native(false)
                                ->required(fn (Get $get): bool =>
                                    $get('target_type') === 'student'
                                )
                                ->visible(fn (Get $get): bool =>
                                    $get('target_type') === 'student'
                                )
                                ->helperText(
                                    'Only active students without an assigned lab.'
                                ),
                        ]),
                    Grid::make(['default' => 1, 'md' => 2])
                        ->schema([
                            TextInput::make('attacker_resources')
                                ->label('Attacker - LAB-ATK')
                                ->default(fn (): string =>
                                    config('infrastructure.default_cpu_limit', 2)
                                    .' vCPU | '
                                    .config(
                                        'infrastructure.ctf_attacker_memory_limit_mb',
                                        1024
                                    )
                                    .' MiB | '
                                    .config('infrastructure.attacker_image', 'images:kali')
                                )
                                ->disabled()
                                ->dehydrated(false),

                            TextInput::make('victim_resources')
                                ->label('Victim - LAB-ENV')
                                ->default(fn (): string =>
                                    config('infrastructure.default_cpu_limit', 2)
                                    .' vCPU | '
                                    .config(
                                        'infrastructure.default_memory_limit_mb',
                                        2048
                                    )
                                    .' MiB | '
                                    .config('infrastructure.lab_image', 'images:ubuntu/24.04')
                                )
                                ->disabled()
                                ->dehydrated(false),
                        ]),
                ])
                ->visible(fn (): bool =>
                    auth()->user()?->isAdmin() === true
                )
                ->modalSubmitActionLabel('Create Lab')
                ->modalCancelActionLabel('Cancel')
                ->action(function (array $data): void {
                    $admin = auth()->user();

                    if (
                        ! $admin instanceof User ||
                        ! $admin->isAdmin() ||
                        ! $admin->isActive()
                    ) {
                        Notification::make()
                            ->title('Not authorized')
                            ->danger()
                            ->send();
                        return;
                    }

                    $type = $data['target_type'] ?? null;

                    if (! in_array($type, ['admin', 'student'], true)) {
                        Notification::make()
                            ->title('Invalid lab type')
                            ->danger()
                            ->send();
                        return;
                    }

                    try {
                        if ($type === 'admin') {
                            $pair = app(AdminEnvironmentPairCreator::class)
                                ->create(
                                    $admin,
                                    (string) ($data['pair_name'] ?? '')
                                );

                            Notification::make()
                                ->title('Admin Lab Queued')
                                ->body(
                                    'Admin Pair #'.$pair->getKey()
                                    .' is provisioning.'
                                )
                                ->success()
                                ->send();

                            return;
                        }

                        $session = app(AdminStudentLabProvisioner::class)
                            ->create(
                                $admin,
                                (int) ($data['student_id'] ?? 0)
                            );

                        Notification::make()
                            ->title('Student Lab Queued')
                            ->body(
                                'Session #'.$session->getKey()
                                .' is provisioning. '
                                .'Student can access it from My Labs '
                                .'when READY.'
                            )
                            ->success()
                            ->send();

                    } catch (\Throwable $error) {
                        report($error);

                        Notification::make()
                            ->title('Could not create lab')
                            ->body(
                                'Creation could not be confirmed. '
                                .'Check the logs and lab state before retrying.'
                            )
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    /**
     * Independent admin-only section, above the existing student table.
     *
     * @return array<class-string>
     */


    /**
     * Poll only while something is actually in flight. A permanent timer would
     * keep hitting the database and the compute plane for a list that is not
     * changing, and would make a healthy system look busy.
     */
    protected function getPollingInterval(): ?string
    {
        // Read the flag from the query string the table already sends, so the
        // page does not need its own query.
        $busy = LabEnvironment::query()
            ->whereIn('status', [
                EnvironmentStatus::Provisioning->value,
                EnvironmentStatus::Configuring->value,
                EnvironmentStatus::Resetting->value,
                EnvironmentStatus::Deleting->value,
            ])
            ->exists();

        return $busy ? '3s' : null;
    }
}
