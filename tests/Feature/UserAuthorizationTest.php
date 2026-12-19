<?php

use App\Models\SertifikatUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('petugas cannot view, create, update, or delete users', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $target = User::factory()->create(['role' => 'petugas']);

    $this->actingAs($petugas)
        ->get(route('admin.users'))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->post(route('admin.users.store'), [
            'name' => 'Hacker',
            'email' => 'hacker@example.com',
            'password' => 'Password123!',
            'role' => 'admin',
        ])
        ->assertForbidden();

    $this->actingAs($petugas)
        ->put(route('admin.users.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'role' => 'admin',
        ])
        ->assertForbidden();

    $this->actingAs($petugas)
        ->delete(route('admin.users.destroy', $target))
        ->assertForbidden();

    expect($target->fresh()->role)->toBe('petugas');
    $this->assertDatabaseMissing('users', ['email' => 'hacker@example.com']);
});

test('admin can view, create, update, and delete petugas', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.users'))
        ->assertOk();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Petugas Baru',
            'email' => 'petugas@example.com',
            'password' => 'Password123!',
            'jabatan' => 'Pustakawan',
            'pendidikan_terakhir' => 'S1',
            'role' => 'petugas',
        ])
        ->assertRedirect();

    $petugas = User::where('email', 'petugas@example.com')->firstOrFail();

    $this->actingAs($admin)
        ->put(route('admin.users.update', $petugas), [
            'name' => 'Petugas Updated',
            'email' => 'petugas@example.com',
            'jabatan' => 'Pustakawan Senior',
            'pendidikan_terakhir' => 'S1',
            'role' => 'petugas',
        ])
        ->assertRedirect();

    expect($petugas->fresh()->name)->toBe('Petugas Updated');

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $petugas))
        ->assertRedirect();

    $this->assertDatabaseMissing('users', ['id' => $petugas->id]);
});

test('admin cannot update, demote, or delete another admin account', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $otherAdmin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->put(route('admin.users.update', $otherAdmin), [
            'name' => 'Hacked Admin',
            'email' => $otherAdmin->email,
            'role' => 'petugas',
        ])
        ->assertForbidden();

    expect($otherAdmin->fresh()->role)->toBe('admin');

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $otherAdmin))
        ->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
});

test('admin can update own profile via users endpoint but cannot demote self', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'petugas',
        ])
        ->assertForbidden();

    expect($admin->fresh()->role)->toBe('admin');

    $this->actingAs($admin)
        ->put(route('admin.users.update', $admin), [
            'name' => 'Admin Utama',
            'email' => $admin->email,
            'jabatan' => 'Kepala Perpustakaan',
            'pendidikan_terakhir' => 'S2',
            'role' => 'admin',
        ])
        ->assertRedirect();

    expect($admin->fresh()->name)->toBe('Admin Utama');
});

test('last admin cannot self-delete account via profile settings', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $admin->id]);
});

test('petugas can manage own certificates but cannot access or modify others certificates', function () {
    Storage::fake();

    $petugas = User::factory()->create(['role' => 'petugas']);
    $otherUser = User::factory()->create(['role' => 'petugas']);

    $otherSertifikat = SertifikatUser::create([
        'user_id' => $otherUser->id,
        'nama_sertifikat' => 'Sertifikat Orang Lain',
        'penerbit' => 'Perpusnas',
        'tahun_terbit' => 2024,
        'file_path' => 'sertifikats/other.pdf',
    ]);

    // Blocked on other user's certificates
    $this->actingAs($petugas)
        ->get(route('users.sertifikat.create', $otherUser))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->post(route('users.sertifikat.store', $otherUser), [
            'sertifikat_baru' => [[
                'nama_sertifikat' => 'Ilegal',
                'penerbit' => 'Unknown',
                'tahun_terbit' => 2025,
                'file' => UploadedFile::fake()->create('ilegal.pdf', 100, 'application/pdf'),
            ]],
        ])
        ->assertForbidden();

    $this->actingAs($petugas)
        ->delete(route('sertifikat.destroy', $otherSertifikat))
        ->assertForbidden();

    $this->assertDatabaseHas('sertifikat_users', ['id' => $otherSertifikat->id]);

    // Allowed on own certificates
    $this->actingAs($petugas)
        ->get(route('users.sertifikat.create', $petugas))
        ->assertOk();

    $this->actingAs($petugas)
        ->post(route('users.sertifikat.store', $petugas), [
            'sertifikat_baru' => [[
                'nama_sertifikat' => 'Sertifikat Sendiri',
                'penerbit' => 'Perpusnas',
                'tahun_terbit' => 2025,
                'file' => UploadedFile::fake()->createWithContent('own.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n"),
            ]],
        ])
        ->assertRedirect();

    $ownSertifikat = SertifikatUser::where('user_id', $petugas->id)->firstOrFail();

    $this->actingAs($petugas)
        ->delete(route('sertifikat.destroy', $ownSertifikat))
        ->assertRedirect();

    $this->assertDatabaseMissing('sertifikat_users', ['id' => $ownSertifikat->id]);
});

test('admin can manage certificates for any user', function () {
    Storage::fake();

    $admin = User::factory()->create(['role' => 'admin']);
    $petugas = User::factory()->create(['role' => 'petugas']);

    $this->actingAs($admin)
        ->get(route('users.sertifikat.create', $petugas))
        ->assertOk();

    $this->actingAs($admin)
        ->post(route('users.sertifikat.store', $petugas), [
            'sertifikat_baru' => [[
                'nama_sertifikat' => 'Sertifikat Petugas',
                'penerbit' => 'BNSP',
                'tahun_terbit' => 2025,
                'file' => UploadedFile::fake()->createWithContent('petugas.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n"),
            ]],
        ])
        ->assertRedirect();

    $sertifikat = SertifikatUser::where('user_id', $petugas->id)->firstOrFail();

    $this->actingAs($admin)
        ->delete(route('sertifikat.destroy', $sertifikat))
        ->assertRedirect();

    $this->assertDatabaseMissing('sertifikat_users', ['id' => $sertifikat->id]);
});

test('only admin can view and update library profile', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $admin = User::factory()->create(['role' => 'admin']);

    $payload = [
        'nama_perpustakaan' => 'Perpustakaan Desa Maju',
        'npp' => '1234567890',
        'alamat' => 'Jl. Merdeka No. 1',
        'desa_kelurahan' => 'Desa Maju',
        'kecamatan' => 'Kecamatan Indah',
        'kabupaten_kota' => 'Kabupaten Jaya',
        'provinsi' => 'Jawa Tengah',
        'kontak' => '08123456789',
        'tahun_berdiri' => '2020',
        'nomor_sk' => 'SK-01/2020',
        'tanggal_operasi_efektif' => '2020-01-01',
        'nama_petugas' => 'Budi',
        'nama_penanggung_jawab' => 'Siti',
        'sifat_bangunan' => 'sendiri',
        'media_sosial' => [
            'facebook' => null,
            'instagram' => null,
            'twitter' => null,
            'website' => null,
        ],
        'luas_wilayah' => 12.5,
        'jumlah_penduduk' => 5000,
        'jarak_ke_kabkota' => 10.2,
        'mata_pencaharian_utama' => ['Petani'],
    ];

    $this->actingAs($petugas)
        ->get(route('admin.profile-edit'))
        ->assertForbidden();

    $this->actingAs($petugas)
        ->put(route('admin.profile-edit-put'), $payload)
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.profile-edit'))
        ->assertOk();

    $this->actingAs($admin)
        ->put(route('admin.profile-edit-put'), $payload)
        ->assertRedirect();
});
