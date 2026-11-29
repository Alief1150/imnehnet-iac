# Pengujian 03 — Resource Utilization dan Skalabilitas

## 1. Tujuan Pengujian

Pengujian ini dilakukan untuk mengetahui penggunaan resource pada infrastruktur IMNEHNET ketika berada dalam kondisi idle maupun saat digunakan oleh beberapa mahasiswa secara bersamaan. Pengujian mencakup pemantauan penggunaan CPU, RAM, Swap, dan I/O pada physical host serta VM `IAAS-MGMT`, `LAB-ENV`, dan `LAB-ATK`. Selain itu, pengujian dilakukan untuk melihat pengaruh peningkatan jumlah pengguna terhadap performa sistem dan waktu provisioning lab.

## 2. Lingkup Pengujian

Pengujian dibagi menjadi empat skenario untuk melihat perubahan penggunaan resource berdasarkan tingkat aktivitas sistem.

| ID | Skenario Pengujian | Keterangan |
|---|---|---|
| P3-01 | Pengujian kondisi idle | Memantau penggunaan resource saat tidak ada aktivitas praktikum. |
| P3-02 | Pengujian dengan 4 mahasiswa | Memantau penggunaan resource saat 4 mahasiswa menggunakan sistem. |
| P3-03 | Pengujian dengan 8 mahasiswa | Memantau penggunaan resource saat 8 mahasiswa menggunakan sistem. |
| P3-04 | Pengujian proses provisioning | Mengamati waktu dan antrean pembuatan lab berdasarkan jumlah pengguna aktif. |

## 3. Tools yang Digunakan

| Tools | Fungsi |
|---|---|
| Grafana | Memantau penggunaan resource melalui dashboard monitoring. |
| Prometheus | Mengumpulkan dan menyimpan data monitoring. |
| Node Exporter | Mengambil metrik resource dari physical host dan VM. |
| `vmstat` | Memantau penggunaan CPU, memori, Swap, dan I/O. |
| `iostat` | Memantau aktivitas dan performa I/O disk. |
| Terminal Linux | Menjalankan perintah monitoring pada host dan VM. |
| Portal IMNEHNET | Menjalankan aktivitas praktikum dan proses provisioning lab. |

---

## 4. Hasil Pengujian

### P3-01 — Pengujian Kondisi Idle

**Tujuan:** Mengetahui kondisi penggunaan resource pada seluruh mesin sebelum digunakan untuk aktivitas praktikum.

**Skenario Pengujian:**

Pengujian dilakukan ketika sistem berada dalam kondisi idle dengan memantau empat mesin, yaitu physical host `imnehnet`, `IAAS-MGMT`, `LAB-ENV`, dan `LAB-ATK`. Pemantauan dilakukan melalui Grafana dengan rentang waktu sekitar 5 menit serta menggunakan `vmstat` untuk melihat kondisi CPU dan I/O.

**Sintaks Pengujian**

```bash
vmstat 1 10
```

**Hasil Pengujian:**

Berdasarkan hasil pemantauan, kondisi penggunaan resource pada setiap mesin menunjukkan perbedaan. Physical host memiliki penggunaan RAM sebesar 73,1% dan Swap 93,4%, sedangkan `IAAS-MGMT` memiliki penggunaan RAM 58,6% dan Swap 45,1%. Keduanya juga menunjukkan nilai I/O Wait yang cukup tinggi berdasarkan `vmstat`, yaitu sekitar 34,7% pada host dan 51,6% pada `IAAS-MGMT`. Sementara itu, `LAB-ENV` dan `LAB-ATK` memiliki kondisi CPU yang relatif lebih idle, dengan CPU Idle masing-masing sekitar 82,1% dan 96,4%.

| Mesin | CPU Idle | I/O Wait | RAM Used | Swap Used |
|---|---:|---:|---:|---:|
| `imnehnet` | 11,8% | 34,7% | 73,1% | 93,4% |
| `IAAS-MGMT` | 8,4% | 51,6% | 58,6% | 45,1% |
| `LAB-ENV` | 82,1% | 1,1% | 63,4% | 13,2% |
| `LAB-ATK` | 96,4% | 0,4% | 38,6% | 16,7% |

