# Sistem Analisis Sentimen Ulasan Google Maps RSUD dr. Loekmono Hadi Kudus

Tiga bagian dalam satu folder:

| Folder | Isi | Port |
|---|---|---|
| `web-app/` | Aplikasi Laravel 12 (tampilan, data, laporan) | 8000 |
| `ml-service/` | Layanan Python FastAPI (preprocessing, leksikon InSet, TF-IDF, Naive Bayes, SVM) | 8001 |
| MySQL (Laragon) | Database `sentimen_rsud` | 3306 |

## Menjalankan

1. Nyalakan MySQL dari Laragon.
2. Klik dua kali **`start-all.bat`**. Skrip ini membuka dua jendela (layanan ML dan aplikasi web) lalu membuka browser.
   Atau jalankan terpisah: `ml-service\run.bat` dan `web-app\serve.bat`.
3. Masuk di http://127.0.0.1:8000

Pakai `web-app\serve.bat`, bukan `php artisan serve`: PHP CLI bawaan tidak memuat OPcache sehingga tiap halaman
~1 detik, dengan `serve.bat` menjadi ~0,1 detik.

Akun awal (ganti password sebelum dipakai di luar komputer lokal):

| Role | Email | Password |
|---|---|---|
| Admin | admin@gmail.com | password123 |
| Manajemen | manajemen@gmail.com | password123 |

## Alur pengerjaan (urutan menu)

Data Ulasan (impor CSV/Excel) → Preprocessing → Pelabelan → Pelatihan & Evaluasi → Analisis Aspek → Visualisasi → Prediksi → Laporan.

Pengaturan: Kamus (normalisasi dan stopword) dan Pengguna (akun dan role). Dashboard memakai data asli.

## Perintah umum

```
cd web-app
php artisan migrate --seed      # buat tabel + role + akun + kamus awal
php artisan test                # jalankan seluruh test
npm run build                   # build aset (setelah mengubah CSS/JS)

cd ml-service
.venv\Scripts\python -m pip install -r requirements.txt   # bila membuat ulang virtualenv
```

## Catatan data dan model

- `ml-service/data/stem_cache.json` menyimpan hasil stemming Sastrawi agar tidak dihitung ulang (tanpa cache,
  stemming seluruh dataset ±5 menit; dengan cache <1 detik). Biarkan file ini ikut tersimpan.
- `ml-service/data/inset/` berisi leksikon InSet dan `overrides.tsv` (penyesuaian domain rumah sakit, dapat diedit).
- `ml-service/models/` berisi file model hasil pelatihan (`*.joblib`).
- Kamus normalisasi dan stopword ada di database (tabel `normalization_dict`, `stopwords`); kata negasi
  (tidak, belum, kurang, tanpa, bukan) sengaja tidak dijadikan stopword.

## Prediksi dan Laporan

- **Prediksi** memakai model yang diberi status *aktif* di menu Pelatihan & Evaluasi. Layanan ML harus menyala.
  File massal: CSV/Excel dengan kolom `ulasan` (atau `text`), file satu kolom tanpa judul, atau CSV hasil scraper; maksimal 5.000 ulasan.
  Contoh file: `web-app/public/templates/contoh-prediksi.csv`.
- **Laporan** (PDF dan Excel) dapat difilter periode. Rekomendasi muncul bila persentase ulasan negatif suatu aspek mencapai
  batasnya (diatur per aspek di menu Analisis Aspek, minimal 10 ulasan berlabel); aspek yang mendekati batas ditandai
  "Perlu dipantau". Tanggal ulasan adalah perkiraan dari teks relatif Google Maps.
- Admin dan Manajemen sama-sama dapat memakai Prediksi dan Laporan; riwayat prediksi tiap pengguna hanya terlihat oleh
  pemiliknya (Admin melihat semua).

## Kamus dan Pengguna

- **Kamus** (menu Pengaturan): ubah aturan normalisasi dan stopword dari antarmuka, tambah satu per satu atau banyak sekaligus, unduh CSV.
  Kata negasi (tidak, bukan, belum, kurang, tanpa, jangan, tak) tidak bisa dijadikan stopword. Setelah kamus diubah, halaman Preprocessing
  mengingatkan agar memproses ulang, lalu ulangi pelabelan dan pelatihan model bila perlu.
- **Pengguna**: Admin membuat, mengubah, dan menghapus akun serta menentukan role. Pengaman: akun sendiri tidak bisa dihapus atau
  diubah rolenya, dan minimal harus ada satu Admin. Registrasi publik ditutup.

## Dashboard dan komponen dropdown

- **Dashboard** menampilkan angka dari database dengan filter Periode, Rating, Aspek Layanan, dan rentang tanggal (setiap perubahan
  langsung diterapkan). "N bulan terakhir" dihitung dari tanggal ulasan terbaru di data, bukan dari hari ini, karena tanggal ulasan
  hanyalah perkiraan.
- **Dropdown** (`<x-ui.select>`) kini komponen buatan sendiri, bukan `<select>` bawaan browser: mendukung keyboard, mode gelap, dan
  tetap kompatibel dengan form dan filter AJAX (nilai dikirim lewat input tersembunyi). Logikanya ada di
  `web-app/resources/js/components/ui-select.js`.
