# Admin Terminal — Dokumentasi Implementasi Webportal IMNEHNET

**Penanggung jawab:** Septihadi Malik — Portal Developer  
**Tahap:** 03 — Admin Panel  
**Sumber:** Repository `Alief1150/imnehnet-iac`, branch `main` (audit 23 November 2026)  
**Status:** Implementasi terverifikasi pada source final; bukti end-to-end dan screenshot menyusul.

## 1. Deskripsi dan fungsi modul

Halaman Admin Terminal menyediakan pemilihan target node, pembukaan/penutupan sesi administratif, dan tampilan browser terminal hanya ketika sesi valid tersedia.

Modul dibuat dengan **Filament/Livewire PHP** untuk state, pengambilan data, otorisasi dan aksi backend, serta **Blade** untuk presentasi dan interaksi `wire:click`/`wire:poll`. Kode di bawah merupakan baris dari source asli dengan **komentar tambahan untuk penjelasan**, bukan file lengkap yang dapat langsung ditempel.

## 2. Penjelasan Fungsi Halaman dan Implementasi Kode

### 2.1 Pemilihan Target Terminal

<sub>Implementasi: `Terminal.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php#L67-L79)</sub>

```php
// PENJELASAN: State node pilihan dapat dipertahankan melalui URL.
    #[Url(as: 'target')]
    public string $selectedAdminTarget = 'iaas-mgmt';

    /**
     * Open a shell on the selected node.
     *
     * Every refusal is turned into a message on the page rather than an exception,
     * because the refusals are the expected cases here: an unprivileged role, a node
     * that will not answer, a slot that is already in use. A stack trace for any of
     * those tells an operator nothing they can act on.
     */
    public function openAdminSession(): void
    {
```

<sub>Kode asli:</sub> [Terminal.php — baris 67–79](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php#L67-L79).

**Fungsi dan alasan:** State node pilihan dapat dipertahankan melalui URL. Method/properti PHP memproses data di server. Nama variabel pada cuplikan perlu dibaca bersama class dan service yang dipanggil.

### 2.2 Tampilan Terminal Admin dan Panel Target

<sub>Implementasi: `terminal-admin.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/terminal-admin.blade.php#L13-L25)</sub>

```blade
{{-- PENJELASAN: Blade membaca daftar target, sesi dan alamat terminal dari PHP. --}}
    @php
        $targets = collect($this->adminTargets());
        $selected = $targets->firstWhere('key', $this->selectedAdminTarget) ?? $targets->first();
        $session = $this->adminSession();
        $state = $this->adminSessionState();
        $url = $this->adminUrl();
        $embedUrl = $this->adminEmbedUrl();
        $frameSrc = $this->adminEmbedFrameSrc();
        $browserAccess = (bool) config('infrastructure.terminal.browser_access_enabled');
    @endphp

    <div class="space-y-5">
        <section class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-gray-900">
```

<sub>Kode asli:</sub> [terminal-admin.blade.php — baris 13–25](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/terminal-admin.blade.php#L13-L25).

**Fungsi dan alasan:** Blade membaca daftar target, sesi dan alamat terminal dari PHP. Elemen Blade bertanggung jawab menampilkan UI atau mengirim event ke method Livewire; keputusan akses dan efek sistem tetap berada di PHP.

### 2.3 Status Sesi dan Embedded Terminal

<sub>Implementasi: `terminal-admin.blade.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/terminal-admin.blade.php#L95-L107)</sub>

```blade
{{-- PENJELASAN: Tombol Open memanggil Livewire, bukan membuka shell langsung. --}}
                             depends on an earlier selection round trip having applied. --}}
                        <button type="button" wire:click="openAdminSessionFor('{{ $target['key'] }}')"
                                wire:key="admin-terminal-open-{{ $target['key'] }}"
                                wire:loading.attr="disabled"
                                title="Open a shell on {{ $target['name'] }} now"
                                class="mt-1.5 inline-flex h-7 w-full items-center justify-center gap-1.5 rounded-lg border border-teal-600/30 bg-teal-600/10 px-3 text-[11px] font-semibold text-teal-700 hover:bg-teal-600/20 disabled:opacity-60 dark:text-teal-300 dark:hover:bg-teal-500/20">
                            {!! \App\Support\Lucide::html('terminal') !!}
                            Open shell
                        </button>

                        @if ($this->hasAdminSession($target['key']))
                            <button type="button" wire:click="closeAdminSessionFor('{{ $target['key'] }}')"
                                    wire:key="admin-terminal-close-{{ $target['key'] }}"
