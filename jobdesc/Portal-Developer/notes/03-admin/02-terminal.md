# 03.02 — Admin Terminal

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/admin/terminal`

## 1. Fungsi dan alur

Akses operasional node melalui sesi terminal terkelola. Browser memilih key target, backend memeriksa izin, mengalokasikan session/slot dan menyediakan embed. Shell Admin bukan terminal praktikum Student.

## 2. Implementasi per komponen UI

Cuplikan kode merujuk pada source aplikasi; screenshot mengikuti urutan komponen yang dibahas.

### 2.1 Select Target

![Halaman Terminal lengkap.](../../images/03-admin/02-terminal/01-terminal-overview.png)

*Bukti: `01-terminal-overview.png` — Halaman Terminal lengkap.*

![Daftar target dan target terpilih.](../../images/03-admin/02-terminal/02-terminal-target.png)

*Bukti: `02-terminal-target.png` — Daftar target dan target terpilih.*

adminTargets berasal dari service. openAdminSessionFor memeriksa key di allowlist sebelum menyimpan pilihan. Key bukan input command atau alamat arbitrer.

**Cuplikan source** — [Terminal.php · 91–104](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Terminal.php#L91-L104)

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
```

**Source pendukung:** [Terminal.php · 463-517](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Terminal.php#L463-L517) · [terminal-admin.blade.php · 30-129](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/terminal-admin.blade.php#L30-L129).

### 2.2 Open Shell dan sesi

![Shell terhubung; token dan credential disensor.](../../images/03-admin/02-terminal/03-terminal-session.png)

*Bukti: `03-terminal-session.png` — Shell terhubung; token dan credential disensor.*

openAdminSessionOn memastikan user tersedia, memanggil AdminTerminalService::open dan menyimpan embed ticket. Service memeriksa role operator, lifecycle slot dan session, kemudian mengembalikan session. Notifikasi error bukan bukti shell terhubung. Sesi browser menggunakan credential/tiket terpisah dari password akun.

**Cuplikan source** — [Terminal.php · 125–128](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Terminal.php#L125-L128)

```php
$service = app(AdminTerminalService::class);
$session = $service->open($user, $nodeKey);

$this->rememberEmbedTicket($service, $session);
```

**Cuplikan source** — [AdminTerminalService.php · 422–437](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/Terminal/AdminTerminalService.php#L422-L437)

```php
private function assertMayOperate(User $user): void
{
    if ($user->role->canOperateInfrastructure()) {
        return;
    }

    $this->activity->record(
        actor: $user,
        action: self::ACTION_OPEN,
        resource: null,
        status: 'failed',
        description: 'Refused: the role may not operate the infrastructure.',
    );

    throw new RuntimeException('You may not open an administrative shell.');
}
```

**Source pendukung:** [AdminTerminalService.php · 163-243](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/Terminal/AdminTerminalService.php#L163-L243) · [Terminal.php · 114-142](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Terminal.php#L114-L142).

### 2.3 Status dan Close Shell

![Indikator koneksi dan kontrol Close Shell.](../../images/03-admin/02-terminal/04-terminal-status.png)

*Bukti: `04-terminal-status.png` — Indikator koneksi dan kontrol Close Shell.*

closeAdminSessionFor memilih sesi milik user untuk node terkait. adminSessionState membentuk status UI; Close Shell menutup melalui service, bukan sekadar menyembunyikan iframe. Reaper mengurus expiry. Jangan screenshot token, URL tiket atau perintah yang berisi secret.

**Cuplikan source** — [terminal-admin.blade.php · 129](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/terminal-admin.blade.php#L129)

```blade
<button type="button" wire:click="closeAdminSessionFor('{{ $target['key'] }}')"
```

**Source pendukung:** [Terminal.php · 174-221](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Terminal.php#L174-L221) · [Terminal.php · 425-461](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/Terminal.php#L425-L461) · [AdminTerminalService.php · 244-305](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/Terminal/AdminTerminalService.php#L244-L305).

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Modul terminal operasional dapat digunakan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| ADM-TERM-01 | Akses Terminal | Route terminal Admin tersedia. | GET /admin/terminal terverifikasi. | PASS — implementasi |
| ADM-TERM-02 | Pilih target | Target dipilih dari daftar yang diizinkan. | Handler openAdminSessionFor dan allowlist tersedia. | PASS — implementasi |
| ADM-TERM-03 | Open Shell | Kontrol terhubung ke backend pembuka sesi. | Binding Open Shell lolos audit. | PASS — implementasi |
| ADM-TERM-04 | Close Shell | Kontrol terhubung ke handler penutupan sesi. | Binding Close Shell lolos audit. | PASS — implementasi |
| ADM-TERM-05 | Otorisasi sesi | Service membatasi role operator. | Guard role ditemukan pada source. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
