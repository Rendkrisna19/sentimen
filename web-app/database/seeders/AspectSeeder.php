<?php

namespace Database\Seeders;

use App\Models\Aspect;
use Illuminate\Database\Seeder;

/**
 * Aspek awal sesuai rancangan 3.4. Aman dijalankan berulang: aspek yang sudah ada (dan mungkin sudah
 * diubah admin) tidak ditimpa. Kata kunci dicocokkan dari awal kata, jadi "dokter" mengenai "dokternya".
 */
class AspectSeeder extends Seeder
{
    private const ASPECTS = [
        'Dokter' => ['dokter', 'spesialis', 'dpjp', 'konsul', 'diagnosa', 'diagnosis'],
        'Perawat' => ['perawat', 'suster', 'bidan', 'ners', 'tenaga kesehatan', 'nakes'],
        'Antrean & Waktu Tunggu' => ['antri', 'antre', 'tunggu', 'menunggu', 'lama', 'lambat', 'lelet', 'telat', 'menit', 'dipanggil', 'panggil'],
        'Administrasi & BPJS' => ['bpjs', 'administrasi', 'daftar', 'pendaftaran', 'loket', 'berkas', 'rujukan', 'rujuk', 'kasir', 'biaya', 'bayar', 'asuransi', 'klaim', 'sktm', 'surat'],
        'Fasilitas' => ['fasilitas', 'ruangan', 'kamar', 'ac', 'kursi', 'tempat tidur', 'lift', 'peralatan', 'alat', 'gedung', 'mushola', 'musala', 'kantin', 'wifi', 'tv', 'lengkap', 'canggih', 'modern', 'nyaman', 'sempit', 'luas'],
        'Kebersihan' => ['bersih', 'kotor', 'bau', 'wangi', 'harum', 'sampah', 'toilet', 'kamar mandi', 'wc', 'cleaning', 'higienis', 'steril', 'jorok', 'kecoa', 'nyamuk'],
        'Parkir' => ['parkir', 'kendaraan', 'valet'],
        'IGD' => ['igd', 'ugd', 'gawat darurat', 'darurat', 'emergency', 'ambulans', 'ambulance', 'triase'],
    ];

    private const RECOMMENDATIONS = [
        'Dokter' => 'Tinjau jadwal praktik dan komunikasi dokter kepada pasien serta keluarga, termasuk penjelasan diagnosis dan tindakan.',
        'Perawat' => 'Lakukan pelatihan komunikasi dan pelayanan prima bagi perawat, serta evaluasi rasio perawat terhadap pasien.',
        'Antrean & Waktu Tunggu' => 'Perbaiki sistem antrean (nomor antrean digital, estimasi waktu tunggu) dan tambah loket pada jam sibuk.',
        'Administrasi & BPJS' => 'Sederhanakan alur pendaftaran dan administrasi BPJS, serta sediakan petugas informasi yang jelas di loket.',
        'Fasilitas' => 'Evaluasi kondisi fasilitas dan peralatan ruangan, dan prioritaskan perbaikan pada keluhan yang paling sering muncul.',
        'Kebersihan' => 'Tingkatkan frekuensi dan pengawasan kebersihan ruangan serta toilet, terutama pada jam kunjungan.',
        'Parkir' => 'Tata ulang area parkir, tambah kapasitas atau petugas pengatur, dan pisahkan jalur kendaraan pasien.',
        'IGD' => 'Percepat penanganan awal di IGD dan beri informasi yang jelas kepada keluarga pasien selama menunggu.',
    ];

    public function run(): void
    {
        $sort = 0;
        foreach (self::ASPECTS as $name => $keywords) {
            Aspect::firstOrCreate(['name' => $name], [
                'keywords' => $keywords,
                'recommendation' => self::RECOMMENDATIONS[$name],
                'threshold' => 60,
                'sort' => ++$sort,
            ]);
        }
    }
}
