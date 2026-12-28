<?php

namespace Database\Seeders\Presets;

use App\Models\Entry;
use App\Models\Madrasah\MadrasahAdmission;
use App\Models\Madrasah\MadrasahAlbum;
use App\Models\Madrasah\MadrasahAnnouncement;
use App\Models\Madrasah\MadrasahDonationProgram;
use App\Models\Madrasah\MadrasahEvent;
use App\Models\Madrasah\MadrasahStaff;
use App\Models\Madrasah\MadrasahUnit;
use App\Models\Taxonomy;
use Illuminate\Database\Seeder;

class MadrasahPresetSeeder extends Seeder
{
    public function run(): void
    {
        $mi = MadrasahUnit::query()->firstOrCreate(
            ['slug' => 'mi-al-hikmah'],
            [
                'name' => 'MI Al-Hikmah (Contoh Unit)',
                'level' => 'MI',
                'accreditation' => 'A',
                'headmaster' => 'Kepala Madrasah MI (Contoh)',
                'summary' => 'Madrasah Ibtidaiyah terpadu dengan pembiasaan ibadah harian, literasi dasar, dan tahfidz juz 30.',
                'description_markdown' => "## Kurikulum & Pembinaan\n\nMenggabungkan kurikulum nasional dan muatan kepesantrenan dasar. Silakan ganti data contoh ini melalui menu Unit Pendidikan di panel admin.",
                'featured_programs' => ['Tahfidz Juz 30', 'Pembiasaan Shalat Dhuha & Adab', 'Literasi Bahasa Arab & Inggris Dasar'],
                'facilities' => ['Ruang Kelas Nyaman', 'Perpustakaan Madrasah', 'Mushalla Pendidikan'],
                'sort_order' => 1,
                'is_active' => true,
            ],
        );

        $mts = MadrasahUnit::query()->firstOrCreate(
            ['slug' => 'mts-al-hikmah'],
            [
                'name' => 'MTs Al-Hikmah (Contoh Unit)',
                'level' => 'MTs',
                'accreditation' => 'A',
                'headmaster' => 'Kepala Madrasah MTs (Contoh)',
                'summary' => 'Madrasah Tsanawiyah berorientasi penguatan sains, kitab dasar, dan pembinaan karakter santri.',
                'description_markdown' => "## Kurikulum & Pembinaan\n\nPembelajaran terstruktur dengan bimbingan akademik dan ekstrakurikuler keilmuan. Ganti data contoh ini melalui panel admin.",
                'featured_programs' => ['Kelas Tahfidz 5 Juz', 'Klub Riset & Olimpiade Sains', 'Bimbingan Kitab Dasar'],
                'facilities' => ['Laboratorium IPA & Komputer', 'Masjid Utama', 'Lapangan Olahraga'],
                'sort_order' => 2,
                'is_active' => true,
            ],
        );

        MadrasahStaff::query()->firstOrCreate(
            ['name' => 'Ketua Yayasan (Contoh)', 'group_type' => 'yayasan'],
            [
                'position' => 'Ketua Pengurus Yayasan',
                'sort_order' => 1,
                'is_active' => true,
            ],
        );

        MadrasahStaff::query()->firstOrCreate(
            ['name' => 'Kepala MI (Contoh)', 'group_type' => 'pimpinan'],
            [
                'position' => 'Kepala Madrasah Ibtidaiyah',
                'unit_id' => $mi->id,
                'sort_order' => 1,
                'is_active' => true,
            ],
        );

        MadrasahStaff::query()->firstOrCreate(
            ['name' => 'Koordinator Tahfidz (Contoh)', 'group_type' => 'guru'],
            [
                'position' => 'Guru Al-Quran & Tahfidz',
                'unit_id' => $mts->id,
                'subject_or_role' => 'Tahfidz & Tajwid',
                'sort_order' => 1,
                'is_active' => true,
            ],
        );

        MadrasahAnnouncement::query()->firstOrCreate(
            ['slug' => 'jadwal-daftar-ulang-semester-genap'],
            [
                'title' => 'Pemberitahuan Jadwal Awal Semester & Daftar Ulang (Contoh)',
                'excerpt' => 'Informasi jadwal masuk siswa, perlengkapan belajar, dan layanan tata usaha pada awal semester.',
                'content_markdown' => "## Informasi Resmi\n\nKegiatan belajar mengajar dimulai sesuai kalender akademik lembaga. Wali murid dapat menghubungi layanan tata usaha apabila memerlukan surat keterangan resmi.",
                'is_pinned' => true,
                'status' => MadrasahAnnouncement::STATUS_PUBLISHED,
                'published_at' => now()->subDay(),
            ],
        );

        MadrasahEvent::query()->firstOrCreate(
            ['slug' => 'sosialisasi-ppdb-dan-open-house'],
            [
                'title' => 'Sosialisasi PPDB & Kunjungan Lingkungan Madrasah (Contoh)',
                'category' => 'ppdb',
                'location' => 'Aula Utama Yayasan',
                'starts_at' => now()->addDays(14)->setTime(8, 30),
                'ends_at' => now()->addDays(14)->setTime(11, 30),
                'description' => 'Sesi pengenalan program pendidikan dan tanya jawab bersama panitia PPDB.',
                'is_published' => true,
            ],
        );

        $year = (int) now()->format('Y');
        $admission = MadrasahAdmission::current();
        if (empty($admission->headline)) {
            $admission->update([
                'academic_year' => "{$year}/".($year + 1),
                'is_open' => true,
                'headline' => "Penerimaan Peserta Didik Baru (PPDB) {$year}/".($year + 1),
                'summary' => 'Pendaftaran peserta didik baru untuk unit pendidikan di bawah yayasan. Ubah jadwal, kontak panitia, dan syarat berkas melalui menu Informasi PPDB di panel admin.',
                'registration_mode' => 'hybrid',
                'flow_steps' => [
                    ['title' => 'Pengisian Formulir', 'description' => 'Isi formulir pendaftaran online atau datang langsung ke sekretariat PPDB.'],
                    ['title' => 'Verifikasi Berkas', 'description' => 'Serahkan berkas persyaratan ke panitia untuk verifikasi administrasi.'],
                    ['title' => 'Observasi & Daftar Ulang', 'description' => 'Ikuti jadwal observasi calon siswa dan selesaikan daftar ulang setelah pengumuman.'],
                ],
                'requirements' => [
                    'Fotokopi Kartu Keluarga (KK)',
                    'Fotokopi Akta Kelahiran calon siswa',
                    'Pas foto terbaru ukuran 3x4',
                    'Surat keterangan lulus atau rapor jenjang sebelumnya',
                ],
                'schedule_notes' => 'Gelombang 1 dibuka sesuai ketetapan panitia PPDB.',
            ]);
        }

        MadrasahAlbum::query()->firstOrCreate(
            ['slug' => 'kegiatan-pembiasaan-pagi-madrasah'],
            [
                'title' => 'Dokumentasi Kegiatan Belajar & Pembiasaan Pagi (Contoh)',
                'description' => 'Tambahkan foto kegiatan dari Pustaka Media atau sematan video YouTube resmi madrasah melalui menu Galeri Kegiatan.',
                'event_date' => now()->subDays(10)->toDateString(),
                'is_published' => true,
            ],
        );

        MadrasahDonationProgram::query()->firstOrCreate(
            ['slug' => 'infaq-pengembangan-fasilitas-belajar'],
            [
                'title' => 'Infaq Pengembangan Fasilitas Belajar & Perpustakaan (Contoh)',
                'summary' => 'Program dukungan pengadaan buku perpustakaan dan sarana ruang kelas. Perbarui nomor rekening dan gambar QRIS resmi yayasan di panel admin.',
                'bank_accounts' => [
                    [
                        'bank' => 'Bank Syariah (Contoh)',
                        'account_number' => '0000000000',
                        'account_name' => 'Yayasan Pendidikan (Ganti Dengan Rekening Resmi)',
                    ],
                ],
                'is_active' => true,
                'sort_order' => 1,
            ],
        );

        $newsCategory = Taxonomy::query()->firstOrCreate(
            ['type' => Taxonomy::TYPE_CATEGORY, 'slug' => 'berita-madrasah'],
            ['name' => 'Berita Madrasah'],
        );

        Entry::query()->firstOrCreate(
            ['type' => Entry::TYPE_POST, 'slug' => 'selamat-datang-di-portal-resmi-yayasan-madrasah'],
            [
                'title' => 'Selamat Datang di Portal Resmi Yayasan & Madrasah',
                'excerpt' => 'Informasi profil unit pendidikan, direktori guru, pengumuman resmi, jadwal akademik, dan layanan PPDB kini terpusat dalam satu portal.',
                'tldr' => 'Portal resmi ini menyediakan akses langsung ke profil unit pendidikan, surat edaran PDF, agenda akademik, serta informasi PPDB bagi wali murid dan masyarakat.',
                'content_markdown' => "## Layanan Informasi Terpadu\n\nMelalui portal ini, orang tua dan calon wali murid dapat memantau pengumuman resmi, mengunduh surat edaran, melihat jadwal kegiatan akademik, serta mendaftar PPDB secara mudah.",
                'status' => Entry::STATUS_PUBLISHED,
                'is_pinned' => true,
                'published_at' => now()->subDay(),
                'primary_category_id' => $newsCategory->id,
            ],
        );
    }
}
