<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BorrowingController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\PerpusProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SertifikatUserController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\YearlyStatController;
use Illuminate\Support\Facades\Route;

// Halaman Publik (OPAC sebagai fitur utama, profil/kegiatan/dokumen sebagai pendukung)
Route::get('/', [PublicController::class, 'index'])->name('home');
Route::get('/katalog', [PublicController::class, 'catalog'])->name('public.catalog');
Route::get('/katalog/{book}', [PublicController::class, 'catalogShow'])->name('public.catalog.show');
Route::get('/about', [PublicController::class, 'about'])->name('public.about');
Route::get('/activities', [PublicController::class, 'aktivitas'])->name('aktivitas');
Route::get('/kontak', [PublicController::class, 'contact'])->name('public.contact');
Route::get('/dokumen', [PublicController::class, 'documents'])->name('public.documents');
Route::get('/kegiatan/{id}/read/artikel', [ActivityLogController::class, 'readArtikel'])->name('readArtikel');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

    // === FITUR INTI PERPUSTAKAAN ===
    // Katalog Buku & Eksemplar
    Route::get('/buku', [BookController::class, 'index'])->name('books.index');
    Route::post('/buku', [BookController::class, 'store'])->name('books.store');
    Route::put('/buku/{book}', [BookController::class, 'update'])->name('books.update');
    Route::delete('/buku/{book}', [BookController::class, 'destroy'])->name('books.destroy');
    Route::post('/buku/{book}/eksemplar', [BookController::class, 'storeCopy'])->name('books.copies.store');
    Route::put('/eksemplar/{copy}', [BookController::class, 'updateCopy'])->name('books.copies.update');
    Route::delete('/eksemplar/{copy}', [BookController::class, 'destroyCopy'])->name('books.copies.destroy');

    // Kategori / Klasifikasi DDC
    Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
    Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    // Anggota / Pemustaka
    Route::get('/anggota', [MemberController::class, 'index'])->name('members.index');
    Route::get('/anggota/{member}', [MemberController::class, 'show'])->name('members.show');
    Route::post('/anggota', [MemberController::class, 'store'])->name('members.store');
    Route::put('/anggota/{member}', [MemberController::class, 'update'])->name('members.update');
    Route::delete('/anggota/{member}', [MemberController::class, 'destroy'])->name('members.destroy');

    // Sirkulasi Peminjaman & Pengembalian
    Route::get('/sirkulasi', [BorrowingController::class, 'index'])->name('borrowings.index');
    Route::post('/sirkulasi', [BorrowingController::class, 'store'])->name('borrowings.store');
    Route::post('/sirkulasi/{borrowing}/kembali', [BorrowingController::class, 'returnBook'])->name('borrowings.return');
    Route::post('/sirkulasi/{borrowing}/perpanjang', [BorrowingController::class, 'extend'])->name('borrowings.extend');
    Route::post('/sirkulasi/{borrowing}/bayar-denda', [BorrowingController::class, 'payFine'])->name('borrowings.pay-fine');

    // === FITUR PENDUKUNG (PUBLIKASI, PROFIL, & AKREDITASI) ===
    Route::get('/users', [UserController::class, 'index'])->name('admin.users');
    Route::post('/users', [UserController::class, 'store'])->name('admin.users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy');

    Route::get('/users/{user}/sertifikat', [SertifikatUserController::class, 'createSertifikat'])->name('users.sertifikat.create');
    Route::post('/users/{user}/sertifikat', [SertifikatUserController::class, 'storeSertifikat'])
        ->middleware('throttle:20,1')
        ->name('users.sertifikat.store');
    Route::delete('/sertifikat/{sertifikat}', [SertifikatUserController::class, 'destroySertifikat'])->name('sertifikat.destroy');

    Route::get('/profile/edit', [PerpusProfileController::class, 'editView'])->name('admin.profile-edit');
    Route::put('/profile', [PerpusProfileController::class, 'editProfile'])->name('admin.profile-edit-put');

    Route::get('/kegiatan', [ActivityLogController::class, 'index'])->name('admin.kegiatan');
    Route::get('/kegiatan/{id}/artikel', [ActivityLogController::class, 'artikelEditor'])->name('kegiatan.artikel-editor');
    Route::put('/kegiatan/{id}/artikel', [ActivityLogController::class, 'artikelUpdate'])->name('kegiatan.artikel-edit');
    Route::post('/kegiatan', [ActivityLogController::class, 'store'])->name('kegiatan.store');
    Route::put('/kegiatan/{id}', [ActivityLogController::class, 'update'])->name('kegiatan.update');
    Route::delete('/kegiatan/{id}', [ActivityLogController::class, 'destroy'])->name('kegiatan.destroy');

    Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('/documents', [DocumentController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('documents.store');
    Route::delete('/documents/{id}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    Route::get('/stats', [YearlyStatController::class, 'index'])->name('stats.index');
    Route::post('/stats', [YearlyStatController::class, 'updateOrCreate'])->name('stats.store');
    Route::post('/stats/sync', [YearlyStatController::class, 'syncFromOperational'])->name('stats.sync');
});

require __DIR__.'/settings.php';