**Analisis Hasil:**

Hasil pengujian menunjukkan bahwa physical host dan `IAAS-MGMT` sudah memiliki aktivitas I/O yang cukup tinggi meskipun belum digunakan untuk praktikum. Sebaliknya, `LAB-ENV` dan `LAB-ATK` masih memiliki CPU Idle yang tinggi dan I/O Wait yang rendah. Kondisi ini menunjukkan bahwa tekanan resource lebih terlihat pada host dan VM management dibandingkan VM yang digunakan untuk lingkungan praktikum.

**Kesimpulan:** **PASS**. Pemantauan kondisi idle berhasil dilakukan pada seluruh mesin dan dapat digunakan sebagai data awal untuk membandingkan penggunaan resource pada pengujian berikutnya.

**Bukti Pengujian:**

![](../images/Grafana-Imnehnet.png)

![](../images/Grafana-IAASMGMT.png)

![](../images/Grafana-LABENV.png)

![](../images/Grafana-LABATK.png)

![](../images/Monitoring-4Mesin-Idle.png)

---

### P3-02 — Pengujian dengan 4 Mahasiswa

**Tujuan:** Mengetahui penggunaan resource ketika empat mahasiswa menjalankan aktivitas praktikum secara bersamaan.

**Skenario Pengujian:**

Pengujian dilakukan dengan melibatkan empat mahasiswa yang mengakses portal dan menggunakan lingkungan praktikum secara bersamaan. Selama pengujian, penggunaan CPU, RAM, Swap, dan I/O dipantau pada physical host serta ketiga VM.

**Sintaks Pengujian**

**Menjalankan monitoring dan menyimpan hasilnya**
```bash
vmstat 1 | tee /tmp/p6-4mahasiswa.log
```
Perintah tersebut merekam hasil vmstat setiap 1 detik sekaligus menyimpannya ke file log.

**Melihat hasil monitoring**
```bash
cat /tmp/p6-4mahasiswa.log
```

**Hasil Pengujian:**

Berdasarkan hasil pengujian, physical host memiliki CPU Idle rata-rata 16,0% dan I/O Wait 23,8%. Pada `IAAS-MGMT`, CPU Idle tercatat 7,1% dengan I/O Wait 24,5%. Sementara itu, `LAB-ENV` dan `LAB-ATK` masih memiliki CPU Idle masing-masing 64,9% dan 69,7%. Penggunaan Swap juga terlihat pada seluruh mesin, dengan penggunaan terbesar berada pada physical host dan `IAAS-MGMT`.

| Parameter | imnehnet | IAAS-MGMT | LAB-ENV | LAB-ATK |
|---|---:|---:|---:|---:|
| CPU Idle | 16,0% | 7,1% | 64,9% | 69,7% |
| I/O Wait | 23,8% | 24,5% | 13,5% | 17,0% |
| Swap Used | 1,94 GiB | 1,69 GiB | 520 MiB | 431 MiB |
| RAM Free | 209 MB | 204 MB | 150 MB | 205 MB |

**Analisis Hasil:**

Penggunaan empat mahasiswa mulai memberikan tekanan pada physical host dan `IAAS-MGMT`, terlihat dari CPU Idle yang rendah serta penggunaan I/O Wait dan Swap. Di sisi lain, `LAB-ENV` dan `LAB-ATK` masih memiliki ruang penggunaan CPU yang relatif tersedia. Hal ini menunjukkan bahwa peningkatan aktivitas praktikum tidak hanya berdampak pada VM lab, tetapi juga memberikan beban pada host dan VM management yang mendukung operasional sistem.

**Kesimpulan:** **PASS**. Pengujian dengan empat mahasiswa berhasil dilakukan. Namun, mulai terlihat peningkatan penggunaan resource, terutama pada physical host dan `IAAS-MGMT`.

**Bukti Pengujian:**

Data `vmstat`:

[Monitoring-Imnehnet-4mhs.txt](../Data/Monitoring-Imnehnet-4mhs.txt)

