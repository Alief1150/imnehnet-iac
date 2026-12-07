# 03.09 — Admin Activity Logs

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot source cb18197](https://github.com/Alief1150/imnehnet-iac/commit/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4) · uraian per gambar terbaru  
**Rute:** `/admin/activity-logs`

## 1. Fungsi dan alur

Activity Logs menyajikan audit aplikasi: waktu, actor, action, status, resource dan metadata. Audit aplikasi berbeda dari log OS atau telemetry Wazuh. ActivityLogService membentuk log, resource Filament menyediakan query, view, filter dan export.

## 2. Implementasi per gambar dan action

Cuplikan di bawah diambil langsung dari source GitHub; setiap gambar memiliki pembahasan fungsi, alur, validasi dan dampak tersendiri.

### 2.1 Overview Activity Logs

![Tabel log lengkap.](../../images/03-admin/09-activity-logs/01-activity-logs-overview.png)

*Bukti: `01-activity-logs-overview.png` — Tabel log lengkap.*

**Fungsi dan mekanisme implementasi**

Tabel membaca record audit tersimpan, bukan probe live. TextColumn mengubah atribut model menjadi kolom; When memakai since() untuk waktu relatif dan dateTooltip() untuk tanggal penuh. Action dan actor dapat diurutkan; defaultSort menempatkan record terbaru di atas, paginated membatasi 10/25/50 record. Policy viewAny memerlukan Admin aktif, sementara create/update/delete ditolak. Dengan demikian tabel merupakan antarmuka baca audit, bukan editor aktivitas.

**Cuplikan source — [ActivityLogsTable.php · 12–39](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php#L12-L39)**

```php
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->since()
                    ->dateTooltip()
                    ->sortable(),

                TextColumn::make('action')
                    ->label('Action')
                    ->badge()
                    ->sortable()
                    ->searchable()
                    ->color(fn (string $state): string => str_ends_with($state, '_RESULT') ? 'success' : 'gray'),

                TextColumn::make('actor.name')
                    ->label('Actor')
                    ->placeholder('System')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Description')
                    ->wrap()
                    ->searchable()
                    ->sortable(),
```

**Cuplikan source — [ActivityLogsTable.php · 69–84](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php#L69-L84)**

```php
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Result')
                    ->options([
                        'queued' => 'Queued',
                        'running' => 'Running',
                        'completed' => 'Completed',
                        'failed' => 'Failed',
                    ])
                    ->multiple(),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->paginated([10, 25, 50]);
```

**Cuplikan source — [ActivityLogPolicy.php · 10–37](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Policies/ActivityLogPolicy.php#L10-L37)**

```php
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->isAdmin();
    }

    public function view(User $user, ActivityLog $activityLog): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ActivityLog $activityLog): bool
    {
        return false;
    }

    public function delete(User $user, ActivityLog $activityLog): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
```

### 2.2 Pencarian dan filter Result

![Kolom pencarian dan filter status.](../../images/03-admin/09-activity-logs/02-logs-search-filters.png)

*Bukti: `02-logs-search-filters.png` — Kolom pencarian dan filter status.*

**Fungsi dan mekanisme implementasi**

Pencarian global menelusuri action, actor.name, dan description yang diberi searchable(). Relasi actor menyediakan nama pengguna dan fallback System jika tidak ada. SelectFilter::make('status') mengikat filter Result pada field status; multiple() mengizinkan beberapa pilihan (queued, running, completed, failed). Filter hanya mempersempit query, bukan mengubah record. Nilai success yang dipakai beberapa action belum tersedia sebagai opsi filter tersendiri.

**Cuplikan source — [ActivityLogsTable.php · 22–39](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php#L22-L39)**

```php
                TextColumn::make('action')
                    ->label('Action')
                    ->badge()
                    ->sortable()
                    ->searchable()
                    ->color(fn (string $state): string => str_ends_with($state, '_RESULT') ? 'success' : 'gray'),

                TextColumn::make('actor.name')
                    ->label('Actor')
                    ->placeholder('System')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Description')
                    ->wrap()
                    ->searchable()
                    ->sortable(),
```

**Cuplikan source — [ActivityLogsTable.php · 70–80](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php#L70-L80)**

```php
            ->filters([
                SelectFilter::make('status')
                    ->label('Result')
                    ->options([
                        'queued' => 'Queued',
                        'running' => 'Running',
                        'completed' => 'Completed',
                        'failed' => 'Failed',
                    ])
                    ->multiple(),
            ])
```

### 2.3 View detail aktivitas

![Infolist detail log, metadata dan resource.](../../images/03-admin/09-activity-logs/03-logs-view-detail.png)

*Bukti: `03-logs-view-detail.png` — Infolist detail log, metadata dan resource.*

**Fungsi dan mekanisme implementasi**

ViewAction membuka infolist read-only record terpilih. Bagian What happened mengambil action, result, waktu; Who and what memakai actor, resource type dan ID. Request context menampilkan IP dan user-agent bila tersedia; Metadata mengubah array menjadi JSON berindentasi atau fallback bila kosong. ActivityLogService menggunakan allowlist metadata dan menghapus key kredensial bertingkat; deskripsi bebas dan jalur logging lain tetap perlu diperiksa. Sensor data sensitif sebelum screenshot.

**Cuplikan source — [ActivityLogsTable.php · 81–84](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php#L81-L84)**

```php
            ->recordActions([
                ViewAction::make(),
            ])
            ->paginated([10, 25, 50]);
```

**Cuplikan source — [ActivityLogInfolist.php · 16–36](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Resources/ActivityLogs/Schemas/ActivityLogInfolist.php#L16-L36)**

```php
                Section::make('What happened')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('action')
                            ->label('Action')
                            ->badge()
                            ->color(fn (string $state): string => str_ends_with($state, '_RESULT') ? 'success' : 'gray'),
                        TextEntry::make('status')
                            ->label('Result')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'completed', 'success' => 'success',
                                'failed' => 'danger',
                                'queued', 'running' => 'warning',
                                default => 'gray',
                            }),
                        TextEntry::make('created_at')
                            ->label('When')
                            ->dateTime()
                            ->since()
                            ->dateTooltip(),
```

**Cuplikan source — [ActivityLogInfolist.php · 47–88](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Resources/ActivityLogs/Schemas/ActivityLogInfolist.php#L47-L88)**

```php
                Section::make('Who and what')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('actor.name')
                            ->label('Actor')
                            ->placeholder('System'),
                        TextEntry::make('actor.email')
                            ->label('Actor email')
                            ->placeholder('—'),
                        TextEntry::make('resource_type')
                            ->label('Resource type')
                            ->formatStateUsing(fn (?string $state): string => $state === null ? '—' : class_basename($state)),
                        TextEntry::make('resource_id')
                            ->label('Resource id')
                            ->placeholder('—')
                            ->fontFamily('mono'),
                    ]),

                Section::make('Request context')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('ip_address')
                            ->label('Source IP')
                            ->placeholder('Not recorded')
                            ->fontFamily('mono'),
                        TextEntry::make('user_agent')
                            ->label('User agent')
                            ->placeholder('Not recorded'),
                    ]),

                Section::make('Metadata')
                    ->description('Structured detail recorded with the event.')
                    ->columns(1)
                    ->schema([
                        TextEntry::make('metadata')
                            ->label('')
                            ->state(fn (ActivityLog $record): string => $record->metadata === null || $record->metadata === []
                                ? 'No metadata was recorded.'
                                : json_encode($record->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))
                            ->fontFamily('mono')
                            ->columnSpanFull(),
                    ]),
```

**Cuplikan source — [ActivityLogService.php · 115–150](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Services/ActivityLogService.php#L115-L150)**

```php
    private function sanitizeMetadata(array $metadata): array
    {
        $sanitized = [];

        foreach ($metadata as $key => $value) {
            if (! in_array((string) $key, self::ALLOWED_METADATA_KEYS, true)) {
                continue;
            }

            $sanitized[$key] = is_array($value)
                ? $this->stripBlockedKeys($value)
                : $value;
        }

        return $sanitized;
    }

    /**
     * Removes credential-shaped keys from inside a value, at any depth.
     *
     * @param  array<array-key, mixed>  $value
     * @return array<array-key, mixed>
     */
    private function stripBlockedKeys(array $value): array
    {
        $clean = [];

        foreach ($value as $key => $item) {
            if (in_array(strtolower((string) $key), self::BLOCKED_KEYS, true)) {
                continue;
            }

            $clean[$key] = is_array($item) ? $this->stripBlockedKeys($item) : $item;
        }

        return $clean;
```

### 2.4 Export Excel dan CSV

![Dialog pilihan format export sebelum submit.](../../images/03-admin/09-activity-logs/04-logs-export.png)

*Bukti: `04-logs-export.png` — Dialog pilihan format export sebelum submit.*

**Fungsi dan mekanisme implementasi**

Export menggunakan Action dengan Select format, default xlsx, dan dua nilai yang diizinkan. Saat submit, backend memeriksa Admin dan allowlist; membentuk query dengan actor, search dan filter status. Writer membatasi ID maksimum pada awal ekspor, memilih CSV/XLSX, dan mengecek file readable serta tidak kosong. Setelah file dibuat, action mencatat EXPORT_ACTIVITY_LOGS, mengirim notifikasi dan response download dengan deleteFileAfterSend(true). Popup belum membuktikan berkas berhasil diunduh; kegagalan ditangani dengan notifikasi danger.

**Cuplikan source — [ListActivityLogs.php · 27–46](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Resources/ActivityLogs/Pages/ListActivityLogs.php#L27-L46)**

```php
            Action::make('export')
                ->label('Export')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->button()
                ->schema([
                    Select::make('format')
                        ->label('Format file')
                        ->options([
                            'xlsx' => 'Excel (.xlsx)',
                            'csv' => 'CSV (.csv)',
                        ])
                        ->default('xlsx')
                        ->required(),
                ])
                ->action(function (array $data, Request $request) {
                    abort_unless(auth()->user()?->isAdmin() === true, 403);

                    $format = $data['format'] ?? 'xlsx';
                    abort_unless(in_array($format, ['xlsx', 'csv'], true), 422);
```

**Cuplikan source — [ListActivityLogs.php · 48–68](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Resources/ActivityLogs/Pages/ListActivityLogs.php#L48-L68)**

```php
                    $query = ActivityLog::query()
                        ->with('actor')
                        ->when(filled($this->tableSearch ?? null), function (Builder $query): void {
                            $search = $this->tableSearch;

                            $query->where(function (Builder $query) use ($search): void {
                                $query
                                    ->where('action', 'like', "%{$search}%")
                                    ->orWhere('description', 'like', "%{$search}%")
                                    ->orWhereHas('actor', function (Builder $actorQuery) use ($search): void {
                                        $actorQuery->where('name', 'like', "%{$search}%");
                                    });
                            });
                        })
                        ->orderByDesc('created_at');

                    $statuses = data_get($this->tableFilters, 'status.values', []);

                    if (filled($statuses)) {
                        $query->whereIn('status', (array) $statuses);
                    }
```

**Cuplikan source — [ActivityLogExcelWriter.php · 56–90](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Services/ActivityLogExcelWriter.php#L56-L90)**

```php
    public function write(Builder $query, string $format = 'xlsx'): string
    {
        $this->constrainToCurrentRecords($query);

        $extension = $format === 'csv' ? 'csv' : 'xlsx';
        $filePath = $this->temporaryFilePath($extension);

        if ($format === 'csv') {
            $this->writeCsv($query, $filePath);
        } else {
            $this->writeXlsx($query, $filePath);
        }

        // Pastikan direktori dan berkas readable oleh web server (www-data).
        $this->ensureFileReadable($filePath);

        if (! file_exists($filePath) || filesize($filePath) === 0) {
            throw new \RuntimeException("Berkas ekspor tidak berhasil dibuat: {$filePath}.");
        }

        return $filePath;
    }

    /**
     * Exclude records created after the export query begins.
     *
     * @param  Builder<ActivityLog>  $query
     */
    private function constrainToCurrentRecords(Builder $query): void
    {
        $maxId = (clone $query)->max('id');

        if ($maxId !== null) {
            $query->where('id', '<=', $maxId);
        }
```

**Cuplikan source — [ListActivityLogs.php · 70–99](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Resources/ActivityLogs/Pages/ListActivityLogs.php#L70-L99)**

```php
                    try {
                        $filePath = app(ActivityLogExcelWriter::class)->write($query, $format);
                        $fileName = basename($filePath);

                        // Catat aktivitas export ke activity log.
                        ActivityLog::create([
                            'actor_id' => auth()->id(),
                            'action' => 'EXPORT_ACTIVITY_LOGS',
                            'resource_type' => ActivityLog::class,
                            'status' => 'completed',
                            'description' => "Ekspor log aktivitas ke format {$format} ({$fileName}).",
                            'ip_address' => $request->ip(),
                        ]);

                        // Notifikasi sukses sebelum file dikirim.
                        Notification::make()
                            ->title('Export berhasil')
                            ->body("Berkas {$fileName} berhasil diunduh.")
                            ->success()
                            ->send();

                        return response()->download($filePath, $fileName)->deleteFileAfterSend(true);
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Ekspor gagal')
                            ->body($e->getMessage() ?: 'Terjadi kesalahan saat membuat berkas ekspor.')
                            ->danger()
                            ->send();

                        return null;
```

### 2.5 Status, actor, action dan resource

![Kolom waktu, actor, action, status dan resource.](../../images/03-admin/09-activity-logs/05-logs-status-resource.png)

*Bukti: `05-logs-status-resource.png` — Kolom waktu, actor, action, status dan resource.*

**Fungsi dan mekanisme implementasi**

Actor berasal dari actor.name; fallback System tidak berarti proses pasti otomatis. Action adalah nama operasi, warna hijau pada suffix _RESULT bukan bukti sukses. Result menggunakan status untuk ikon dan warna (completed/success hijau, failed merah, queued/running peringatan). Resource menampilkan class_basename(resource_type), bukan status container. ActivityLogService menyimpan actor_id, action, resource_id, status, description, metadata dan konteks request; nilai yang ditampilkan adalah hasil tercatat.

**Cuplikan source — [ActivityLogsTable.php · 29–67](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Filament/Resources/ActivityLogs/Tables/ActivityLogsTable.php#L29-L67)**

```php
                TextColumn::make('actor.name')
                    ->label('Actor')
                    ->placeholder('System')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Description')
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Result')
                    ->badge()
                    ->icon(fn (string $state): string => match ($state) {
                        'completed', 'success' => 'heroicon-m-check-circle',
                        'failed' => 'heroicon-m-x-circle',
                        'queued' => 'heroicon-m-clock',
                        default => 'heroicon-m-minus-circle',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'completed', 'success' => 'success',
                        'failed' => 'danger',
                        'queued', 'running' => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('resource_type')
                    ->label('Resource')
                    ->formatStateUsing(fn (?string $state): string => $state === null ? '—' : class_basename($state))
                    ->toggleable(),

                TextColumn::make('ip_address')
                    ->label('Source IP')
                    ->placeholder('—')
                    ->fontFamily('mono')
                    ->toggleable(),
```

**Cuplikan source — [ActivityLogService.php · 87–109](https://github.com/Alief1150/imnehnet-iac/blob/cb1819796c96b3077dfd2b5e6ffe37f25ad9aca4/webportal/app/Services/ActivityLogService.php#L87-L109)**

```php
    public function record(
        ?User $actor,
        ActivityAction|string $action,
        Model|string|null $resource,
        string $status,
        string $description,
        array $metadata = [],
        ?Request $request = null,
    ): ActivityLog {
        $request ??= $this->request;

        return ActivityLog::query()->create([
            'actor_id' => $actor?->getKey(),
            'action' => $action instanceof ActivityAction ? $action->value : $action,
            'resource_type' => $resource instanceof Model ? $resource::class : $resource,
            'resource_id' => $resource instanceof Model ? (string) $resource->getKey() : null,
            'status' => $status,
            'description' => $description,
            'metadata' => $this->sanitizeMetadata($metadata),
            'ip_address' => $request?->ip(),
            'user_agent' => $this->shortUserAgent($request),
        ]);
    }
```

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Riwayat aktivitas portal berhasil ditampilkan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| ADM-LOG-01 | Akses Activity Logs | Route dan konfigurasi tabel tersedia. | GET dan configure() lolos audit. | PASS — implementasi |
| ADM-LOG-02 | Kolom audit | Actor, action, status dan resource dipetakan. | Deklarasi kolom tersedia pada source. | PASS — implementasi |
| ADM-LOG-03 | Search dan filter | Kontrol pencarian dan status tersedia. | Konfigurasi tabel/filter terverifikasi. | PASS — implementasi |
| ADM-LOG-04 | View Detail | Infolist dan ViewAction tersedia. | Deklarasi detail tersedia pada source. | PASS — implementasi |
| ADM-LOG-05 | Export | Handler mendukung format CSV/XLSX dan guard. | Source export dan validasi format tersedia. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
