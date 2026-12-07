# 03.07 — Admin Users

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/admin/users`

## 1. Fungsi dan alur

Users mengelola identitas, role, status, presence dan resource yang dimiliki akun. UserResource menghubungkan form, tabel dan infolist dengan model User serta policy; perubahan akun diaudit.

## 2. Implementasi per komponen UI

Cuplikan kode merujuk pada source aplikasi; screenshot mengikuti urutan komponen yang dibahas.

### 2.1 Overview, filter, Presence dan Last Seen

![Tabel daftar akun.](../../images/03-admin/07-users/01-users-overview.png)

*Bukti: `01-users-overview.png` — Tabel daftar akun.*

![Filter role dan status.](../../images/03-admin/07-users/03-users-filter.png)

*Bukti: `03-users-filter.png` — Filter role dan status.*

![Presence badge dan Last Seen.](../../images/03-admin/07-users/02-users-presence-last-seen.png)

*Bukti: `02-users-presence-last-seen.png` — Presence badge dan Last Seen.*

Role/status menjadi badge dan filter. UserPresence::online membaca cache; heartbeat user aktif dari browser terlihat berjalan tiap 60 detik dan TTL online 3 menit. last_seen_at tetap dipersistenkan saat cache habis, berbeda dari last_login_at. Output HTML menggunakan e() untuk label/waktu. Offline tidak otomatis berarti user logout.

**Cuplikan source** — [UserPresence.php · 8–11](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Support/UserPresence.php#L8-L11)

```php
public static function online(int $id): bool
{
    return Cache::has('imnehnet:user:online:'.$id);
}
```

**Cuplikan source** — [UsersTable.php · 72–87](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Users/Tables/UsersTable.php#L72-L87)

```php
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
```

**Source pendukung:** [UserPresence.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Support/UserPresence.php) · [UsersTable.php · 138-149](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Users/Tables/UsersTable.php#L138-L149) · [web.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/routes/web.php).

### 2.2 View/Edit dan ownership

![Detail atau Edit User.](../../images/03-admin/07-users/04-users-detail-edit.png)

*Bukti: `04-users-detail-edit.png` — Detail atau Edit User.*

![Jumlah environment yang dimiliki user.](../../images/03-admin/07-users/06-users-environments-summary.png)

*Bukti: `06-users-environments-summary.png` — Jumlah environment yang dimiliki user.*

UserForm memvalidasi email dan unique, role dan status. UserPolicy membatasi aksi. Environments summary menghitung relasi milik akun (bukan jumlah fisik inventory global). Edit generik tidak memperbolehkan password/remember_token/must_change_password ikut diubah; terdapat handler password khusus.

**Cuplikan source** — [UsersTable.php · 60–67](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Users/Tables/UsersTable.php#L60-L67)

```php
TextColumn::make('environments_summary')
    ->label('Environments')
    ->state(fn (User $record): string => $record->environments()->count() === 0
        ? 'None'
        : (string) $record->environments()->count())
    ->badge()
    ->color(fn (User $record): string => $record->environments()->count() === 0 ? 'warning' : 'success')
    ->toggleable(),
```

**Cuplikan source** — [EditUser.php · 75](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Users/Pages/EditUser.php#L75)

```php
unset($data['password'], $data['remember_token'], $data['must_change_password']);
```

**Source pendukung:** [UserForm.php · 20-52](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Users/Schemas/UserForm.php#L20-L52) · [UserPolicy.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Policies/UserPolicy.php) · [UserInfolist.php · 56-71](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Users/Schemas/UserInfolist.php#L56-L71).

### 2.3 Create User

![Form Create User sebelum submit, tanpa password asli.](../../images/03-admin/07-users/05-users-create.png)

*Bukti: `05-users-create.png` — Form Create User sebelum submit, tanpa password asli.*

Create manual password wajib memenuhi aturan min 8 mixedCase, numbers, symbols jika diisi. Password kosong saat create menghasilkan password sementara dan flag must_change_password; cast hashed menangani penyimpanan. Notifikasi password sementara untuk operator tidak boleh difoto atau dipublikasikan. Flag belum membuktikan penegakan first-login di seluruh route.

**Cuplikan source** — [UserForm.php · 64–68](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Users/Schemas/UserForm.php#L64-L68)

```php
->visibleOn('create')
->dehydrated(fn (?string $state, string $operation): bool => $operation === 'create' && filled($state))
->helperText('Leave blank on create to generate a one-time password. It is shown once and never stored in plaintext.')
->live(debounce: 350)
->rules([Password::min(8)->mixedCase()->numbers()->symbols()])
```

**Source pendukung:** [CreateUser.php · 22-74](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Users/Pages/CreateUser.php#L22-L74) · [User.php · 53-65](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Models/User.php#L53-L65).

### 2.4 Password change/reset dan Delete

![Dialog Delete akun uji, Cancel setelah SS.](../../images/03-admin/07-users/07-users-delete-confirmation.png)

*Bukti: `07-users-delete-confirmation.png` — Dialog Delete akun uji, Cancel setelah SS.*

Change Student password memverifikasi password lama Student; Reset memverifikasi password Admin yang login. Handler memeriksa Gate, role target, rate-limit, validasi ulang dalam operasi terkunci, password baru tidak sama dan menyimpan melalui cast hashed. Reset menandai must_change_password. Delete mendelegasikan UserAccountDeletionService, bukan sekadar menghapus baris UI; jangan menghapus akun dengan lab riil demi bukti.

**Cuplikan source** — [EditUser.php · 239](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Users/Pages/EditUser.php#L239)

```php
$hash = $reset ? $operator->password : $target->password;
```

**Cuplikan source** — [EditUser.php · 263](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Users/Pages/EditUser.php#L263)

```php
$target->password = $data['new_password'];
```

**Cuplikan source** — [EditUser.php · 267–269](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Users/Pages/EditUser.php#L267-L269)

```php
$target->must_change_password = $reset;

$target->save();
```

**Cuplikan source** — [UsersTable.php · 174](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Users/Tables/UsersTable.php#L174)

```php
app(\App\Services\UserAccountDeletionService::class)->request(auth()->user(), $record);
```

**Source pendukung:** [EditUser.php · 101-294](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Users/Pages/EditUser.php#L101-L294) · [UsersTable.php · 164-183](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Resources/Users/Tables/UsersTable.php#L164-L183) · [UserAccountDeletionService.php](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Services/UserAccountDeletionService.php).

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Modul pengelolaan akun dapat digunakan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| ADM-USR-01 | Akses Users | Route dan tabel tersedia. | GET dan configure() lolos audit. | PASS — implementasi |
| ADM-USR-02 | Role dan status | Kolom serta filter akun tersedia. | Deklarasi badge dan filter tersedia pada source. | PASS — implementasi |
| ADM-USR-03 | Presence dan Last Seen | Status kehadiran menggunakan cache dan waktu terakhir. | Handler presence dan pemetaan tabel tersedia. | PASS — implementasi |
| ADM-USR-04 | Create/Edit User | Form dan validasi akun tersedia. | UserForm dan handler create/edit terverifikasi. | PASS — implementasi |
| ADM-USR-05 | Password akun | Assignment password menggunakan hashing. | Cast hashed dan validasi password terverifikasi. | PASS — implementasi |
| ADM-USR-06 | Reset/Delete User | Handler memiliki guard dan delegasi service. | Source reset dan deletion tersedia. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
