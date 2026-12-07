# 03.10 — Admin System Settings

**Proyek:** IMNEHNET — Lab as a Service · **PIC:** Septihadi Malik (Portal Developer)  
**Audit source:** 7 Desember 2026 · [snapshot e6f327d](https://github.com/Alief1150/imnehnet-iac/commit/e6f327d9926a576282cdadd3ac0b51d0cdd7b011)  
**Rute:** `/admin/system-settings`

## 1. Fungsi dan alur

System Settings menyediakan overview proyek, daftar software, arsitektur, profil Admin dan password. ProjectOverview adalah metadata editable, bukan konfigurasi VM/ACL. Perubahan akun memakai model User yang sama seperti registrasi.

## 2. Implementasi per komponen UI

Cuplikan kode merujuk pada source aplikasi; screenshot mengikuti urutan komponen yang dibahas.

### 2.1 Overview, tujuan dan tim

![Tampilan Overview.](../../images/03-admin/10-system-settings/01-system-settings-overview.png)

*Bukti: `01-system-settings-overview.png` — Tampilan Overview.*

![Tujuan proyek.](../../images/03-admin/10-system-settings/08-project-objectives.png)

*Bukti: `08-project-objectives.png` — Tujuan proyek.*

![Tim pengembang.](../../images/03-admin/10-system-settings/07-team-developers.png)

*Bukti: `07-team-developers.png` — Tim pengembang.*

ProjectOverview::read mengambil metadata dari SettingsService, decode JSON dan menggabungkan dengan defaults. Blade menampilkan name, objectives, team. Mengubah deskripsi tidak mengubah konfigurasi provider.

**Cuplikan source** — [ProjectOverview.php · 57–63](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Support/ProjectOverview.php#L57-L63)

```php
public static function read(): array
{
    $raw = app(SettingsService::class)->get(self::KEY);
    $saved = is_string($raw) ? json_decode($raw, true) : null;

    return array_replace(self::defaults(), is_array($saved) ? $saved : []);
}
```

**Source pendukung:** [SystemSettings.php · 81-91](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/SystemSettings.php#L81-L91) · [system-settings.blade.php · 54-72](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/system-settings.blade.php#L54-L72).

### 2.2 Edit Overview, software dan arsitektur

![Form Edit Overview sebelum Save.](../../images/03-admin/10-system-settings/02-edit-overview.png)

*Bukti: `02-edit-overview.png` — Form Edit Overview sebelum Save.*

![Technologies & Versions.](../../images/03-admin/10-system-settings/05-software-versions.png)

*Bukti: `05-software-versions.png` — Technologies & Versions.*

![Infrastructure Architecture & Topology.](../../images/03-admin/10-system-settings/06-infrastructure-architecture.png)

*Bukti: `06-infrastructure-architecture.png` — Infrastructure Architecture & Topology.*

saveOverview mewajibkan Admin, validasi key yang diizinkan, panjang teks, kategori, nama software distinct. ProjectOverview::write menyimpan JSON melalui SettingsService dan mencatat audit UPDATE_SETTINGS. Versi sebagian default berasal dari runtime PHP/Composer; software metadata dapat diedit dan bukan hasil probe aktual.

**Cuplikan source** — [SystemSettings.php · 158](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/SystemSettings.php#L158)

```php
ProjectOverview::write($validated['overviewDraft']);
```

**Cuplikan source** — [ProjectOverview.php · 65–68](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Support/ProjectOverview.php#L65-L68)

```php
public static function write(array $data): void
{
    app(SettingsService::class)->put(self::KEY, json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
}
```

**Source pendukung:** [SystemSettings.php · 138-161](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/SystemSettings.php#L138-L161) · [SystemSettings.php · 93-106](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/SystemSettings.php#L93-L106) · [system-settings.blade.php · 18-48](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/system-settings.blade.php#L18-L48).

### 2.3 Account Profile

![Profile details dan pengaturan foto.](../../images/03-admin/10-system-settings/03-account-profile.png)

*Bukti: `03-account-profile.png` — Profile details dan pengaturan foto.*

updateProfile menggunakan akun Admin aktif, memvalidasi data dan menyimpan perubahan pada akun sendiri. Rule upload dan email mengikuti handler ini; jangan menyamakan otomatis dengan jalur Student yang memiliki re-encoding gambar sendiri. Data pribadi harus disensor.

**Cuplikan source** — [SystemSettings.php · 198](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/SystemSettings.php#L198)

```php
$user->forceFill($changes)->save();
```

**Source pendukung:** [SystemSettings.php · 180-219](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/SystemSettings.php#L180-L219) · [system-settings.blade.php · 78-88](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/system-settings.blade.php#L78-L88).

### 2.4 Change Password

![Form password lama, baru dan konfirmasi kosong.](../../images/03-admin/10-system-settings/04-change-password.png)

*Bukti: `04-change-password.png` — Form password lama, baru dan konfirmasi kosong.*

Hash::check memverifikasi password lama. Jika gagal, perubahan tidak disimpan. Rule baru min 8/max 255, uppercase, angka, simbol dan confirmed; lowercase tidak eksplisit diwajibkan di jalur Admin ini. Hash::make menyimpan hash, memperbarui hash session guard dan regenerate session, membersihkan field serta mencatat audit tanpa password.

**Cuplikan source** — [SystemSettings.php · 279–289](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/SystemSettings.php#L279-L289)

```php
'new_password' => [

    'required', 'string', 'min:8', 'max:255', 'confirmed',

    'regex:/\p{Lu}/u',

    'regex:/[0-9]/',

    'regex:/[\p{P}\p{S}]/u',

],
```

**Cuplikan source** — [SystemSettings.php · 311–325](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/SystemSettings.php#L311-L325)

```php
$user->update([

    'password' => Hash::make($data['new_password']),

    'must_change_password' => false,

]);



session()->put('password_hash_'.Filament::getAuthGuard(), $user->getAuthPassword());

session()->regenerate();

$this->cancelPasswordChanges();
```

**Source pendukung:** [SystemSettings.php · 229-354](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Filament/Pages/SystemSettings.php#L229-L354) · [User.php · 53-65](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/app/Models/User.php#L53-L65) · [system-settings.blade.php · 90-101](https://github.com/Alief1150/imnehnet-iac/blob/e6f327d9926a576282cdadd3ac0b51d0cdd7b011/webportal/resources/views/filament/pages/system-settings.blade.php#L90-L101).

## Hasil Pengujian

**Pengujian fungsional bersama tim: PASS.** Halaman pengaturan sistem dapat digunakan.

### Rincian pemeriksaan per fitur

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|---|
| ADM-SET-01 | Akses System Settings | Route tersedia. | GET terverifikasi. | PASS — implementasi |
| ADM-SET-02 | Overview proyek | Metadata dibaca melalui ProjectOverview. | Source read dan pemetaan UI tersedia. | PASS — implementasi |
| ADM-SET-03 | Edit Overview | Form terhubung ke saveOverview(). | Binding lolos audit. | PASS — implementasi |
| ADM-SET-04 | Profile Admin | Form terhubung ke updateProfile(). | Binding lolos audit. | PASS — implementasi |
| ADM-SET-05 | Change Password | Form terhubung ke changePassword(). | Binding, Hash::check dan Hash::make tersedia. | PASS — implementasi |

PASS — implementasi: pemeriksaan route, binding, handler atau source. PASS — runtime: hasil eksekusi yang tercatat. [Rekap pengujian tim dan bukti teknis](../evidence/2026-12-07-portal-source-audit.md).