[Monitoring-IAASMGMT-4mhs.txt](../Data/Monitoring-IAASMGMT-4mhs.txt)

[Monitoring-LABENV-4mhs.txt](../Data/Monitoring-LABENV-4mhs.txt)

[Monitoring-LABATK-4mhs.txt](../Data/Monitoring-LABATK-4mhs.txt)

---

### P3-03 — Pengujian dengan 8 Mahasiswa

**Tujuan:** Mengetahui kemampuan infrastruktur dalam menangani peningkatan jumlah pengguna hingga delapan mahasiswa secara bersamaan.

**Skenario Pengujian:**

Pengujian dilakukan dengan melibatkan delapan mahasiswa yang mengakses portal dan menjalankan aktivitas praktikum secara bersamaan. Penggunaan resource pada physical host dan ketiga VM kembali dipantau untuk mengetahui perubahan beban dibandingkan pengujian dengan empat mahasiswa.

**Sintaks Pengujian**

**Menjalankan monitoring dan menyimpan hasilnya**
```bash
vmstat 1 | tee /tmp/p6-8mahasiswa.log
```

**Melihat hasil monitoring**
```bash
cat /tmp/p6-8mahasiswa.log
```

**Hasil Pengujian:**

Hasil pengujian menunjukkan bahwa physical host memiliki CPU Idle sekitar 12,8% dan I/O Wait 36,9%. Pada `IAAS-MGMT`, CPU Idle beberapa kali mencapai 0% dengan I/O Wait yang sempat meningkat hingga sekitar 70–86%. Sementara itu, `LAB-ENV` masih memiliki CPU Idle sekitar 60,4% dan `LAB-ATK` sekitar 67,0%. Penggunaan Swap pada host dan `IAAS-MGMT` juga tetap tinggi selama pengujian.

| Parameter | imnehnet | IAAS-MGMT | LAB-ENV | LAB-ATK |
|---|---:|---:|---:|---:|
| CPU Idle | 12,8% | Beberapa kali 0% | 60,4% | 67,0% |
| I/O Wait | 36,9% | Puncak 70–86% | 16,5% | 20,3% |
| Swap Used | 1,99 GiB | 1,8 GiB | 604 MiB | 504 MiB |

**Analisis Hasil:**

Dibandingkan pengujian dengan empat mahasiswa, peningkatan jumlah pengguna menjadi delapan mahasiswa membuat tekanan resource semakin terlihat, terutama pada physical host dan `IAAS-MGMT`. Hal ini ditunjukkan oleh penurunan CPU Idle pada host serta meningkatnya I/O Wait. Sementara itu, kedua VM lab masih memiliki CPU Idle yang relatif tinggi, meskipun penggunaan I/O Wait dan Swap juga mengalami peningkatan. Kondisi ini menunjukkan bahwa keterbatasan performa lebih terlihat pada sisi host dan management ketika jumlah aktivitas praktikum bertambah.

**Kesimpulan:** **PASS**. Infrastruktur masih dapat menjalankan pengujian dengan delapan mahasiswa, tetapi peningkatan beban resource mulai terlihat lebih signifikan, khususnya pada physical host dan `IAAS-MGMT`.

**Bukti Pengujian:**

Grafana:

![](../images/Grafana-saat-Beban-Penuh.jpeg)

Data `vmstat`:

[Monitoring-Imnehnet-4mhs.txt](../Data/Monitoring-Imnehnet-8mhs.txt)

[Monitoring-IAASMGMT-4mhs.txt](../Data/Monitoring-IAASMGMT-8mhs.txt)

[Monitoring-LABENV-4mhs.txt](../Data/Monitoring-LABENV-8mhs.txt)

[Monitoring-LABATK-4mhs.txt](../Data/Monitoring-LABATK-8mhs.txt)

---

### P3-04 — Pengujian Proses Provisioning

**Tujuan:** Mengetahui pengaruh jumlah pengguna aktif terhadap waktu dan proses pembuatan lingkungan praktikum melalui portal.

**Skenario Pengujian:**

