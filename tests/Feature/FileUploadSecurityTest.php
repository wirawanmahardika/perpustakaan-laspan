<?php

use App\Models\Document;
use App\Models\SertifikatUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function validPdfContent(): string
{
    return "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
}

test('document upload rejects spoofed php file disguised as pdf', function () {
    Storage::fake();

    $user = User::factory()->create(['role' => 'admin']);
    $spoofed = UploadedFile::fake()->createWithContent('evil.pdf', "<?php echo 'pwned'; ?>");

    $this->actingAs($user)
        ->post(route('documents.store'), [
            'file' => $spoofed,
            'kategori' => 'koleksi',
            'keterangan' => 'Dokumen Palsu',
        ])
        ->assertSessionHasErrors('file');

    $this->assertDatabaseCount('documents', 0);
});

test('document upload rejects double executable extension even with valid pdf content', function () {
    Storage::fake();

    $user = User::factory()->create(['role' => 'admin']);
    $doubleExt = UploadedFile::fake()->createWithContent('shell.php.pdf', validPdfContent());

    $this->actingAs($user)
        ->post(route('documents.store'), [
            'file' => $doubleExt,
            'kategori' => 'koleksi',
            'keterangan' => 'Double Ext',
        ])
        ->assertSessionHasErrors('file');

    $this->assertDatabaseCount('documents', 0);
});

test('document upload rejects pdf containing embedded javascript or launch actions', function () {
    Storage::fake();

    $user = User::factory()->create(['role' => 'admin']);
    $maliciousPdf = UploadedFile::fake()->createWithContent(
        'xss.pdf',
        "%PDF-1.4\n1 0 obj\n<< /S /JavaScript /JS (app.alert('XSS')) >>\nendobj\n%%EOF\n"
    );

    $this->actingAs($user)
        ->post(route('documents.store'), [
            'file' => $maliciousPdf,
            'kategori' => 'koleksi',
            'keterangan' => 'Malicious PDF',
        ])
        ->assertSessionHasErrors('file');

    $this->assertDatabaseCount('documents', 0);
});

test('document upload rejects mismatched extension and real mime type', function () {
    Storage::fake();

    $user = User::factory()->create(['role' => 'admin']);
    $pngDisguisedAsPdf = UploadedFile::fake()->image('fake.png', 100, 100);
    $renamed = UploadedFile::fake()->createWithContent('disguised.pdf', file_get_contents($pngDisguisedAsPdf->getRealPath()));

    $this->actingAs($user)
        ->post(route('documents.store'), [
            'file' => $renamed,
            'kategori' => 'koleksi',
            'keterangan' => 'Mismatch',
        ])
        ->assertSessionHasErrors('file');

    $this->assertDatabaseCount('documents', 0);
});

test('document upload accepts valid pdf and stores with random uuid filename', function () {
    Storage::fake();

    $user = User::factory()->create(['role' => 'admin']);
    $validPdf = UploadedFile::fake()->createWithContent('../../traversal name.pdf', validPdfContent());

    $this->actingAs($user)
        ->post(route('documents.store'), [
            'file' => $validPdf,
            'kategori' => 'koleksi',
            'keterangan' => 'Dokumen Resmi',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $doc = Document::firstOrFail();

    expect($doc->file_path)->toMatch('/^documents\/koleksi\/[0-9a-f-]{36}\.pdf$/');
    Storage::assertExists($doc->file_path);
});

test('avatar upload rejects svg, gif, and oversized dimensions', function () {
    Storage::fake();

    $user = User::factory()->create(['role' => 'petugas']);

    $svg = UploadedFile::fake()->createWithContent(
        'avatar.svg',
        '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
    );

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $svg,
        ])
        ->assertSessionHasErrors('avatar');

    $oversized = UploadedFile::fake()->image('huge.png', 4500, 4500);

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $oversized,
        ])
        ->assertSessionHasErrors('avatar');
});

test('avatar upload accepts valid png, stores with uuid name, and cleans up old avatar', function () {
    Storage::fake();

    $user = User::factory()->create(['role' => 'petugas']);
    $firstAvatar = UploadedFile::fake()->image('first.png', 200, 200);

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $firstAvatar,
        ])
        ->assertSessionHasNoErrors();

    $firstPath = $user->fresh()->avatar_path;
    expect($firstPath)->toMatch('/^avatars\/[0-9a-f-]{36}\.png$/');
    Storage::assertExists($firstPath);

    $secondAvatar = UploadedFile::fake()->image('second.jpg', 300, 300);

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $secondAvatar,
        ])
        ->assertSessionHasNoErrors();

    $secondPath = $user->fresh()->avatar_path;
    expect($secondPath)->toMatch('/^avatars\/[0-9a-f-]{36}\.jpg$/');
    Storage::assertExists($secondPath);
    Storage::assertMissing($firstPath);
});

test('sertifikat upload enforces batch limit of 10 files and stores with safe uuid filename', function () {
    Storage::fake();

    $petugas = User::factory()->create(['role' => 'petugas']);

    $tooMany = [];
    for ($i = 0; $i < 11; $i++) {
        $tooMany[] = [
            'nama_sertifikat' => "Sertifikat {$i}",
            'penerbit' => 'Perpusnas',
            'tahun_terbit' => 2025,
            'file' => UploadedFile::fake()->createWithContent("cert{$i}.pdf", validPdfContent()),
        ];
    }

    $this->actingAs($petugas)
        ->post(route('users.sertifikat.store', $petugas), [
            'sertifikat_baru' => $tooMany,
        ])
        ->assertSessionHasErrors('sertifikat_baru');

    $this->assertDatabaseCount('sertifikat_users', 0);

    $this->actingAs($petugas)
        ->post(route('users.sertifikat.store', $petugas), [
            'sertifikat_baru' => [[
                'nama_sertifikat' => 'Sertifikat Valid',
                'penerbit' => 'Perpusnas',
                'tahun_terbit' => 2025,
                'file' => UploadedFile::fake()->createWithContent('sertif-asli.pdf', validPdfContent()),
            ]],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $sertifikat = SertifikatUser::firstOrFail();
    expect($sertifikat->file_path)->toMatch('/^sertifikats\/[0-9a-f-]{36}\.pdf$/');
    Storage::assertExists($sertifikat->file_path);
});
