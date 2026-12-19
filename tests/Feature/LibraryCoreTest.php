<?php

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Member;
use App\Models\ProfilPerpus;
use App\Models\User;
use App\Models\YearlyStat;

beforeEach(function () {
    ProfilPerpus::getSingleton()->update([
        'nama_perpustakaan' => 'Perpustakaan Desa Test',
        'maks_buku_pinjam' => 2,
        'lama_pinjam_hari' => 7,
        'maks_perpanjangan' => 1,
        'denda_per_hari' => 1000,
    ]);
});

test('public opac catalog and detail pages are accessible', function () {
    $category = Category::create([
        'nama' => 'Kesusastraan',
        'kode_ddc' => '800',
        'slug' => 'kesusastraan',
    ]);

    $book = Book::create([
        'category_id' => $category->id,
        'judul' => 'Laskar Pelangi',
        'penulis' => 'Andrea Hirata',
        'jenis_koleksi' => 'fiksi',
        'kode_ddc' => '813',
    ]);

    BookCopy::create([
        'book_id' => $book->id,
        'kode_eksemplar' => 'LP-001',
        'kondisi' => 'baik',
        'status' => 'tersedia',
    ]);

    $this->get('/katalog')->assertOk();
    $this->get('/katalog?search=Laskar')->assertOk();
    $this->get("/katalog/{$book->id}")->assertOk();
    $this->get('/')->assertOk();
});

test('admin can create book with initial copies and add copy', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $category = Category::create([
        'nama' => 'Sains',
        'kode_ddc' => '500',
        'slug' => 'sains',
    ]);

    $this->actingAs($user)
        ->post('/buku', [
            'category_id' => $category->id,
            'judul' => 'Kosmos',
            'penulis' => 'Carl Sagan',
            'jenis_koleksi' => 'nonfiksi',
            'kode_ddc' => '520',
            'jumlah_eksemplar_awal' => 2,
        ])
        ->assertRedirect();

    $book = Book::where('judul', 'Kosmos')->first();
    expect($book)->not->toBeNull();
    expect($book->copies()->count())->toBe(2);

    $this->actingAs($user)
        ->post("/buku/{$book->id}/eksemplar", [
            'kode_eksemplar' => 'KSM-003',
            'kondisi' => 'baik',
            'status' => 'tersedia',
        ])
        ->assertRedirect();

    expect($book->copies()->count())->toBe(3);
});

test('admin can register member with auto generated code', function () {
    $user = User::factory()->create(['role' => 'petugas']);

    $this->actingAs($user)
        ->post('/anggota', [
            'nama' => 'Budi Santoso',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ])
        ->assertRedirect();

    $member = Member::where('nama', 'Budi Santoso')->first();
    expect($member)->not->toBeNull();
    expect($member->kode_anggota)->toStartWith('AGT-'.date('Y').'-');
});

