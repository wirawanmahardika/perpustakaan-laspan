<?php

use App\Models\ProfilPerpus;
use App\Models\User;
use App\Models\YearlyStat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('profil perpus singleton can be created on an empty database', function () {
    expect(ProfilPerpus::count())->toBe(0);

    $profile = ProfilPerpus::getSingleton();

    expect($profile->id)->toBe(1)
        ->and($profile->nama_perpustakaan)->toBe('Perpustakaan Desa')
        ->and($profile->alamat)->toBe('-')
        ->and($profile->sifat_bangunan)->toBe('gabung');

    expect(ProfilPerpus::count())->toBe(1);
});

test('missing activity log returns 404 for read, editor, and artikel update', function () {
    $user = User::factory()->create(['role' => 'admin']);

    $this->get(route('readArtikel', ['id' => 99999]))->assertNotFound();

    $this->actingAs($user)
        ->get(route('kegiatan.artikel-editor', ['id' => 99999]))
        ->assertNotFound();

    $this->actingAs($user)
        ->put(route('kegiatan.artikel-edit', ['id' => 99999]), [
            'artikel' => '<p>Konten artikel valid untuk pengujian.</p>',
        ])
        ->assertNotFound();
});

test('deleting a user removes physical certificate and avatar files from storage', function () {
    Storage::fake();

    $admin = User::factory()->create(['role' => 'admin']);
    $petugas = User::factory()->create([
        'role' => 'petugas',
        'avatar_path' => 'avatars/petugas.png',
    ]);

    Storage::put('avatars/petugas.png', 'avatar-bytes');
    Storage::put('sertifikats/cert-1.pdf', 'cert-bytes');

    $petugas->sertifikats()->create([
        'nama_sertifikat' => 'Sertifikat Diklat',
        'penerbit' => 'Perpusnas',
        'tahun_terbit' => 2025,
        'file_path' => 'sertifikats/cert-1.pdf',
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $petugas))
        ->assertRedirect();

    $this->assertDatabaseMissing('users', ['id' => $petugas->id]);
    $this->assertDatabaseMissing('sertifikat_users', ['user_id' => $petugas->id]);
    Storage::assertMissing('avatars/petugas.png');
    Storage::assertMissing('sertifikats/cert-1.pdf');
});

test('yearly stats validates year range, collection totals, and preserves string analysis', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $basePayload = [
        'tahun' => 2025,
        'jumlah_koleksi' => 100,
        'penambahan_koleksi' => 10,
        'jumlah_anggota' => 50,
        'jumlah_pengunjung' => 200,
        'jumlah_peminjaman' => 80,
        'buku_dibaca' => 120,
        'koleksi_fiksi' => 40,
        'koleksi_nonfiksi' => 50,
        'koleksi_digital' => 10,
        'analisis_minat_baca' => '2025',
    ];

    $this->actingAs($admin)
        ->post(route('stats.store'), [...$basePayload, 'tahun' => 0])
        ->assertSessionHasErrors('tahun');

    $this->actingAs($admin)
        ->post(route('stats.store'), [...$basePayload, 'tahun' => 2200])
        ->assertSessionHasErrors('tahun');

    $this->actingAs($admin)
        ->post(route('stats.store'), [
            ...$basePayload,
            'koleksi_fiksi' => 60,
            'koleksi_nonfiksi' => 50,
        ])
        ->assertSessionHasErrors('jumlah_koleksi');

    $this->actingAs($admin)
        ->post(route('stats.store'), $basePayload)
        ->assertRedirect();

    $stat = YearlyStat::where('tahun', 2025)->firstOrFail();

    expect($stat->analisis_minat_baca)->toBe('2025')
        ->and($stat->jumlah_koleksi)->toBe(100);
});
