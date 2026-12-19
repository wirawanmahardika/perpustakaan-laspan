<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LibraryCoreSeeder extends Seeder
{
    /**
     * Seed DDC categories and sample core library data.
     */
    public function run(): void
    {
        $ddcCategories = [
            ['kode_ddc' => '000', 'nama' => 'Karya Umum & Komputer'],
            ['kode_ddc' => '100', 'nama' => 'Filsafat & Psikologi'],
            ['kode_ddc' => '200', 'nama' => 'Agama'],
            ['kode_ddc' => '300', 'nama' => 'Ilmu Sosial'],
            ['kode_ddc' => '400', 'nama' => 'Bahasa'],
            ['kode_ddc' => '500', 'nama' => 'Sains & Matematika'],
            ['kode_ddc' => '600', 'nama' => 'Teknologi & Pertanian'],
            ['kode_ddc' => '700', 'nama' => 'Seni & Rekreasi'],
            ['kode_ddc' => '800', 'nama' => 'Kesusastraan & Fiksi'],
            ['kode_ddc' => '900', 'nama' => 'Sejarah & Geografi'],
        ];

        $categoryMap = [];

        foreach ($ddcCategories as $item) {
            $category = Category::firstOrCreate(
                ['slug' => Str::slug($item['nama'])],
                [
                    'nama' => $item['nama'],
                    'kode_ddc' => $item['kode_ddc'],
                ]
            );
            $categoryMap[$item['kode_ddc']] = $category;
        }

        if (Book::count() > 0) {
            return;
        }

        $sampleBooks = [
            [
                'category' => '800',
                'judul' => 'Laskar Pelangi',
                'penulis' => 'Andrea Hirata',
                'penerbit' => 'Bentang Pustaka',
                'tahun_terbit' => 2005,
                'isbn' => '9789793062792',
                'kode_ddc' => '813',
                'jenis_koleksi' => 'fiksi',
                'lokasi_rak' => 'Rak F-01',
                'deskripsi' => 'Kisah inspiratif perjuangan sepuluh anak di Belitung untuk mendapatkan pendidikan yang layak.',
                'copies' => ['BK-813-001', 'BK-813-002', 'BK-813-003'],
            ],
            [
                'category' => '800',
                'judul' => 'Bumi Manusia',
                'penulis' => 'Pramoedya Ananta Toer',
                'penerbit' => 'Lentera Dipantara',
                'tahun_terbit' => 1980,
                'isbn' => '9789799731234',
                'kode_ddc' => '813',
                'jenis_koleksi' => 'fiksi',
                'lokasi_rak' => 'Rak F-01',
                'deskripsi' => 'Novel sejarah klasik Indonesia yang mengisahkan pergerakan Minke di masa kolonial.',
                'copies' => ['BK-813-004', 'BK-813-005'],
            ],
            [
                'category' => '600',
                'judul' => 'Panduan Praktis Pertanian Organik Desa',
                'penulis' => 'Ir. Sutrisno',
                'penerbit' => 'Penebar Swadaya',
                'tahun_terbit' => 2022,
                'isbn' => '9786022871231',
                'kode_ddc' => '631',
                'jenis_koleksi' => 'nonfiksi',
                'lokasi_rak' => 'Rak NF-02',
                'deskripsi' => 'Panduan budidaya tanaman pangan dan hortikultura ramah lingkungan untuk petani desa.',
                'copies' => ['BK-631-001', 'BK-631-002'],
            ],
            [
                'category' => '300',
                'judul' => 'Pengembangan Ekonomi Kreatif & UMKM Desa',
                'penulis' => 'Dr. Ratna Sari',
                'penerbit' => 'Gramedia Pustaka',
                'tahun_terbit' => 2023,
                'isbn' => '9786020654321',
                'kode_ddc' => '338',
                'jenis_koleksi' => 'nonfiksi',
                'lokasi_rak' => 'Rak NF-03',
                'deskripsi' => 'Strategi pemasaran, pengemasan, dan pengelolaan keuangan sederhana bagi pelaku UMKM lokal.',
                'copies' => ['BK-338-001', 'BK-338-002'],
            ],
            [
                'category' => '000',
                'judul' => 'Literasi Digital untuk Masyarakat',
                'penulis' => 'Budi Santoso',
                'penerbit' => 'Elex Media',
                'tahun_terbit' => 2024,
                'isbn' => '9786230041234',
                'kode_ddc' => '004',
                'jenis_koleksi' => 'digital',
                'lokasi_rak' => 'Koleksi Digital',
                'deskripsi' => 'Modul pengenalan internet sehat, keamanan data pribadi, dan pemanfaatan layanan digital publik.',
                'copies' => ['BK-004-001'],
            ],
            [
                'category' => '400',
                'judul' => 'Kamus Besar Bahasa Indonesia (Edisi V)',
                'penulis' => 'Badan Pengembangan dan Pembinaan Bahasa',
                'penerbit' => 'Balai Pustaka',
                'tahun_terbit' => 2016,
                'isbn' => '9786024371234',
                'kode_ddc' => '499',
                'jenis_koleksi' => 'referensi',
                'lokasi_rak' => 'Rak Ref-01',
                'deskripsi' => 'Rujukan resmi kosakata bahasa Indonesia untuk pelajar, peneliti, dan masyarakat umum.',
                'copies' => ['BK-499-001'],
            ],
        ];

        $createdCopies = [];

        foreach ($sampleBooks as $bookData) {
            $copies = $bookData['copies'];
            $catKey = $bookData['category'];
            unset($bookData['copies'], $bookData['category']);

            $bookData['category_id'] = $categoryMap[$catKey]->id;
            $book = Book::create($bookData);

            foreach ($copies as $code) {
                $createdCopies[] = BookCopy::create([
                    'book_id' => $book->id,
                    'kode_eksemplar' => $code,
                    'kondisi' => 'baik',
                    'status' => 'tersedia',
                ]);
            }
        }

        if (Member::count() > 0) {
            return;
        }

        $member1 = Member::create([
            'kode_anggota' => 'AGT-'.date('Y').'-0001',
            'nama' => 'Siti Aminah',
            'jenis_kelamin' => 'P',
            'alamat' => 'Dusun Krajan RT 02 RW 01',
            'no_telepon' => '081234567801',
            'pekerjaan_atau_sekolah' => 'Pelajar SMPN 2',
            'tanggal_daftar' => now()->subMonths(2)->toDateString(),
            'berlaku_hingga' => now()->addMonths(10)->toDateString(),
            'status' => 'aktif',
        ]);

        $member2 = Member::create([
            'kode_anggota' => 'AGT-'.date('Y').'-0002',
            'nama' => 'Bambang Wijaya',
            'jenis_kelamin' => 'L',
            'alamat' => 'Dusun Sukamaju RT 04 RW 02',
            'no_telepon' => '081234567802',
            'pekerjaan_atau_sekolah' => 'Petani',
            'tanggal_daftar' => now()->subMonth()->toDateString(),
            'berlaku_hingga' => now()->addMonths(11)->toDateString(),
            'status' => 'aktif',
        ]);

        $officer = User::query()->first();

        if ($officer && isset($createdCopies[0], $createdCopies[5])) {
            // Peminjaman aktif
            Borrowing::create([
                'kode_transaksi' => 'PJM-'.date('Ymd').'-0001',
                'member_id' => $member1->id,
                'book_copy_id' => $createdCopies[0]->id,
                'user_id' => $officer->id,
                'tanggal_pinjam' => now()->subDays(3)->toDateString(),
                'tanggal_jatuh_tempo' => now()->addDays(4)->toDateString(),
                'jumlah_perpanjangan' => 0,
                'status' => 'dipinjam',
                'denda' => 0,
                'status_denda' => 'tidak_ada',
            ]);
            $createdCopies[0]->update(['status' => 'dipinjam']);

            // Peminjaman terlambat (contoh kasus denda)
            Borrowing::create([
                'kode_transaksi' => 'PJM-'.date('Ymd').'-0002',
                'member_id' => $member2->id,
                'book_copy_id' => $createdCopies[5]->id,
                'user_id' => $officer->id,
                'tanggal_pinjam' => now()->subDays(12)->toDateString(),
                'tanggal_jatuh_tempo' => now()->subDays(5)->toDateString(),
                'jumlah_perpanjangan' => 0,
                'status' => 'terlambat',
                'denda' => 0,
                'status_denda' => 'tidak_ada',
            ]);
            $createdCopies[5]->update(['status' => 'dipinjam']);
        }
    }
}