Pengujian dilakukan dengan mengamati proses provisioning container pada akun mahasiswa ketika beberapa pengguna melakukan permintaan pembuatan lab secara bersamaan. Pengamatan mencakup waktu penyelesaian provisioning dan mekanisme pemrosesan permintaan dari beberapa pengguna.

**Hasil Pengujian:**

| Jumlah Mahasiswa Aktif | Waktu Provisioning |
|---|---|
| 1–3 mahasiswa | Sedikit lebih dari 2 menit |
| 4 mahasiswa atau lebih | Sekitar 3,5 menit |

**Analisis Hasil:**

Pada pengujian dengan empat dan delapan mahasiswa, ditemukan bahwa proses provisioning container menggunakan mekanisme antrean. Artinya, permintaan pembuatan container diproses satu per satu. Ketika satu mahasiswa sedang menjalankan proses provisioning, mahasiswa lainnya harus menunggu hingga proses tersebut selesai sebelum provisioning miliknya dimulai. Mekanisme ini diputuskan untuk tetap dipertahankan agar proses pembuatan container tidak berjalan secara bersamaan dan menambah beban resource pada infrastruktur. Sebagai pengembangan, sistem direncanakan dapat menampilkan informasi posisi antrean kepada mahasiswa, misalnya mahasiswa berada pada antrean ke-2, sehingga pengguna mengetahui urutan permintaan dan tidak mengira proses provisioning mengalami kendala.

**Kesimpulan:** **PASS**. Proses provisioning berhasil berjalan dengan mekanisme antrean. Pemrosesan satu per satu dipertahankan sebagai pendekatan untuk menghindari penambahan beban resource akibat provisioning secara bersamaan, dengan rencana penambahan informasi posisi antrean bagi mahasiswa.

**Bukti Pengujian:**

![](../images/Waktu-Provisioning-2m.png)

![](../images/Waktu-Provisioning-3m.png)

---

## 5. Analisis Keseluruhan Pengujian

Berdasarkan seluruh skenario, peningkatan jumlah mahasiswa dari kondisi idle hingga delapan mahasiswa menunjukkan adanya peningkatan tekanan resource pada infrastruktur. Beban paling terlihat pada physical host `imnehnet` dan VM `IAAS-MGMT`, terutama dari sisi CPU Idle dan I/O Wait. Sementara itu, `LAB-ENV` dan `LAB-ATK` masih memiliki kapasitas CPU yang relatif tersedia selama pengujian. Hasil pemantauan juga menunjukkan bahwa penggunaan Swap dan aktivitas I/O perlu diperhatikan, khususnya pada host dan VM management. Selain itu, waktu provisioning cenderung meningkat ketika lebih banyak mahasiswa melakukan permintaan pembuatan lab. Mekanisme antrean satu per satu tetap dipertahankan sebagai langkah untuk menghindari beban provisioning secara bersamaan, dengan rencana penambahan informasi posisi antrean agar mahasiswa dapat mengetahui status permintaannya. Kondisi penyimpanan dan aktivitas baca/tulis disk juga perlu diperiksa lebih lanjut, tetapi hasil pengujian ini belum cukup untuk memastikan bahwa disk merupakan satu-satunya penyebab peningkatan waktu proses.

## 6. Kesimpulan Pengujian

Pengujian resource utilization dan skalabilitas berhasil dilakukan pada kondisi idle, penggunaan empat mahasiswa, delapan mahasiswa, serta proses provisioning. Hasil pengujian menunjukkan bahwa infrastruktur IMNEHNET masih dapat menjalankan aktivitas praktikum, tetapi tekanan resource meningkat seiring bertambahnya jumlah pengguna. Physical host dan `IAAS-MGMT` menjadi bagian yang paling perlu diperhatikan karena menunjukkan penggunaan CPU dan I/O yang lebih tinggi dibandingkan VM lab. Proses provisioning juga berhasil berjalan dengan mekanisme antrean satu per satu untuk menjaga beban sistem. Dengan demikian, hasil pengujian ini dapat digunakan sebagai dasar evaluasi dan pengembangan infrastruktur agar mampu menangani aktivitas praktikum dengan lebih stabil.
