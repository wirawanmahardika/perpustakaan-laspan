<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('kode_ddc', 20)->nullable();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('judul');
            $table->string('penulis');
            $table->string('penerbit')->nullable();
            $table->unsignedSmallInteger('tahun_terbit')->nullable();
            $table->string('isbn', 32)->nullable()->index();
            $table->string('kode_ddc', 20)->nullable();
            $table->enum('jenis_koleksi', ['fiksi', 'nonfiksi', 'referensi', 'digital'])->default('nonfiksi');
            $table->string('lokasi_rak', 100)->nullable();
            $table->string('cover_path')->nullable();
            $table->string('file_digital_path')->nullable();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('book_copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $table->string('kode_eksemplar', 64)->unique();
            $table->enum('kondisi', ['baik', 'rusak_ringan', 'rusak_berat', 'hilang'])->default('baik');
            $table->enum('status', ['tersedia', 'dipinjam', 'perbaikan', 'hilang'])->default('tersedia');
            $table->timestamps();
        });

        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('kode_anggota', 32)->unique();
            $table->string('nama');
            $table->string('nik', 32)->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->default('L');
            $table->string('alamat')->nullable();
            $table->string('no_telepon', 32)->nullable();
            $table->string('pekerjaan_atau_sekolah')->nullable();
            $table->date('tanggal_daftar');
            $table->date('berlaku_hingga')->nullable();
            $table->enum('status', ['aktif', 'nonaktif', 'diblokir'])->default('aktif');
            $table->string('foto_path')->nullable();
            $table->timestamps();
        });

        Schema::create('borrowings', function (Blueprint $table) {
            $table->id();
            $table->string('kode_transaksi', 40)->unique();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('book_copy_id')->constrained('book_copies')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('tanggal_pinjam');
            $table->date('tanggal_jatuh_tempo');
            $table->date('tanggal_kembali')->nullable();
            $table->unsignedTinyInteger('jumlah_perpanjangan')->default(0);
            $table->enum('status', ['dipinjam', 'kembali', 'terlambat', 'hilang'])->default('dipinjam');
            $table->unsignedInteger('denda')->default(0);
            $table->enum('status_denda', ['tidak_ada', 'belum_lunas', 'lunas'])->default('tidak_ada');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::table('profil_perpus', function (Blueprint $table) {
            $table->unsignedTinyInteger('maks_buku_pinjam')->default(3)->after('mata_pencaharian_utama');
            $table->unsignedTinyInteger('lama_pinjam_hari')->default(7)->after('maks_buku_pinjam');
            $table->unsignedTinyInteger('maks_perpanjangan')->default(1)->after('lama_pinjam_hari');
            $table->unsignedInteger('denda_per_hari')->default(1000)->after('maks_perpanjangan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('profil_perpus', function (Blueprint $table) {
            $table->dropColumn([
                'maks_buku_pinjam',
                'lama_pinjam_hari',
                'maks_perpanjangan',
                'denda_per_hari',
            ]);
        });

        Schema::dropIfExists('borrowings');
        Schema::dropIfExists('members');
        Schema::dropIfExists('book_copies');
        Schema::dropIfExists('books');
        Schema::dropIfExists('categories');
    }
};