```

<sub>Kode asli:</sub> [terminal-admin.blade.php — baris 95–107](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/terminal-admin.blade.php#L95-L107).

**Fungsi dan alasan:** Tombol Open memanggil Livewire, bukan membuka shell langsung. Elemen Blade bertanggung jawab menampilkan UI atau mengirim event ke method Livewire; keputusan akses dan efek sistem tetap berada di PHP.

### 2.4 Membuka Sesi Terminal yang Terotorisasi

<sub>Implementasi: `Terminal.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php#L90-L102)</sub>

```php
// PENJELASAN: Handler PHP menyiapkan pembukaan sesi dan pemeriksaan target.
     */
    public function openAdminSessionFor(string $node): void
    {
        $allowed = collect($this->adminTargets())->pluck('key');

        if (! $allowed->contains($node)) {
            $this->deny();

            return;
        }

        $this->selectedAdminTarget = $node;

```

<sub>Kode asli:</sub> [Terminal.php — baris 90–102](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php#L90-L102).

**Fungsi dan alasan:** Handler PHP menyiapkan pembukaan sesi dan pemeriksaan target. Method/properti PHP memproses data di server. Nama variabel pada cuplikan perlu dibaca bersama class dan service yang dipanggil.

### 2.5 Menutup atau Mengakhiri Sesi Terminal

<sub>Implementasi: `Terminal.php` · [kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php#L317-L329)</sub>

```php
// PENJELASAN: Sumber iframe ditentukan berdasarkan sesi backend.
     */
    public function adminEmbedFrameSrc(): ?string
    {
        $url = $this->adminEmbedUrl();

        if ($url === null) {
            return null;
        }

        return $url.'?'.http_build_query(AdminTerminalService::terminalPreferences());
    }

    /**
```

<sub>Kode asli:</sub> [Terminal.php — baris 317–329](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php#L317-L329).

**Fungsi dan alasan:** Sumber iframe ditentukan berdasarkan sesi backend. Method/properti PHP memproses data di server. Nama variabel pada cuplikan perlu dibaca bersama class dan service yang dipanggil.

## 3. Alur penggunaan

1. Administrator masuk ke panel **Admin** dengan akun yang memiliki izin.
2. Halaman Filament memuat data yang diperlukan dari service atau model.
3. Blade menampilkan nilai/status; tombol dan filter mengirim event Livewire jika tersedia.
4. Server memverifikasi permintaan dan mengembalikan hasil; status operasi harus diperiksa melalui data aktual.


## Implementasi dan Interaksi Terminal

### Alur lengkap Open Shell, penutupan sesi, dan service terminal

Tombol **Open shell** tidak sama dengan tautan **Open Terminal Fullscreen**. Tombol Open shell memicu pembuatan/mengambil sesi backend, sedangkan Fullscreen membuka konsol ttyd yang URL-nya tersedia setelah sesi berhasil dan embed ticket valid. Mengklik kartu target saja tidak menjalankan shell. UI menyediakan penutupan sesi secara terpisah.

**Urutan:** pilih target melalui tombol per-node → Livewire validasi node → service validasi user → audit permintaan → reconnect/create proses terminal → persist sesi dan ticket → embed frame → opsi fullscreen atau Close.

#### Tombol dan state Blade

**Open shell di Blade.** `wire:click` memanggil `openAdminSessionFor` menggunakan key node pada kartu. `wire:loading.attr` menonaktifkan tombol selama request. `wire:target` memastikan `Connecting...` hanya muncul untuk target yang sedang diproses. Tombol `Close` ditampilkan secara kondisional ketika sesi aktif.

```blade

                        {{-- Beside the card, never inside it: a button in a button is
                             invalid markup, and the inner click would also select. One
                             click opens that node's shell directly, so a shell never
                             depends on an earlier selection round trip having applied. --}}
                        <button type="button" wire:click="openAdminSessionFor('{{ $target['key'] }}')"
                                wire:key="admin-terminal-open-{{ $target['key'] }}"
                                wire:loading.attr="disabled"
                                wire:target="openAdminSessionFor('{{ $target['key'] }}')"
                                title="Open a shell on {{ $target['name'] }} now"
                                class="mt-1.5 inline-flex h-7 w-full items-center justify-center gap-1.5 rounded-lg border border-teal-600/30 bg-teal-600/10 px-3 text-[11px] font-semibold text-teal-700 hover:bg-teal-600/20 disabled:opacity-60 dark:text-teal-300 dark:hover:bg-teal-500/20">
                            {!! \App\Support\Lucide::html('terminal') !!}
                            <span wire:loading.remove wire:target="openAdminSessionFor('{{ $target['key'] }}')">Open shell</span>
                            <span wire:loading wire:target="openAdminSessionFor('{{ $target['key'] }}')">Connecting...</span>
                        </button>

                        @if ($this->hasAdminSession($target['key']))
                            <button type="button" wire:click="closeAdminSessionFor('{{ $target['key'] }}')"
                                    wire:key="admin-terminal-close-{{ $target['key'] }}"
                                    wire:loading.attr="disabled"
                                    wire:target="closeAdminSessionFor('{{ $target['key'] }}')"
                                    title="Close the shell on {{ $target['name'] }}"
                                    class="mt-1.5 inline-flex h-7 w-full items-center justify-center gap-1.5 rounded-lg border border-gray-300 px-3 text-[11px] font-semibold text-gray-600 hover:bg-gray-50 disabled:opacity-60 dark:border-white/15 dark:text-gray-300 dark:hover:bg-white/5">
                                {!! \App\Support\Lucide::html('trash') !!}
                                <span wire:loading.remove wire:target="closeAdminSessionFor('{{ $target['key'] }}')">Close</span>
                                <span wire:loading wire:target="closeAdminSessionFor('{{ $target['key'] }}')">Closing...</span>
                            </button>
                        @endif
                    </div>
                    @endforeach
                </div>
```

**[Buka kode asli `resources/views/filament/pages/terminal-admin.blade.php` — L112–L142](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/terminal-admin.blade.php#L112-L142)**

#### Handler PHP/Livewire

**Alur Livewire.** Method memvalidasi key node terhadap `adminTargets()`, memilih target, kemudian memanggil `openAdminSessionOn`. Method internal memastikan user login, meminta service membuka sesi, membuat embed ticket, lalu menampilkan notifikasi sukses atau pesan kesalahan.

```php
    public function openAdminSessionFor(string $node): void
    {
        $allowed = collect($this->adminTargets())->pluck('key');

        if (! $allowed->contains($node)) {
            $this->deny();

            return;
        }

        $this->selectedAdminTarget = $node;

        $this->openAdminSessionOn($node);
    }

    /**
     * Open a shell on a node key the caller has already decided.
     *
     * Every refusal is turned into a message on the page rather than an exception,
     * because the refusals are the expected cases here: an unprivileged role, a node
     * that will not answer, a slot that is already in use. A stack trace for any of
     * those tells an operator nothing they can act on.
     */
    private function openAdminSessionOn(string $nodeKey): void
    {
        $user = auth()->user();

        if ($user === null) {
            $this->deny();

            return;
        }

        try {
            $service = app(AdminTerminalService::class);
            $session = $service->open($user, $nodeKey);

            $this->rememberEmbedTicket($service, $session);

            Notification::make()
                ->title('Shell opened')
                ->body(sprintf('Connected to %s as %s.', $session->target_node, $session->shell_user))
                ->success()
                ->send();
        } catch (Throwable $exception) {
            Notification::make()
                ->title('Could not open a shell')
                ->body($exception->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }

    /**
     * Close this person's live shell on the selected node.
     */
```

**[Buka kode asli `app/Filament/Pages/Terminal.php` — L91–L147](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php#L91-L147)**

#### Service otorisasi, audit, dan sesi

**Alur service.** Service menjalankan `assertMayOperate` untuk role/otorisasi, mengidentifikasi node, menulis audit aktivitas `requested`, melakukan reconnect jika sesi masih hidup, atau menyiapkan port/credential/PID bagi sesi baru. Proses belum selesai pada cuplikan: pencatatan `TerminalSession`, grant ticket, dan penanganan kegagalan dilanjutkan pada source.

```php
    public function open(User $user, string $nodeKey): TerminalSession
    {
        $this->assertMayOperate($user);

        $node = $this->node($nodeKey);

        // Before the shell exists. A log written only on success contains nothing about
        // the attempts that failed, which are the ones worth reading.
        $this->activity->record(
            actor: $user,
            action: self::ACTION_OPEN,
            resource: null,
            status: 'requested',
            description: sprintf('Requested an administrative shell on %s.', $node['label']),
        );

        $existing = TerminalSession::query()
            ->where('user_id', $user->getKey())
            ->where('target_kind', 'node')
            ->where('target_node', $node['key'])
            ->whereNull('closed_at')
            ->orderByDesc('created_at')
            ->first();

        // Reconnect reuses the existing PTY, preserving shell history and running tasks.
        if ($existing && $this->isConnected($existing)) {
            return $existing;
        }
        if ($existing) {
            $this->close($existing);
        }

        $port = $this->reservePort();
        $credential = bin2hex(random_bytes(self::CREDENTIAL_BYTES));
        $pid = $this->spawn($node, $port);

        try {
            $session = TerminalSession::query()->create([
            'user_id' => $user->getKey(),
            'lab_environment_id' => null,
            'target_kind' => 'node',
            'target_node' => $node['key'],
            'container_name' => null,
            'pid' => (string) $pid,
            'ttyd_port' => (string) $port,
            'credential' => $credential,
            'shell_uid' => null,
            'shell_user' => $this->loginName($node),
            'expires_at' => Carbon::now()->addMinutes(self::SESSION_MINUTES),
            ]);

            $this->slotAuth()->grant($port, $credential);
            $this->embedTickets()->issue($port);
        } catch (Throwable $exception) {
            // No orphaned shell when the database or grant file fails.
            $this->terminate($pid);
            if (isset($session)) {
                $session->forceFill(['closed_at' => Carbon::now()])->save();
            }
```

**[Buka kode asli `app/Services/Terminal/AdminTerminalService.php` — L163–L221](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/Terminal/AdminTerminalService.php#L163-L221)**

**Kontrol keamanan:** akses terminal administratif bersifat istimewa. Keberhasilan klik tombol harus dibuktikan dengan audit log, status sesi, batasan role, dan hasil koneksi pada node uji; kegagalan tidak boleh disamarkan sebagai sesi terbuka. Jangan membuka shell produksi hanya untuk dokumentasi screenshot.

### Pemetaan tombol, aksi, dan handler

| Kontrol pada halaman | Handler atau state | Penjelasan alur dan hasil |
|---|---|---|
| **Open shell** | `openAdminSessionFor` | Node spesifik dikirim dari kartu ke Livewire, divalidasi terhadap target yang diizinkan, kemudian operasi diteruskan ke AdminTerminalService untuk otorisasi, audit, port, proses ttyd, dan penyimpanan sesi. |
| **Connecting...** | `wire:loading` | Indikator loading selama request, bukan tanda bahwa koneksi shell sudah berhasil. |
| **Close** | `closeAdminSessionFor` | Menutup sesi pada node terkait melalui handler dan service; pelepasan listener, kredensial, dan ticket harus sukses. |
| **Fullscreen** | `adminEmbed` | Tautan/akses fullscreen bergantung pada status sesi dan URL embed yang sudah valid; tidak membuat shell baru. |


**Cara membaca interaksi:** atribut `wire:click` menjalankan method komponen Livewire melalui request server; `wire:model` mengikat input dan properti; `wire:loading` hanya mencerminkan request masih diproses. Jika terjadi error, status aktual harus mengikuti respons backend, bukan hanya perubahan tampilan.

## 4. Screenshot yang dibutuhkan

Upload ke folder `jobdesc/Portal-Developer/images/03-admin/02-terminal/`:

![Gambar 1 — Terminal](../../images/03-admin/02-terminal/01-terminal-overview.png)

*Gambar 1. Terminal: terminal overview.*

![Gambar 2 — Terminal](../../images/03-admin/02-terminal/02-terminal-target.png)

*Gambar 2. Terminal: terminal target.*

![Gambar 3 — Terminal](../../images/03-admin/02-terminal/03-terminal-session.png)

*Gambar 3. Terminal: terminal session.*

![Gambar 4 — Terminal](../../images/03-admin/02-terminal/04-terminal-status.png)

*Gambar 4. Terminal: terminal status.*

## 5. Pengujian dan batasan

### Tujuan dan Lingkungan Pengujian

Memastikan implementasi modul dapat ditelusuri dari route Laravel/Filament ke class PHP, tampilan Blade, serta metode/aksi backend yang digunakan. Pengujian berlangsung di **IAAS-MGMT** pada **23 November 2026** menggunakan aplikasi `/home/iaas/projects/webportal-iaas`. Metode berupa skrip **read-only** yang melakukan bootstrap Laravel, inspeksi method/source, dan membaca database bila relevan.

### Tabel Hasil Pengujian

| ID | Skenario pemeriksaan | Kriteria keberhasilan | Hasil aktual dari terminal | Status |
|---|---|---|---|---|
| AD-TM-01 | Route Terminal | GET `/admin/terminal` dan Blade terdaftar | Route, class Terminal, dan Blade tersedia | PASS |
| AD-TM-02 | Tombol Open Shell | Binding `wire:click` menunjuk ke handler publik | `openAdminSessionFor()` tersedia dan binding cocok | PASS |
| AD-TM-03 | Tombol Close Shell | Binding `wire:click` menunjuk ke handler publik | `closeAdminSessionFor()` tersedia dan binding cocok | PASS |
| AD-TM-04 | State terminal | Method adminSession, adminTargets, adminEmbedUrl ditemukan | Method tersedia; indikator referensi service ditemukan | PASS |
| AD-TM-05 | Feedback loading | Blade memiliki indikator request berlangsung | `wire:loading` ditemukan | PASS |

**Interpretasi status:** **PASS** berarti pemeriksaan implementasi yang tercantum benar-benar lolos pada terminal. Ini **bukan** hasil klik dan eksekusi operasi produksi.

### Bukti dan Pembahasan

**Rekap Admin Panel V2:** 10 modul **PASS**, 146 pemeriksaan **PASS**, 0 FAIL; angka 146 adalah akumulasi seluruh Admin, bukan jumlah khusus modul ini. Waktu output terminal **05:04:41** (waktu server). Bukti terstruktur: **[Transkrip ringkas pengujian IAAS-MGMT](../evidence/2026-11-23-iaas-mgmt-verification.md)**. File bukti mengutip keluaran hasil terminal yang diberikan operator, termasuk route, method, dan binding yang terdeteksi. Tautan source PHP/Blade terdapat pada bagian implementasi dan referensi dokumen ini.

**Analisis:** seluruh baris yang diuji memenuhi kriteria berupa ketersediaan route, file/class, dan keterhubungan UI–handler sebagaimana cakupan script. Tidak ditemukan kegagalan di dalam pemeriksaan tersebut.

### Batasan dan Tindak Lanjut

Pengujian ini **tidak** menekan tombol pada browser, menjalankan perubahan data, membuka sesi terminal, mengubah environment, atau memvalidasi seluruh output service secara end-to-end. Karena itu, aksi nyata tersebut tidak diklaim PASS. Bukti screenshot terminal lengkap yang disensor dapat dilampirkan saat penyusunan laporan akhir.


## 6. Kesimpulan

Struktur dan alur utama **Terminal** telah dijelaskan dengan 5 cuplikan source tertaut. Hasil verifikasi implementasi di IAAS-MGMT sudah tercatat PASS; bukti screenshot dan uji fungsional browser merupakan kategori bukti terpisah.


---


---

## Audit kelengkapan UI dan sumber kode — 30 November 2026

> Addendum ini melengkapi screenshot dan pemetaan komponen terhadap source GitHub `main`. Dokumen audit 23 November di atas dipertahankan sebagai bukti historis. Screenshot baru adalah **rencana bukti**, bukan bukti yang sudah diunggah. UI produksi dapat berbeda apabila server memiliki patch lokal yang belum dipush.

### Pemetaan fitur dan implementasi

Method openAdminSession, selectAdminTarget, closeAdminSession, rememberEmbedTicket dan statusFor mengatur target, izin dan state terminal.

**Source terkait:**

- [`app/Filament/Pages/Terminal.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php)
- [`resources/views/filament/pages/terminal-admin.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/terminal-admin.blade.php)

### Checklist screenshot lengkap

Simpan pada `jobdesc/Portal-Developer/images/03-admin/02-terminal/`. Nama di bawah sudah dibuat sebagai tautan gambar agar otomatis termuat jika berkas diunggah pada path yang tepat.

**1. Tampilan Terminal Admin** — `01-terminal-overview.png`

![ Tampilan Terminal Admin ](../../images/03-admin/02-terminal/01-terminal-overview.png)

**2. Pemilihan target** — `02-terminal-target.png`

![ Pemilihan target ](../../images/03-admin/02-terminal/02-terminal-target.png)

**3. Terminal aktif** — `03-terminal-session.png`

![ Terminal aktif ](../../images/03-admin/02-terminal/03-terminal-session.png)

**4. Status sesi** — `04-terminal-status.png`

![ Status sesi ](../../images/03-admin/02-terminal/04-terminal-status.png)

**Batasan:** Screenshot wajib berasal dari UI asli yang sesuai, bukan rekayasa; sensor data sensitif. Ketersediaan handler/source tidak otomatis membuktikan eksekusi end-to-end.


---

## Lampiran teknis: pembacaan kode PHP asli dan hubungan UI (30 November 2026)

**Metodologi:** setiap cuplikan PHP di bawah disalin langsung dari sumber `main` pada saat audit. Cuplikan adalah awal method (bukan keseluruhan implementasi); tautan **kode asli lengkap** berada tepat setelah penjelasan dan di indeks terakhir. Jangan menyamakan temuan kode dengan hasil uji end-to-end.

### 1. Pemilihan Environment Tujuan Terminal

<sub>Method PHP: `selectAdminTarget()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php)</sub>

`selectAdminTarget()` menentukan environment tujuan berdasarkan state pilihan, bukan shell bebas ke seluruh host.

**Cuplikan awal kode asli:**

```php

    public function selectAdminTarget(mixed $target): void
    {
        if (! auth()->user()?->canOperateInfrastructure()) {
            abort(403);
        }

        $allowed = collect($this->adminTargets())->pluck('key');

        // Refused, not fatal: a caller reaching this with anything but a declared
        // key is lost, and a 500 would not tell them which keys exist.
        if (! is_string($target) || ! $allowed->contains($target)) {
            abort(404);
```

**[Buka implementasi method dan kode lengkap di GitHub](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php#L501)**. Baca lanjutan body method untuk nilai return, dependency dan pengendalian error.

### 2. Membuka Sesi Terminal Admin

<sub>Method PHP: `openAdminSession()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php)</sub>

`openAdminSession()` adalah pintu operasi terminal; terminal perlu otorisasi dan sesi yang dapat dibuka sebelum URL/embed diberikan.

**Cuplikan awal kode asli:**

```php
     */
    public function openAdminSession(): void
    {
        $this->openAdminSessionOn($this->selectedAdminTarget);
    }

    /**
     * Open a shell on the named node, selecting it first.
     *
     * One click instead of select-then-open, so a shell never depends on an
     * earlier selection round trip having applied. The selection is set before
     * the shell exists: if the open fails, the panel shows that node with no
     * session and the reason, rather than some other node.
```

**[Buka implementasi method dan kode lengkap di GitHub](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php#L78)**. Baca lanjutan body method untuk nilai return, dependency dan pengendalian error.

### 3. Mengakhiri Sesi Terminal Admin

<sub>Method PHP: `closeAdminSession()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php)</sub>

`closeAdminSession()` mengakhiri sesi yang tercatat; closing UI tidak identik dengan menghentikan container.

**Cuplikan awal kode asli:**

```php
     */
    public function closeAdminSession(): void
    {
        $session = $this->adminSession();

        if ($session === null) {
            return;
        }

        app(AdminTerminalService::class)->close($session);
        $this->forgetEmbedTicket($session);

        Notification::make()
```

**[Buka implementasi method dan kode lengkap di GitHub](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php#L148)**. Baca lanjutan body method untuk nilai return, dependency dan pengendalian error.

### 4. Daftar Target yang Dapat Diakses Admin

<sub>Method PHP: `adminTargets()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php)</sub>

`adminTargets()` menyusun daftar target; pilihan target harus mengikuti kepemilikan dan kebijakan panel.

**Cuplikan awal kode asli:**

```php
     */
    public function adminTargets(): array
    {
        $fallback = collect([
            ['key' => 'iaas-mgmt', 'name' => 'IAAS-MGMT', 'role' => 'Management Plane'],
            ['key' => 'lab-env', 'name' => 'LAB-ENV', 'role' => 'Lab Compute'],
            ['key' => 'lab-atk', 'name' => 'LAB-ATK', 'role' => 'Attacker Plane'],
        ]);

        try {
            $hosts = collect(app(InfrastructureTopologyService::class)->topology()['hosts'] ?? []);

            return $fallback->map(function (array $target) use ($hosts): array {
```

**[Buka implementasi method dan kode lengkap di GitHub](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php#L463)**. Baca lanjutan body method untuk nilai return, dependency dan pengendalian error.

### 5. Indikator Status Terminal per Environment

<sub>Method PHP: `statusFor()` · [Buka kode asli lengkap](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php)</sub>

`statusFor()` mengembalikan indikator status untuk terminal/environment terkait.

**Cuplikan awal kode asli:**

```php
     */
    public function statusFor(LabEnvironment $environment): array
    {
        $service = app(TerminalService::class);

        if (! $environment->terminal_enabled && ! $this->isSandboxVictim($environment)) {
            return $this->state(
                'terminal_disabled',
                'NOT CONFIGURED',
                'neutral',
                'This environment has the terminal switched off.',
            );
        }
```

**[Buka implementasi method dan kode lengkap di GitHub](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php#L764)**. Baca lanjutan body method untuk nilai return, dependency dan pengendalian error.

### Alur antarlapisan dan validasi

1. **Halaman PHP/Filament** memperoleh data atau menerima action dan memeriksa akses pada server.
2. **Service/model** melakukan query atau operasi yang memang diperlukan; UI tidak boleh dianggap sumber kebenaran status.
3. **Blade/Livewire atau widget** menampilkan data, binding aksi dan status loading; perhatikan bahwa refresh UI tidak selalu berarti refresh backend langsung.
4. **Pembuktian fitur** memerlukan pemeriksaan output aktual dan screenshot; jangan memakai cuplikan metode sebagai bukti operasi sukses.

### Tautan kode asli lengkap (bukan contoh ringkas)

**File utama yang diaudit:** [`webportal/app/Filament/Pages/Terminal.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Filament/Pages/Terminal.php).

- **[Buka kode asli lengkap: `webportal/resources/views/filament/pages/terminal-admin.blade.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/resources/views/filament/pages/terminal-admin.blade.php)**
- **[Buka kode asli lengkap: `webportal/app/Services/Terminal/AdminTerminalService.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/Terminal/AdminTerminalService.php)**
- **[Buka kode asli lengkap: `webportal/app/Services/TerminalService.php`](https://github.com/Alief1150/imnehnet-iac/blob/main/webportal/app/Services/TerminalService.php)**

