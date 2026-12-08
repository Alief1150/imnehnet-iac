# 04.02 — Student My Labs

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot source 891d542](https://github.com/Alief1150/imnehnet-iac/commit/891d54256e4e6a687b16a769d81687e14a42a281) · uraian per gambar terbaru  
**Rute:** `/student/my-labs`

## 1. Fungsi dan alur

My Labs menangani request provisioning, antrean, progress, workspace attacker/victim dan kontrol lifecycle akun Student. Page menyelesaikan sesi aktif milik user lalu mendelegasikan pekerjaan panjang ke queue dan lifecycle service. OpenTofu mengatur resource/power; Ansible guest; Incus runtime. UI bukan executor perintah arbitrary.

## 2. Implementasi per gambar dan action

Cuplikan source asli ditautkan ke snapshot GitHub. Setiap gambar memiliki pembahasan fungsi, alur, validasi dan dampak tersendiri. Untuk My Labs, beberapa source view/service/job masih berbeda dari production menurut inventory 7 Desember; referensi adalah implementasi repository yang tersedia, bukan klaim full parity.

### 2.1 My Labs overview

![Tampilan My Labs.](../../images/04-student/02-my-labs/01-my-labs-overview.png)

*Bukti: `01-my-labs-overview.png` — Tampilan My Labs.*

**Fungsi dan mekanisme implementasi**

Page memuat currentSession milik akun dan memilih tampilan berdasarkan lifecycle. Blade poll 5 detik; Creating menuju waiting room, Provisioning/Configuring/Failed menuju progress, dan state siap menuju active workspace. UI tidak langsung menjalankan Incus dari browser. Sesi lain tidak menjadi workspace akun ini.

**Cuplikan source — [MyLabs.php · 90–107](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/MyLabs.php#L90-L107)**

```php
    public function course(): ?Course
    {
        return Course::webServerBreach();
    }

    public function currentSession(): ?LabSession
    {
        $user = auth()->user();
        $course = $this->course();

        if (! $user || ! $course) {
            return null;
        }

        return app(LabSessionManager::class)
            ->activeSessionFor($user, $course);
    }

```

**Cuplikan source — [my-labs.blade.php · 158–167](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/my-labs.blade.php#L158-L167)**

```blade
        <main class="im-v4-content im-v5-content" id="im-v4-main" wire:poll.5s>
            {{-- IMNEHNET CREATE LAB V1.1 --}}
            {{-- IMNEHNET_QUEUE_WAITING_ROOM_SERIAL_V1 --}}
            @if ($session && $session->status === \App\Enums\LabSessionStatus::Creating)
                @include('filament.pages.partials.imnehnet-queue-waiting-room')
            @elseif ($session && in_array($session->status, [\App\Enums\LabSessionStatus::Provisioning, \App\Enums\LabSessionStatus::Configuring, \App\Enums\LabSessionStatus::Failed], true))
                @include('filament.pages.partials.create-lab-progress')
            @elseif ($session && in_array($session->status, [\App\Enums\LabSessionStatus::Ready, \App\Enums\LabSessionStatus::Running, \App\Enums\LabSessionStatus::Stopped, \App\Enums\LabSessionStatus::Completed], true))
                @include('filament.pages.partials.my-labs-active')
            @else
```

### 2.2 Course dan status sesi

![Kartu course dan status sesi.](../../images/04-student/02-my-labs/02-my-labs-main.png)

*Bukti: `02-my-labs-main.png` — Kartu course dan status sesi.*

**Fungsi dan mekanisme implementasi**

Kartu course menampilkan metadata dan action sesuai kondisi currentSession. Page memilih sesi yang sedang dimiliki user; tampilan state membedakan belum ada lab dari provisioning atau workspace yang siap. Tombol Start Lab merupakan request, bukan bukti resource tersedia.

**Cuplikan source — [my-labs.blade.php · 169–211](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/my-labs.blade.php#L169-L211)**

```blade
                <div class="im-v6-heading-title"><span class="im-v6-heading-icon">{!! $svg('server') !!}</span><div><h1>My Labs</h1><p>Pilih course untuk membuat lab environment baru.</p></div></div>
                <div class="im-v6-quota">{{ $used }} / 1</div>
            </section>
            @if ($session?->last_error)
                <div class="im-v6-error" role="alert"><strong>Operasi lab membutuhkan perhatian</strong><p>{{ $session->last_error }}</p></div>
            @endif
            <section class="im-v6-courses" aria-label="Course selection">
                <article class="im-v6-course">
                    <div class="im-v6-course-icon im-v6-primary-icon">{!! $svg('server') !!}</div>
                    <h2>Web Server Breach</h2>
                    <p class="im-v6-desc">Network discovery, service reconnaissance, web exploitation.</p>
                    <p class="im-v6-player-note">{!! $svg('activity') !!} Guided CTF · Isolated environment</p>
                    <div class="im-v6-spacer"></div>
                    <div class="im-v6-meta"><span>♨ {{ $progress['total'] }} Objectives</span><span class="im-v6-difficulty">Beginner</span></div>
                    @if ($session)
                        <div class="im-v6-session-summary"><span class="im-v6-state" data-status="{{ $status }}">{{ ucwords(strtolower(str_replace('_', ' ', $status))) }}</span><span>Session #{{ $session->id }} · {{ $progress['completed'] }}/{{ $progress['total'] }} completed</span></div>
                        <div class="im-v6-actions">
                            @if ($session->status->allowsTerminal())<button type="button" class="im-v6-btn im-v6-btn-primary" wire:click="openWorkspace" wire:loading.attr="disabled" wire:target="openWorkspace">Open Workspace</button>@endif
                            @if (in_array($session->status, [\App\Enums\LabSessionStatus::Ready, \App\Enums\LabSessionStatus::Running], true))<button type="button" class="im-v6-btn im-v6-btn-muted" wire:click="requestStop">Stop Lab</button>@endif
                            @if ($session->status === \App\Enums\LabSessionStatus::Stopped)<button type="button" class="im-v6-btn im-v6-btn-primary" wire:click="resumeLab" wire:loading.attr="disabled" wire:target="resumeLab">Resume Lab</button>@endif
                            @if (in_array($session->status, [\App\Enums\LabSessionStatus::Ready, \App\Enums\LabSessionStatus::Running, \App\Enums\LabSessionStatus::Completed], true))<button type="button" class="im-v6-btn im-v6-btn-muted" wire:click="requestReset">Reset Lab</button>@endif
                            <button type="button" class="im-v6-btn im-v6-btn-danger" wire:click="requestDelete" wire:loading.attr="disabled" wire:target="requestDelete" @disabled($session->status === \App\Enums\LabSessionStatus::Deleting)>{{ $session->status === \App\Enums\LabSessionStatus::Deleting ? 'Deleting…' : 'Delete Lab' }}</button>
                        </div>
                    @elseif ($course)
                        <button
    type="button"
    class="im-v6-btn im-v6-btn-primary im-v6-start"
    wire:click="startLab"
    wire:loading.attr="disabled"
    wire:target="startLab"
    aria-label="Start Lab"
>
    <span wire:loading.remove wire:target="startLab">Start Lab</span>
    <span wire:loading.inline-flex wire:target="startLab"
          style="align-items:center;justify-content:center;gap:10px;">
        <svg width="17" height="17" viewBox="0 0 24 24"
             fill="none" aria-hidden="true"
             style="animation:im-start-spin .8s linear infinite;">
            <circle cx="12" cy="12" r="9"
                    stroke="currentColor" stroke-width="3"
                    opacity=".25"/>
            <path d="M21 12a9 9 0 0 0-9-9"
                  stroke="currentColor" stroke-width="3"
```

**Cuplikan source — [MyLabs.php · 108–128](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/MyLabs.php#L108-L128)**

```php
    public function startLab(): void
    {
        $user = auth()->user();
        $course = $this->course();

        if (! $user || ! $course) {
            Notification::make()
                ->title('Course unavailable')
                ->danger()
                ->send();
            return;
        }

        if ($this->currentSession()) {
            Notification::make()
                ->title('Lab limit reached')
                ->body('You already have a lab. Complete or delete it before creating another.')
                ->warning()
                ->send();
            return;
        }
```

### 2.3 Interaksi workspace

![Kontrol Pentest dan interaksi workspace.](../../images/04-student/02-my-labs/03-my-labs-interaction.png)

*Bukti: `03-my-labs-interaction.png` — Kontrol Pentest dan interaksi workspace.*

**Fungsi dan mekanisme implementasi**

openWorkspace memeriksa sesi dan allowsTerminal sebelum mengarahkan ke GuidedCtf. Tombol Pentest pada active workspace tidak otomatis memberi akses target; page tujuan memeriksa ulang sesi user. Navigation berbeda dari operasi provisioning atau power.

**Cuplikan source — [MyLabs.php · 457–466](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/MyLabs.php#L457-L466)**

```php
    public function openWorkspace(): void
    {
        $session = $this->currentSession();

        if (! $session || ! $session->status->allowsTerminal()) {
            return;
        }

        $this->redirect(GuidedCtf::getUrl(panel: 'student'));
    }
```

**Cuplikan source — [my-labs-active.blade.php · 173–190](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/partials/my-labs-active.blade.php#L173-L190)**

```blade
    <header class="la-head"><div><h1>Lab #{{ $session->id }} <span class="la-status">{{ ucwords(strtolower(str_replace('_',' ',$activeStatus))) }}</span></h1><p>{{ $course?->title ?? 'Web Server Breach' }}</p></div><div class="la-quota">{{ $used }} / 1</div></header>
    <div class="la-panel">
        <div class="la-tabs" role="tablist" aria-label="Lab details">
            <button type="button" class="la-tab" role="tab" :aria-selected="tab==='info'" @click="tab='info'">Informasi</button>
            <button type="button" class="la-tab" role="tab" :aria-selected="tab==='containers'" @click="tab='containers'">Containers</button>
            <button type="button" class="la-tab" role="tab" :aria-selected="tab==='progress'" @click="tab='progress'">Progress</button>
        </div>
        <div class="la-body" x-show="tab==='info'">
            <div class="la-info-grid"><div class="la-stats">
                <div><span class="la-label">Course</span><span class="la-value">{{ $course?->title ?? '—' }}</span></div>
                <div><span class="la-label">Created At</span><span class="la-value">{{ $session->created_at?->format('d M Y H:i') ?? '—' }}</span></div>
                <div><span class="la-label">Elapsed Since Start</span><span class="la-value">{{ $duration }}</span></div>
            </div><div>
                <div class="la-actions-top"><button type="button" class="la-btn" wire:click="openWorkspace" @disabled(! $session->status->allowsTerminal())>⚑ Pentest</button><button type="button" class="la-btn" @click="tab='containers'">⌘ Containers / Terminal</button></div>

<style>
/* IMNEHNET_FASTFETCH_V1_STYLES */
#im-v4 .la-sysfetch-list {
```

### 2.4 Container Information

![Container Information dan identitas resource.](../../images/04-student/02-my-labs/04-my-labs-detail.png)

*Bukti: `04-my-labs-detail.png` — Container Information dan identitas resource.*

**Fungsi dan mekanisme implementasi**

Partial active workspace menyajikan attacker/victim dari pair pada sesi user. Identitas container, IP dan status berasal dari data resource; kondisi unavailable tidak boleh disamakan dengan Ready. Sesi eligible tidak membuktikan kedua observed runtime selalu sehat. Detail ini membantu mengenali resource sendiri.

**Cuplikan source — [MyLabs.php · 90–107](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/MyLabs.php#L90-L107)**

```php
    public function course(): ?Course
    {
        return Course::webServerBreach();
    }

    public function currentSession(): ?LabSession
    {
        $user = auth()->user();
        $course = $this->course();

        if (! $user || ! $course) {
            return null;
        }

        return app(LabSessionManager::class)
            ->activeSessionFor($user, $course);
    }

```

**Cuplikan source — [my-labs-active.blade.php · 316–350](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/partials/my-labs-active.blade.php#L316-L350)**

```blade
<h2 class="la-section-title">Container Information</h2>
                {{-- IMNEHNET_FASTFETCH_V1 --}}
<div class="la-containers la-sysfetch-list">
    @foreach ([
        [
            'LAB-ATK',
            'Attacker',
            $attacker,
            $session->attacker_container,
            $session->attacker_ip,
            'Kali GNU/Linux Rolling 2026.3',
            'ATK',
        ],
        [
            'LAB-ENV',
            'Victim',
            $victim,
            $session->victim_container,
            $session->victim_ip,
            'Ubuntu 24.04.5 LTS',
            'ENV',
        ],
    ] as [$host, $role, $environment, $containerName, $address, $os, $symbol])
        @php
            $displayName = $environment?->container_name
                ?? $containerName
                ?? 'Not assigned';

            $cpu = $environment?->cpu_limit;
            $memory = $environment?->memory_limit_mb;
        @endphp

        <article class="la-container la-sysfetch">
            <div class="la-container-head">
                <strong>{{ $host }} — {{ $role }}</strong>
```

**Cuplikan source — [my-labs-active.blade.php · 351–388](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/partials/my-labs-active.blade.php#L351-L388)**

```blade
                <span class="la-runtime">
                    {{ $environment?->runtime_status?->value ?? 'Unknown' }}
                </span>
            </div>

            <div class="la-sysfetch-body">
                <div class="la-sysfetch-logo" aria-hidden="true">
                    @if ($role === 'Attacker')
                        {{-- Lucide: monitor --}}
                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="30" height="30" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round"
                             stroke-linejoin="round">
                            <rect x="2" y="3" width="20" height="14" rx="2"/>
                            <path d="M8 21h8"/>
                            <path d="M12 17v4"/>
                        </svg>
                    @else
                        {{-- Lucide: server --}}
                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="30" height="30" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round"
                             stroke-linejoin="round">
                            <rect width="20" height="8" x="2" y="2" rx="2"/>
                            <rect width="20" height="8" x="2" y="14" rx="2"/>
                            <path d="M6 6h.01"/>
                            <path d="M6 18h.01"/>
                        </svg>
                    @endif
                </div>

                <dl class="la-sysfetch-details">
                    <div class="la-sysfetch-host">
                        {{ $displayName }}
                    </div>

```

### 2.5 Start Lab request

![Tombol Start Lab sebelum request.](../../images/04-student/02-my-labs/05-create-lab-start.png)

*Bukti: `05-create-lab-start.png` — Tombol Start Lab sebelum request.*

**Fungsi dan mekanisme implementasi**

startLab memeriksa user, course, currentSession; existing lab mencegah membuat pair kedua. Lock enqueue 90 detik dengan block 45 detik membatasi pembuatan record dan dispatch, bukan ditahan selama provisioning. LabSessionManager membuat sesi; job didispatch bila record baru. Jika dispatch gagal, handler mencoba markFailed agar Creating tidak dibiarkan tanpa pekerjaan. Notifikasi queued berbeda dari Ready.

**Cuplikan source — [MyLabs.php · 108–145](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/MyLabs.php#L108-L145)**

```php
    public function startLab(): void
    {
        $user = auth()->user();
        $course = $this->course();

        if (! $user || ! $course) {
            Notification::make()
                ->title('Course unavailable')
                ->danger()
                ->send();
            return;
        }

        if ($this->currentSession()) {
            Notification::make()
                ->title('Lab limit reached')
                ->body('You already have a lab. Complete or delete it before creating another.')
                ->warning()
                ->send();
            return;
        }

        try {
            // IMNEHNET_QUEUE_WAITING_ROOM_SERIAL_V1
            // Serialize creation AND job enqueue, preserving FIFO order by session ID.
            // This is a short lock: it is NOT held during provisioning.
            $session = Cache::lock('imnehnet:ctf:enqueue', 90)->block(45, function () use ($user, $course): LabSession {
                $session = app(LabSessionManager::class)->start($user, $course);
                if ($session->wasRecentlyCreated) {
                    try {
                        ProvisioningTimeline::record((int) $session->id, 'queued',
                            'Lab request queued. User #'.$session->user_id.'; session #'.$session->id.
                            '; victim environment #'.$session->victim_environment_id.
                            '; attacker environment #'.$session->attacker_environment_id.'.');
                        Queue::push(new ProvisionLabSession($session->getKey()));
                    } catch (Throwable $enqueueError) {
                        // Never strand a freshly-created lab in CREATING if enqueue fails.
                        try {
```

**Cuplikan source — [MyLabs.php · 146–180](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/MyLabs.php#L146-L180)**

```php
                            app(LabSessionManager::class)->markFailed($session->refresh(), 'Provisioning queue dispatch failed.');
                        } catch (Throwable $reportError) {
                            report($reportError);
                        }
                        throw $enqueueError;
                    }
                }
                return $session;
            });

            if (! $session->wasRecentlyCreated) {
                Notification::make()
                    ->title('Lab already exists')
                    ->body('Your existing lab session will be reopened.')
                    ->warning()
                    ->send();
                $this->redirect(static::getUrl(panel: 'student'));
                return;
            }

            Notification::make()
                ->title('Lab request queued')
                ->body('Your lab will start provisioning automatically when a slot is available.')
                ->success()
                ->send();
            $this->redirect(static::getUrl(panel: 'student'));
        } catch (Throwable $exception) {
            report($exception);
            Notification::make()
                ->title('Unable to queue lab')
                ->body('Please contact an administrator if the issue persists.')
                ->danger()
                ->send();
        }
    }
```

**Cuplikan source — [my-labs.blade.php · 169–211](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/my-labs.blade.php#L169-L211)**

```blade
                <div class="im-v6-heading-title"><span class="im-v6-heading-icon">{!! $svg('server') !!}</span><div><h1>My Labs</h1><p>Pilih course untuk membuat lab environment baru.</p></div></div>
                <div class="im-v6-quota">{{ $used }} / 1</div>
            </section>
            @if ($session?->last_error)
                <div class="im-v6-error" role="alert"><strong>Operasi lab membutuhkan perhatian</strong><p>{{ $session->last_error }}</p></div>
            @endif
            <section class="im-v6-courses" aria-label="Course selection">
                <article class="im-v6-course">
                    <div class="im-v6-course-icon im-v6-primary-icon">{!! $svg('server') !!}</div>
                    <h2>Web Server Breach</h2>
                    <p class="im-v6-desc">Network discovery, service reconnaissance, web exploitation.</p>
                    <p class="im-v6-player-note">{!! $svg('activity') !!} Guided CTF · Isolated environment</p>
                    <div class="im-v6-spacer"></div>
                    <div class="im-v6-meta"><span>♨ {{ $progress['total'] }} Objectives</span><span class="im-v6-difficulty">Beginner</span></div>
                    @if ($session)
                        <div class="im-v6-session-summary"><span class="im-v6-state" data-status="{{ $status }}">{{ ucwords(strtolower(str_replace('_', ' ', $status))) }}</span><span>Session #{{ $session->id }} · {{ $progress['completed'] }}/{{ $progress['total'] }} completed</span></div>
                        <div class="im-v6-actions">
                            @if ($session->status->allowsTerminal())<button type="button" class="im-v6-btn im-v6-btn-primary" wire:click="openWorkspace" wire:loading.attr="disabled" wire:target="openWorkspace">Open Workspace</button>@endif
                            @if (in_array($session->status, [\App\Enums\LabSessionStatus::Ready, \App\Enums\LabSessionStatus::Running], true))<button type="button" class="im-v6-btn im-v6-btn-muted" wire:click="requestStop">Stop Lab</button>@endif
                            @if ($session->status === \App\Enums\LabSessionStatus::Stopped)<button type="button" class="im-v6-btn im-v6-btn-primary" wire:click="resumeLab" wire:loading.attr="disabled" wire:target="resumeLab">Resume Lab</button>@endif
                            @if (in_array($session->status, [\App\Enums\LabSessionStatus::Ready, \App\Enums\LabSessionStatus::Running, \App\Enums\LabSessionStatus::Completed], true))<button type="button" class="im-v6-btn im-v6-btn-muted" wire:click="requestReset">Reset Lab</button>@endif
                            <button type="button" class="im-v6-btn im-v6-btn-danger" wire:click="requestDelete" wire:loading.attr="disabled" wire:target="requestDelete" @disabled($session->status === \App\Enums\LabSessionStatus::Deleting)>{{ $session->status === \App\Enums\LabSessionStatus::Deleting ? 'Deleting…' : 'Delete Lab' }}</button>
                        </div>
                    @elseif ($course)
                        <button
    type="button"
    class="im-v6-btn im-v6-btn-primary im-v6-start"
    wire:click="startLab"
    wire:loading.attr="disabled"
    wire:target="startLab"
    aria-label="Start Lab"
>
    <span wire:loading.remove wire:target="startLab">Start Lab</span>
    <span wire:loading.inline-flex wire:target="startLab"
          style="align-items:center;justify-content:center;gap:10px;">
        <svg width="17" height="17" viewBox="0 0 24 24"
             fill="none" aria-hidden="true"
             style="animation:im-start-spin .8s linear infinite;">
            <circle cx="12" cy="12" r="9"
                    stroke="currentColor" stroke-width="3"
                    opacity=".25"/>
            <path d="M21 12a9 9 0 0 0-9-9"
                  stroke="currentColor" stroke-width="3"
```

### 2.6 Provisioning queue

![Waiting room saat request Creating/queued.](../../images/04-student/02-my-labs/06-provisioning-queue.png)

*Bukti: `06-provisioning-queue.png` — Waiting room saat request Creating/queued.*

**Fungsi dan mekanisme implementasi**

Blade memilih waiting room untuk state Creating. Polling membaca status sesi tanpa memicu provisioning ulang. Queue merupakan tahap request diterima dan menunggu worker, belum bukti kedua container dibuat. Partial memperlihatkan informasi waiting room yang tersedia dari backend.

**Cuplikan source — [my-labs.blade.php · 158–167](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/my-labs.blade.php#L158-L167)**

```blade
        <main class="im-v4-content im-v5-content" id="im-v4-main" wire:poll.5s>
            {{-- IMNEHNET CREATE LAB V1.1 --}}
            {{-- IMNEHNET_QUEUE_WAITING_ROOM_SERIAL_V1 --}}
            @if ($session && $session->status === \App\Enums\LabSessionStatus::Creating)
                @include('filament.pages.partials.imnehnet-queue-waiting-room')
            @elseif ($session && in_array($session->status, [\App\Enums\LabSessionStatus::Provisioning, \App\Enums\LabSessionStatus::Configuring, \App\Enums\LabSessionStatus::Failed], true))
                @include('filament.pages.partials.create-lab-progress')
            @elseif ($session && in_array($session->status, [\App\Enums\LabSessionStatus::Ready, \App\Enums\LabSessionStatus::Running, \App\Enums\LabSessionStatus::Stopped, \App\Enums\LabSessionStatus::Completed], true))
                @include('filament.pages.partials.my-labs-active')
            @else
```

**Cuplikan source — [imnehnet-queue-waiting-room.blade.php · 1–30](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/partials/imnehnet-queue-waiting-room.blade.php#L1-L30)**

```blade
{{-- IMNEHNET_QUEUE_WAITING_ROOM_SERIAL_V1: queued and not yet started by worker. --}}
@php
    $ahead = \App\Models\LabSession::query()
        ->where('status', \App\Enums\LabSessionStatus::Creating->value)
        ->where('id', '<', $session->id)
        ->count();
    $position = $ahead + 1;
    $inFlight = \App\Models\LabSession::query()
        ->whereIn('status', [
            \App\Enums\LabSessionStatus::Provisioning->value,
            \App\Enums\LabSessionStatus::Configuring->value,
        ])->count();
    $waitingMinutes = $session->created_at?->diffInMinutes(now()) ?? 0;
@endphp
<section aria-label="Lab provisioning queue" style="max-width:890px;margin:40px auto;padding:0 16px;color:#eaf1ff;">
    <nav style="margin-bottom:24px;font-size:13px;color:#9db4dd;">
        <a href="{{ url('/student/my-labs') }}" style="color:#80bfff;text-decoration:none;">My Labs</a>
        <span aria-hidden="true"> &rsaquo; </span><span>Provisioning Queue</span>
    </nav>
    <div style="background:#192540;border:1px solid #324368;border-radius:18px;padding:38px 24px;text-align:center;">
        <div style="font-size:40px;color:#f8c15b;" aria-hidden="true">&#9203;</div>
        <h1 style="font-size:25px;font-weight:750;margin:12px 0;">You are in the queue</h1>
        <div style="font-size:39px;line-height:1.2;font-weight:800;color:#f9c35d;" aria-live="polite">
            Queue Position #{{ $position }}
        </div>
        <p style="margin:15px auto 27px;max-width:550px;color:#a8bad7;font-size:14px;line-height:1.6;">
            Your lab request has been saved. Provisioning will start automatically when a worker is available.
            You can leave this page and return later without losing your place.
        </p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-bottom:20px;">
```

**Cuplikan source — [MyLabs.php · 128–155](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/MyLabs.php#L128-L155)**

```php
        }

        try {
            // IMNEHNET_QUEUE_WAITING_ROOM_SERIAL_V1
            // Serialize creation AND job enqueue, preserving FIFO order by session ID.
            // This is a short lock: it is NOT held during provisioning.
            $session = Cache::lock('imnehnet:ctf:enqueue', 90)->block(45, function () use ($user, $course): LabSession {
                $session = app(LabSessionManager::class)->start($user, $course);
                if ($session->wasRecentlyCreated) {
                    try {
                        ProvisioningTimeline::record((int) $session->id, 'queued',
                            'Lab request queued. User #'.$session->user_id.'; session #'.$session->id.
                            '; victim environment #'.$session->victim_environment_id.
                            '; attacker environment #'.$session->attacker_environment_id.'.');
                        Queue::push(new ProvisionLabSession($session->getKey()));
                    } catch (Throwable $enqueueError) {
                        // Never strand a freshly-created lab in CREATING if enqueue fails.
                        try {
                            app(LabSessionManager::class)->markFailed($session->refresh(), 'Provisioning queue dispatch failed.');
                        } catch (Throwable $reportError) {
                            report($reportError);
                        }
                        throw $enqueueError;
                    }
                }
                return $session;
            });

```

### 2.7 Provisioning progress

![Progress provisioning/configuration/failure dari lab uji.](../../images/04-student/02-my-labs/07-lab-provisioning-progress.png)

*Bukti: `07-lab-provisioning-progress.png` — Progress provisioning/configuration/failure dari lab uji.*

**Fungsi dan mekanisme implementasi**

Blade memilih progress untuk Provisioning/Configuring/Failed. Job ProvisionLabSession menangani pekerjaan di luar request web; progress/timeline dibaca dari record, bukan animasi yang dianggap bukti. State failure perlu ditampilkan sebagai error, bukan Ready. Jangan menganggap enqueue berarti apply atau konfigurasi sukses.

**Cuplikan source — [my-labs.blade.php · 158–167](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/my-labs.blade.php#L158-L167)**

```blade
        <main class="im-v4-content im-v5-content" id="im-v4-main" wire:poll.5s>
            {{-- IMNEHNET CREATE LAB V1.1 --}}
            {{-- IMNEHNET_QUEUE_WAITING_ROOM_SERIAL_V1 --}}
            @if ($session && $session->status === \App\Enums\LabSessionStatus::Creating)
                @include('filament.pages.partials.imnehnet-queue-waiting-room')
            @elseif ($session && in_array($session->status, [\App\Enums\LabSessionStatus::Provisioning, \App\Enums\LabSessionStatus::Configuring, \App\Enums\LabSessionStatus::Failed], true))
                @include('filament.pages.partials.create-lab-progress')
            @elseif ($session && in_array($session->status, [\App\Enums\LabSessionStatus::Ready, \App\Enums\LabSessionStatus::Running, \App\Enums\LabSessionStatus::Stopped, \App\Enums\LabSessionStatus::Completed], true))
                @include('filament.pages.partials.my-labs-active')
            @else
```

**Cuplikan source — [create-lab-progress.blade.php · 1–35](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/partials/create-lab-progress.blade.php#L1-L35)**

```blade
                @php
                    $events = \App\Services\GuidedCtf\ProvisioningTimeline::events((int) $session->id);
                    $steps = [
                        ['session', 'Creating lab session'],
                        ['victim', 'Creating victim container (LAB-ENV)'],
                        ['attacker', 'Creating attacker container (LAB-ATK)'],
                        ['tools', 'Checking tools & CTF evidence'],
                        ['network', 'Applying security policy'],
                        ['scenario', 'Configuring environment'],
                        ['ready', 'Finalizing setup'],
                    ];
                    $done = [];
                    $started = [];
                    foreach ($events as $event) {
                        $phase = $event['stage'] ?? '';
                        if (in_array($phase, ['session','victim','attacker','tools','network','scenario','ready'], true)) {
                            $started[$phase] = true;
                            if (($event['level'] ?? '') === 'success') $done[$phase] = true;
                        }
                        if ($phase === 'queued') $done['session'] = true;
                    }
                    // IMNEHNET_P2_URGENT_FIX_V2: transition to network proves tools completed.
                    if (isset($started['network'])) $done['tools'] = true;
                    // Scenario has no separate success event; READY proves it completed.
                    if (isset($done['ready'])) $done['scenario'] = true;
                    // Worker started is proof that the session was created.
                    if (isset($started['session'])) $done['session'] = true;
                    $failed = $session->status === \App\Enums\LabSessionStatus::Failed;
                @endphp
                <div class="im-create" aria-label="Create Lab provisioning progress">
                    <nav class="im-create-breadcrumb"><a href="{{ url('/student/my-labs') }}">My Labs</a><span>›</span><strong>Create Lab</strong></nav>
                    <header class="im-create-heading"><span class="im-create-cube">{!! $svg('box') !!}</span><div><h1>Membuat Lab Environment</h1><p>Course: {{ $course?->title ?? 'Web Server Breach' }}</p><small>Satu lab terdiri dari dua container: LAB-ENV (victim) dan LAB-ATK (attacker).</small></div></header>
                    @if ($failed)<div class="im-create-failure" role="alert"><strong>Provisioning gagal</strong><p>{{ $session->last_error ?: 'Periksa log provisioning atau hubungi administrator.' }}</p></div>@endif
                    <ol class="im-create-steps">
                        @foreach ($steps as $i => $step)
```

**Cuplikan source — [ProvisionLabSession.php · 1–40](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Jobs/ProvisionLabSession.php#L1-L40)**

```php
<?php

namespace App\Jobs;

use App\Enums\LabSessionStatus;
use App\Enums\UserRole;
use App\Models\LabEnvironment;
use App\Models\LabSession;
use App\Models\User;
use App\Notifications\LabProvisionFailed;
use App\Notifications\LabReady;
use App\Services\GuidedCtf\AttackerTools;
use App\Services\GuidedCtf\LabFirewall;
use App\Services\GuidedCtf\LabScenario;
use App\Services\GuidedCtf\LabSessionManager;
use App\Services\GuidedCtf\LifecycleFailure;
use App\Services\GuidedCtf\ProvisioningTimeline;
use App\Services\OpenTofuService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Builds both halves of a lab, permits the pair, and applies the scenario.
 *
 * The order is not a preference. It is the order in which each step is either useless
 * or harmful if the one before it did not happen:
 *
 *   1. victim on LAB-ENV       — without it there is nothing to attack
 *   2. attacker on LAB-ATK     — without it there is no shell and no traffic
 *   3. permit the pair         — until this exists the attacker cannot reach the
 *                                victim, so the lab exists but does not work
 *   4. configure the scenario  — until this exists the victim serves nothing worth
 *                                attacking and the objectives have no evidence
 *
 * Step three is the one that was missing, and its absence is why a pair created by
 * automation had to be added to the firewall by hand.
 *
```

### 2.8 Student Pair Ready

![Attacker/Victim ketika sesi Ready.](../../images/04-student/02-my-labs/08-student-pair-ready.png)

*Bukti: `08-student-pair-ready.png` — Attacker/Victim ketika sesi Ready.*

**Fungsi dan mekanisme implementasi**

Active partial ditampilkan pada state READY/RUNNING/STOPPED/COMPLETED. Pair attacker dan victim dihubungkan pada sesi yang sama; informasi runtime masing-masing perlu diperiksa. Ready menyatakan lifecycle sesi, bukan bukti dua container running; status Stopped dapat tetap menyediakan workspace untuk Resume.

**Cuplikan source — [my-labs.blade.php · 158–167](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/my-labs.blade.php#L158-L167)**

```blade
        <main class="im-v4-content im-v5-content" id="im-v4-main" wire:poll.5s>
            {{-- IMNEHNET CREATE LAB V1.1 --}}
            {{-- IMNEHNET_QUEUE_WAITING_ROOM_SERIAL_V1 --}}
            @if ($session && $session->status === \App\Enums\LabSessionStatus::Creating)
                @include('filament.pages.partials.imnehnet-queue-waiting-room')
            @elseif ($session && in_array($session->status, [\App\Enums\LabSessionStatus::Provisioning, \App\Enums\LabSessionStatus::Configuring, \App\Enums\LabSessionStatus::Failed], true))
                @include('filament.pages.partials.create-lab-progress')
            @elseif ($session && in_array($session->status, [\App\Enums\LabSessionStatus::Ready, \App\Enums\LabSessionStatus::Running, \App\Enums\LabSessionStatus::Stopped, \App\Enums\LabSessionStatus::Completed], true))
                @include('filament.pages.partials.my-labs-active')
            @else
```

**Cuplikan source — [my-labs-active.blade.php · 316–350](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/partials/my-labs-active.blade.php#L316-L350)**

```blade
<h2 class="la-section-title">Container Information</h2>
                {{-- IMNEHNET_FASTFETCH_V1 --}}
<div class="la-containers la-sysfetch-list">
    @foreach ([
        [
            'LAB-ATK',
            'Attacker',
            $attacker,
            $session->attacker_container,
            $session->attacker_ip,
            'Kali GNU/Linux Rolling 2026.3',
            'ATK',
        ],
        [
            'LAB-ENV',
            'Victim',
            $victim,
            $session->victim_container,
            $session->victim_ip,
            'Ubuntu 24.04.5 LTS',
            'ENV',
        ],
    ] as [$host, $role, $environment, $containerName, $address, $os, $symbol])
        @php
            $displayName = $environment?->container_name
                ?? $containerName
                ?? 'Not assigned';

            $cpu = $environment?->cpu_limit;
            $memory = $environment?->memory_limit_mb;
        @endphp

        <article class="la-container la-sysfetch">
            <div class="la-container-head">
                <strong>{{ $host }} — {{ $role }}</strong>
```

**Cuplikan source — [my-labs-active.blade.php · 389–423](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/partials/my-labs-active.blade.php#L389-L423)**

```blade
                    <div>
                        <dt>OS</dt>
                        <dd>{{ $os }}</dd>
                    </div>
                    <div>
                        <dt>Container</dt>
                        <dd>{{ $displayName }}</dd>
                    </div>
                    <div>
                        <dt>IPv4</dt>
                        <dd>{{ $address ?: 'Not assigned' }}</dd>
                    </div>
                </dl>
            </div>

            @if ($role === 'Attacker')
                <div class="la-sysfetch-tools">
                    <div class="la-sysfetch-tools-title">
                        Security Tools
                    </div>
                    <div class="la-sysfetch-tool-list">
                        @foreach (['Nmap', 'Gobuster', 'Dirb', 'Curl', 'Ping', 'Python 3'] as $tool)
                            <span class="la-sysfetch-tool">{{ $tool }}</span>
                        @endforeach
                    </div>
                </div>
            @endif
        </article>
    @endforeach
</div>
            </div></div>
        </div>
        {{-- IMNEHNET_DUAL_TERMINAL_V1 --}}
        <div class="la-body" x-show="tab==='containers'" x-cloak x-init="$watch('tab', value => { if (value === 'containers') $wire.connectLabTerminals() })">
            <h2 class="la-section-title">Container Terminals</h2>
```

### 2.9 Stop dan Resume

![Kontrol Stop/Resume sesuai status.](../../images/04-student/02-my-labs/09-stop-resume-controls.png)

*Bukti: `09-stop-resume-controls.png` — Kontrol Stop/Resume sesuai status.*

**Fungsi dan mekanisme implementasi**

stopLab/resumeLab mendelegasikan queuePower dengan false/true. queueOwnedLabPower membatasi operasi ke sesi pemilik dan menjadwalkan perubahan pasangan; UI menyatakan status berubah setelah kedua container diverifikasi. Request queued tidak setara dengan hasil power. Handler bukan command langsung dari browser.

**Cuplikan source — [MyLabs.php · 295–320](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/MyLabs.php#L295-L320)**

```php
    public function stopLab(): void
    {
        $this->showStopConfirmation = false;
        $this->queuePower(false);
    }

    public function resumeLab(): void
    {
        $this->queuePower(true);
    }

    private function queuePower(bool $start): void
    {
        $lab = $this->currentSession();
        if (! $lab) {
            return;
        }
        try {
            app(TerminalService::class)->queueOwnedLabPower($lab, $start);
            Notification::make()->title(($start ? 'Resume' : 'Stop').' dijadwalkan')
                ->body('Status berubah setelah kedua container diverifikasi.')->info()->send();
        } catch (Throwable $error) {
            $message = LifecycleFailure::record((int) $lab->id, $start ? 'Resume Lab' : 'Stop Lab', $error);
            Notification::make()->title('Operasi belum dijalankan')->body($message)->danger()->send();
        }
    }
```

**Cuplikan source — [MyLabs.php · 322–350](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/MyLabs.php#L322-L350)**

```php
    public function requestReset(): void
    {
        $session = $this->currentSession();

        if ($session && in_array($session->status, [
            LabSessionStatus::Ready,
            LabSessionStatus::Running,
            LabSessionStatus::Completed,
        ], true)) {
            $this->showResetConfirmation = true;
        }
    }

    public function cancelReset(): void
    {
        $this->showResetConfirmation = false;
    }

    public function confirmReset(): void
    {
        $this->showResetConfirmation = false;

        $user = auth()->user();
        $session = $this->currentSession();

        if (! $user || ! $session) {
            return;
        }

```

### 2.10 Notifikasi reset Admin

![Notifikasi reset Admin yang benar-benar diterima akun uji.](../../images/04-student/02-my-labs/10-admin-reset-notification.png)

*Bukti: `10-admin-reset-notification.png` — Notifikasi reset Admin yang benar-benar diterima akun uji.*

**Fungsi dan mekanisme implementasi**

Notifikasi harus berasal dari aksi Admin yang sah pada pasangan akun uji. UI My Labs membaca kondisi sesi dan menampilkan perubahan/notice; Reset dapat mengganti resource sehingga terminal lama tidak boleh dianggap masih valid. Screenshot notifikasi adalah bukti pesan diterima, bukan otomatis seluruh proses rebuild selesai. Jalur reset dan polling dapat diperiksa pada handler/Blade.

**Cuplikan source — [MyLabs.php · 182–215](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/MyLabs.php#L182-L215)**

```php
    public function requestDelete(): void
    {
        if ($this->currentSession() === null) {
            return;
        }

        $this->showDeleteConfirmation = true;
    }

    public function cancelDelete(): void
    {
        $this->showDeleteConfirmation = false;
    }

    public function confirmDelete(): void
    {
        $this->showDeleteConfirmation = false;

        $user = auth()->user();

        if ($user === null) {
            return;
        }

        try {
            $sessionId = Cache::lock(
                'imnehnet:ctf:user-start:'.$user->getKey(),
                60
            )->block(15, function () use ($user): ?int {
                $session = $this->currentSession();

                if (
                    $session === null
                    || (int) $session->user_id !== (int) $user->getKey()
```

**Cuplikan source — [MyLabs.php · 322–407](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/MyLabs.php#L322-L407)**

```php
    public function requestReset(): void
    {
        $session = $this->currentSession();

        if ($session && in_array($session->status, [
            LabSessionStatus::Ready,
            LabSessionStatus::Running,
            LabSessionStatus::Completed,
        ], true)) {
            $this->showResetConfirmation = true;
        }
    }

    public function cancelReset(): void
    {
        $this->showResetConfirmation = false;
    }

    public function confirmReset(): void
    {
        $this->showResetConfirmation = false;

        $user = auth()->user();
        $session = $this->currentSession();

        if (! $user || ! $session) {
            return;
        }

        try {
            $sessionId = Cache::lock(
                'imnehnet:ctf:session-lifecycle:'.$session->getKey(),
                2100
            )->block(15, function () use ($user): ?int {
                $session = $this->currentSession();

                if (! $session
                    || (int) $session->user_id !== (int) $user->getKey()
                    || ! in_array($session->status, [
                        LabSessionStatus::Ready,
                        LabSessionStatus::Running,
                        LabSessionStatus::Completed,
                    ], true)) {
                    return null;
                }

                if (Cache::has('imnehnet:terminal-hold:'.$session->id)) {
                    throw new \RuntimeException('Operasi power masih diproses.');
                }
                app(TerminalService::class)->closeOwnedLab($session);
                $session->forceFill([
                    'status' => LabSessionStatus::Resetting,
                    'last_error' => null,
                ])->save();

                return (int) $session->getKey();
            });

            if ($sessionId === null) {
                return;
            }

            Queue::push(new ResetLabSession($sessionId));

            Notification::make()
                ->title('Reset Lab dijadwalkan')
                ->body('Skenario akan dipulihkan dan progres direset ke 0/6.')
                ->success()
                ->send();
        } catch (Throwable $exception) {
            report($exception);

            Notification::make()
                ->title('Gagal menjadwalkan Reset')
                ->danger()
                ->send();
        }
    }

    // IMNEHNET_DUAL_TERMINAL_V1
    #[Locked]
    public array $dualTerminal = [];

    #[Locked]
    public array $dualTerminalErrors = [];

```

**Cuplikan source — [my-labs.blade.php · 274–300](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/my-labs.blade.php#L274-L300)**

```blade
                <h2 id="delete-lab-title" class="text-xl font-bold">Delete Lab?</h2>
                <p class="mt-3 text-sm leading-6 text-gray-300">
                    Kedua container (victim dan attacker) akan dihapus permanen.
                    Riwayat objective tetap tersimpan. Kuota baru tersedia setelah
                    penghapusan infrastruktur berhasil diverifikasi.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" wire:click="cancelDelete"
                            class="rounded-lg bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-rose-700">
                        Cancel
                    </button>
                    <button type="button" wire:click="confirmDelete" wire:loading.class="opacity-50 cursor-wait" wire:target="confirmDelete"
                            wire:loading.attr="disabled" wire:target="confirmDelete"
                            class="rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-gray-950 hover:bg-gray-200">
                        <span wire:loading.remove wire:target="confirmDelete">Confirm Delete</span><span wire:loading.inline wire:target="confirmDelete">Deleting...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showStopConfirmation)
        <div class="fixed inset-0 z-[100] flex items-center justify-center bg-black/65 p-4 backdrop-blur-md">
            <div role="dialog" aria-modal="true" aria-labelledby="stop-lab-title"
                 class="w-full max-w-md rounded-2xl border border-white/10 bg-gray-900 p-6 text-white shadow-2xl">
                <h2 id="stop-lab-title" class="text-xl font-bold">Stop Lab?</h2>
                <p class="mt-3 text-sm leading-6 text-gray-300">
```

### 2.11 Dual terminal

![Terminal Attacker dan Victim yang benar-benar terhubung.](../../images/04-student/02-my-labs/11-dual-terminal.png)

*Bukti: `11-dual-terminal.png` — Terminal Attacker dan Victim yang benar-benar terhubung.*

**Fungsi dan mekanisme implementasi**

connectLabTerminals memeriksa user aktif, sesi milik akun, allowsTerminal dan terminal-hold. Loop memeriksa owner tiap environment lalu membuka purpose sandbox melalui service. Error per role ditangani sendiri; satu berhasil bukan berarti dua Connected. Embed ticket/cookie berumur terbatas, dan URL/token harus disensor.

**Cuplikan source — [MyLabs.php · 408–455](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/MyLabs.php#L408-L455)**

```php
    public function connectLabTerminals(): void
    {
        $lab = $this->currentSession();
        $user = auth()->user();
        if (! $user || ! $user->isActive() || ! $lab
            || (int) $lab->user_id !== (int) $user->getKey()
            || ! $lab->status->allowsTerminal()
            || Cache::has('imnehnet:terminal-hold:'.$lab->id)) {
            $this->dualTerminal = [];
            $this->dualTerminalErrors = ['general' => 'Lab belum siap untuk terminal.'];

            return;
        }

        $service = app(TerminalService::class);
        $this->dualTerminalErrors = [];
        foreach (['attacker' => $lab->attackerEnvironment, 'victim' => $lab->victimEnvironment] as $role => $environment) {
            if (! $environment || (int) $environment->user_id !== (int) $user->getKey()) {
                $this->dualTerminalErrors[$role] = 'Environment tidak tersedia atau bukan milik pengguna.';
                unset($this->dualTerminal[$role]);

                continue;
            }
            try {
                $terminal = $service->open($user, $environment, 'sandbox');
                $ticket = $service->embedTicketFor($terminal);
                $url = $service->browserUrl($terminal);
                if (! $ticket || ! $url) {
                    throw new \RuntimeException('Embed terminal belum tersedia.');
                }
                Cookie::queue(cookie(
                    AdminTerminalService::embedCookieName((int) $terminal->ttyd_port),
                    $ticket,
                    max(1, (int) ceil(($terminal->expires_at->getTimestamp() - time()) / 60)),
                    '/embed/', null, request()->isSecure(), true, false, 'Lax'
                ));
                $this->dualTerminal[$role] = ['id' => (string) $terminal->id, 'url' => $url];
            } catch (Throwable $error) {
                $reference = (string) Str::uuid();
                Log::error('My Labs embedded terminal '.$reference, [
                    'lab_session_id' => $lab->id, 'role' => $role,
                    'user_id' => $user->id, 'exception' => $error,
                ]);
                unset($this->dualTerminal[$role]);
                $this->dualTerminalErrors[$role] = 'Gagal menghubungkan terminal. Ref: '.$reference;
            }
        }
    }
```

**Cuplikan source — [my-labs-active.blade.php · 423–460](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/partials/my-labs-active.blade.php#L423-L460)**

```blade
            <h2 class="la-section-title">Container Terminals</h2>
            <p class="la-objective-note">LAB-ATK dan LAB-ENV terhubung langsung ke container milik sesi ini.</p>
            @if (! empty($this->dualTerminalErrors['general']))
                <p role="alert" class="la-objective-note">{{ $this->dualTerminalErrors['general'] }}</p>
            @endif
            <div class="la-terminal-grid">
                @foreach (['attacker' => ['LAB-ATK (Attacker)', $attacker], 'victim' => ['LAB-ENV (Victim)', $victim]] as $role => [$label, $environment])
                    <div class="la-terminal-card">
                        <div class="la-terminal-head"><div><strong>{{ $label }}</strong><small>{{ $environment?->container_name ?? 'Not assigned' }}</small></div>

                            {{-- IMNEHNET_TERMINAL_TOOLBAR_V2 --}}
                            <div class="la-terminal-tools">
                                <span class="la-runtime">
                                    {{ isset($this->dualTerminal[$role]) ? 'Connected' : 'Not connected' }}
                                </span>

                                <button
                                    type="button"
                                    class="la-terminal-icon-btn"
                                    title="Reconnect {{ $label }}"
                                    aria-label="Reconnect {{ $label }}"
                                    wire:click="connectLabTerminals"
                                    wire:loading.attr="disabled"
                                    wire:target="connectLabTerminals"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg"
                                         width="17" height="17" viewBox="0 0 24 24"
                                         fill="none" stroke="currentColor"
                                         stroke-width="2" stroke-linecap="round"
                                         stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 11a8.1 8.1 0 0 0-15.5-2M4 4v5h5"/>
                                        <path d="M4 13a8.1 8.1 0 0 0 15.5 2M20 20v-5h-5"/>
                                    </svg>
                                </button>

                                <button
                                    type="button"
                                    class="la-terminal-icon-btn"
```

### 2.12 Reset/Delete confirmation

![Dialog Reset/Delete sebelum confirm.](../../images/04-student/02-my-labs/12-reset-delete-confirmation.png)

*Bukti: `12-reset-delete-confirmation.png` — Dialog Reset/Delete sebelum confirm.*

**Fungsi dan mekanisme implementasi**

Reset/Delete memiliki request, cancel dan confirm terpisah. Modal Blade meminta persetujuan; backend tetap memeriksa sesi pemilik dan state, mendelegasikan operasi ke service. Reset dapat rebuild resource dan Delete berpotensi menghapus data. Gunakan Cancel pada screenshot; jangan memicu aksi destruktif pada lab yang masih dipakai.

**Cuplikan source — [MyLabs.php · 182–277](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/app/Filament/Pages/MyLabs.php#L182-L277)**

```php
    public function requestDelete(): void
    {
        if ($this->currentSession() === null) {
            return;
        }

        $this->showDeleteConfirmation = true;
    }

    public function cancelDelete(): void
    {
        $this->showDeleteConfirmation = false;
    }

    public function confirmDelete(): void
    {
        $this->showDeleteConfirmation = false;

        $user = auth()->user();

        if ($user === null) {
            return;
        }

        try {
            $sessionId = Cache::lock(
                'imnehnet:ctf:user-start:'.$user->getKey(),
                60
            )->block(15, function () use ($user): ?int {
                $session = $this->currentSession();

                if (
                    $session === null
                    || (int) $session->user_id !== (int) $user->getKey()
                    || $session->status === LabSessionStatus::Deleted
                ) {
                    return null;
                }

                return Cache::lock(
                    'imnehnet:ctf:session-lifecycle:'.$session->getKey(),
                    2100
                )->block(15, function () use ($session, $user): ?int {
                    $session->refresh();

                    if (
                        (int) $session->user_id !== (int) $user->getKey()
                        || $session->status === LabSessionStatus::Deleted
                    ) {
                        return null;
                    }

                    if ($session->status === LabSessionStatus::Deleting) {
                        return null;
                    }

                    if ($session->status !== LabSessionStatus::Deleted) {
                        $session->forceFill([
                            'status' => LabSessionStatus::Deleting,
                            'last_error' => null,
                        ])->save();
                    }

                    return (int) $session->getKey();
                });
            });

            if ($sessionId === null) {
                return;
            }

            ProvisioningTimeline::record($sessionId, 'delete-queued', 'Delete diterima. Menunggu worker; permintaan ganda ditolak.');
            Queue::push(new DeleteLabSession($sessionId));

            Notification::make()
                ->title('Penghapusan lab dijadwalkan')
                ->body('Kuota tetap 1/1 sampai kedua container berhasil dihapus.')
                ->success()
                ->send();
        } catch (Throwable $exception) {
            if (isset($sessionId) && $sessionId !== null) {
                LifecycleFailure::record($sessionId, 'Menjadwalkan Delete', $exception);
                LabSession::query()->whereKey($sessionId)->where('user_id', $user->id)
                    ->where('status', LabSessionStatus::Deleting->value)
                    ->update(['status' => LabSessionStatus::Failed->value]);
            }
            report($exception);

            Notification::make()
                ->title('Gagal menjadwalkan Delete')
                ->body('Lab tetap tercatat. Coba lagi atau hubungi administrator.')
                ->danger()
                ->send();
        }
    }

```

**Cuplikan source — [my-labs.blade.php · 274–339](https://github.com/Alief1150/imnehnet-iac/blob/891d54256e4e6a687b16a769d81687e14a42a281/webportal/resources/views/filament/pages/my-labs.blade.php#L274-L339)**

```blade
                <h2 id="delete-lab-title" class="text-xl font-bold">Delete Lab?</h2>
                <p class="mt-3 text-sm leading-6 text-gray-300">
                    Kedua container (victim dan attacker) akan dihapus permanen.
                    Riwayat objective tetap tersimpan. Kuota baru tersedia setelah
                    penghapusan infrastruktur berhasil diverifikasi.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" wire:click="cancelDelete"
                            class="rounded-lg bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-rose-700">
                        Cancel
                    </button>
                    <button type="button" wire:click="confirmDelete" wire:loading.class="opacity-50 cursor-wait" wire:target="confirmDelete"
                            wire:loading.attr="disabled" wire:target="confirmDelete"
                            class="rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-gray-950 hover:bg-gray-200">
                        <span wire:loading.remove wire:target="confirmDelete">Confirm Delete</span><span wire:loading.inline wire:target="confirmDelete">Deleting...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showStopConfirmation)
        <div class="fixed inset-0 z-[100] flex items-center justify-center bg-black/65 p-4 backdrop-blur-md">
            <div role="dialog" aria-modal="true" aria-labelledby="stop-lab-title"
                 class="w-full max-w-md rounded-2xl border border-white/10 bg-gray-900 p-6 text-white shadow-2xl">
                <h2 id="stop-lab-title" class="text-xl font-bold">Stop Lab?</h2>
                <p class="mt-3 text-sm leading-6 text-gray-300">
                    Akses jaringan lab akan dinonaktifkan sementara.
                    Kedua container dihentikan dan progres objective dipertahankan.
                    Gunakan Resume untuk melanjutkan.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" wire:click="cancelStop"
                        class="rounded-lg bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white">
                        Cancel
                    </button>
                    <button type="button" wire:click="stopLab" wire:loading.class="opacity-50 cursor-wait" wire:target="stopLab"
                        wire:loading.attr="disabled" wire:target="stopLab"
                        class="rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-gray-950">
                        <span wire:loading.remove wire:target="stopLab">Confirm Stop</span><span wire:loading.inline wire:target="stopLab">Stopping...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showResetConfirmation)
        <div class="fixed inset-0 z-[100] flex items-center justify-center bg-black/65 p-4 backdrop-blur-md">
            <div role="dialog" aria-modal="true" aria-labelledby="reset-lab-title"
                 class="w-full max-w-md rounded-2xl border border-white/10 bg-gray-900 p-6 text-white shadow-2xl">
                <h2 id="reset-lab-title" class="text-xl font-bold">Reset Lab?</h2>
                <p class="mt-3 text-sm leading-6 text-gray-300">
                    Skenario akan dipulihkan dan progres objective kembali menjadi 0/6.
                    Evidence penyelesaian sebelumnya akan dibersihkan.
                    Kedua container tidak dihapus oleh aksi ini.
                </p>
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" wire:click="cancelReset"
                        class="rounded-lg bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white">
                        Cancel
                    </button>
                    <button type="button" wire:click="confirmReset" wire:loading.class="opacity-50 cursor-wait" wire:target="confirmReset"
                        wire:loading.attr="disabled" wire:target="confirmReset"
                        class="rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-gray-950">
                        <span wire:loading.remove wire:target="confirmReset">Confirm Reset</span><span wire:loading.inline wire:target="confirmReset">Resetting...</span>
                    </button>
```

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Pengelolaan lab praktikum dapat digunakan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| STD-LAB-01 | Akses My Labs | Route /student/my-labs tersedia. | Route lolos audit. | PASS — implementasi |
| STD-LAB-02 | Start Lab | Kontrol terhubung ke startLab(). | Binding dan handler lolos pemeriksaan. | PASS — implementasi |
| STD-LAB-03 | Antrean provisioning | UI membedakan Creating dan Provisioning. | Partial waiting room dan progress tersedia. | PASS — implementasi |
| STD-LAB-04 | Workspace Ready | Lab siap memiliki pasangan resource. | Riwayat proyek mencatat Guided CTF berhasil dijalankan dengan environment praktikum. | PASS — runtime |
| STD-LAB-05 | Stop/Resume | Kontrol terhubung ke handler lifecycle. | Binding stopLab dan resumeLab lolos audit. | PASS — implementasi |
| STD-LAB-06 | Reset/Delete | Konfirmasi terhubung ke handler sesuai aksi. | Binding confirmReset dan confirmDelete lolos audit. | PASS — implementasi |
| STD-LAB-07 | Open Workspace | Kontrol membuka workspace sesi. | Binding openWorkspace lolos pemeriksaan. | PASS — implementasi |
| STD-LAB-08 | Dual Terminal | Service memeriksa ownership dan status sesi sebelum membuka terminal. | Handler connectLabTerminals dan validasi owner tersedia. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).

## Integrasi Admin dan Student Stop/Resume

Admin Stop dan Student Stop menggunakan shared lifecycle lock untuk mencegah operasi power berjalan bersamaan.

Admin memperbarui status LabSession setelah kedua container dan kebijakan jaringan berhasil diverifikasi. Pemanggilan save() memicu syncActiveTimer() pada model LabSession.

[Source OperateStudentPairRuntime.php L42-L48](https://github.com/Alief1150/imnehnet-iac/blob/dcc3a370fa1e865a9dfe0d8f73457ddf2b99dd5f/webportal/app/Jobs/OperateStudentPairRuntime.php#L42-L48)

```php
            // IMNEHNET_ADMIN_STUDENT_RUNTIME_SYNC_V1
            // Shared lock with Student Stop/Resume worker.
            Cache::lock(
                'imnehnet:ctf:session-lifecycle:'.$this->sessionId,
                1200
            )->block(30, function () use ($manager): void {
            $session = LabSession::find($this->sessionId);
```

[Source OperateStudentPairRuntime.php L169-L188](https://github.com/Alief1150/imnehnet-iac/blob/dcc3a370fa1e865a9dfe0d8f73457ddf2b99dd5f/webportal/app/Jobs/OperateStudentPairRuntime.php#L169-L188)

```php
                // Publish the Student session status only after BOTH
                // Incus instances and the network policy are verified.
                $session->refresh();
                if (!in_array($session->status, [
                    LabSessionStatus::Ready,
                    LabSessionStatus::Running,
                    LabSessionStatus::Stopped,
                    LabSessionStatus::Completed,
                ], true)) {
                    throw new RuntimeException(
                        'LabSession changed during power operation.'
                    );
                }

                $session->forceFill([
                    'status' => $desired === 'RUNNING'
                        ? LabSessionStatus::Ready
                        : LabSessionStatus::Stopped,
                    'last_error' => null,
                ])->save();
```

Student Stop/Resume juga menyimpan status LabSession melalui model Eloquent.

[Source ChangePairedLabPower.php L89-L93](https://github.com/Alief1150/imnehnet-iac/blob/dcc3a370fa1e865a9dfe0d8f73457ddf2b99dd5f/webportal/app/Jobs/ChangePairedLabPower.php#L89-L93)

```php
                    if ($this->start) {
                        app(AttackerTools::class)->ensure($s);
                        $firewall->permit($s);
                    }
                    $s->forceFill(['status' => $this->start ? LabSessionStatus::Ready : LabSessionStatus::Stopped, 'last_error' => null])->save();
```

| Operasi | Perilaku timer |
|---|---|
| Admin Stop | Durasi dibekukan setelah operasi berhasil |
| Admin Start | Melanjutkan durasi aktif sebelumnya |
| Student Stop | Durasi dibekukan |
| Student Resume | Melanjutkan durasi aktif sebelumnya |

Sesi dengan completed_at tetap memiliki durasi hasil CTF yang dibekukan; sejak V4.3.3 Dashboard menghitung penggunaan lab setelah CTF secara terpisah.

**Validasi V4.3.3:** operator mengonfirmasi browser Admin Stop/Start PASS; pencatatan pasca-CTF diuji 10/10.

Pembaruan timer V4.3.3: [mekanisme, cuplikan source, dan bukti pengujian Dashboard](./01-dashboard.md#pembaruan-v433---penggunaan-lab-setelah-ctf). Source model: [bfecf26](https://github.com/Alief1150/imnehnet-iac/commit/bfecf260530a4a83c0f3caa082fd57cdeb55124d).