test('borrowing flow updates copy status, enforces limit, calculates late fee, and allows fine payment', function () {
    $user = User::factory()->create(['role' => 'petugas']);

    $member = Member::create([
        'kode_anggota' => 'AGT-2026-0099',
        'nama' => 'Siti Aminah',
        'jenis_kelamin' => 'P',
        'tanggal_daftar' => now()->toDateString(),
        'berlaku_hingga' => now()->addYear()->toDateString(),
        'status' => 'aktif',
    ]);

    $book = Book::create([
        'judul' => 'Bumi Manusia',
        'penulis' => 'Pramoedya Ananta Toer',
        'jenis_koleksi' => 'fiksi',
    ]);

    $copy1 = BookCopy::create(['book_id' => $book->id, 'kode_eksemplar' => 'BM-001', 'status' => 'tersedia']);
    $copy2 = BookCopy::create(['book_id' => $book->id, 'kode_eksemplar' => 'BM-002', 'status' => 'tersedia']);
    $copy3 = BookCopy::create(['book_id' => $book->id, 'kode_eksemplar' => 'BM-003', 'status' => 'tersedia']);

    // Pinjam buku 1 (tanggal mundur 10 hari agar terlambat 3 hari saat kembali hari ini)
    $this->actingAs($user)
        ->post('/sirkulasi', [
            'member_id' => $member->id,
            'book_copy_id' => $copy1->id,
            'tanggal_pinjam' => now()->subDays(10)->toDateString(),
        ])
        ->assertRedirect();

    expect($copy1->fresh()->status)->toBe('dipinjam');

    // Pinjam buku 2 (mencapai batas maks_buku_pinjam = 2)
    $this->actingAs($user)
        ->post('/sirkulasi', [
            'member_id' => $member->id,
            'book_copy_id' => $copy2->id,
            'tanggal_pinjam' => now()->toDateString(),
        ])
        ->assertRedirect();

    // Pinjam buku 3 harus ditolak karena melewati batas
    $this->actingAs($user)
        ->post('/sirkulasi', [
            'member_id' => $member->id,
            'book_copy_id' => $copy3->id,
        ])
        ->assertSessionHasErrors('member_id');

    $borrowing1 = Borrowing::where('book_copy_id', $copy1->id)->firstOrFail();
    $borrowing2 = Borrowing::where('book_copy_id', $copy2->id)->firstOrFail();

    // Perpanjangan pinjaman aktif buku 2 berhasil sekali, lalu ditolak kali kedua
    $this->actingAs($user)->post("/sirkulasi/{$borrowing2->id}/perpanjang")->assertRedirect();
    expect($borrowing2->fresh()->jumlah_perpanjangan)->toBe(1);
    $this->actingAs($user)->post("/sirkulasi/{$borrowing2->id}/perpanjang")->assertSessionHasErrors('borrowing');

    // Pengembalian buku 1 terlambat 3 hari -> denda Rp3.000 belum lunas
    $this->actingAs($user)
        ->post("/sirkulasi/{$borrowing1->id}/kembali", [
            'tanggal_kembali' => now()->toDateString(),
            'bayar_denda' => false,
            'kondisi_buku' => 'baik',
        ])
        ->assertRedirect();

    expect($borrowing1->fresh()->status)->toBe('kembali');
    expect($borrowing1->fresh()->denda)->toBe(3000);
    expect($borrowing1->fresh()->status_denda)->toBe('belum_lunas');
    expect($copy1->fresh()->status)->toBe('tersedia');

    // Lunasi denda
    $this->actingAs($user)->post("/sirkulasi/{$borrowing1->id}/bayar-denda")->assertRedirect();
    expect($borrowing1->fresh()->status_denda)->toBe('lunas');
});

test('yearly stats can be synced from operational library data', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $year = (int) date('Y');

    $bookFiksi = Book::create(['judul' => 'Novel A', 'penulis' => 'A', 'jenis_koleksi' => 'fiksi']);
    BookCopy::create(['book_id' => $bookFiksi->id, 'kode_eksemplar' => 'NA-1', 'status' => 'tersedia']);

    $bookDigital = Book::create(['judul' => 'Ebook B', 'penulis' => 'B', 'jenis_koleksi' => 'digital']);
    BookCopy::create(['book_id' => $bookDigital->id, 'kode_eksemplar' => 'EB-1', 'status' => 'tersedia']);

    Member::create([
        'kode_anggota' => 'AGT-SYNC-1',
        'nama' => 'Anggota Sync',
        'jenis_kelamin' => 'L',
        'tanggal_daftar' => now()->toDateString(),
        'status' => 'aktif',
    ]);

    $this->actingAs($user)
        ->post('/stats/sync', ['tahun' => $year])
        ->assertRedirect();

    $stat = YearlyStat::where('tahun', $year)->firstOrFail();
    expect($stat->koleksi_fiksi)->toBe(1);
    expect($stat->koleksi_digital)->toBe(1);
    expect($stat->jumlah_anggota)->toBe(1);
});
