<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('petugas cannot create, update, or delete users', function () {
    $petugas = User::factory()->create(['role' => 'petugas']);
    $target = User::factory()->create(['role' => 'petugas']);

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

test('admin can create, update, and delete petugas', function () {
    $admin = User::factory()->create(['role' => 'admin']);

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

test('admin cannot delete another admin account', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $otherAdmin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $otherAdmin))
        ->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
});
