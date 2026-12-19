<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('public home and about pages do not expose sensitive user fields', function () {
    $this->withoutVite();

    User::factory()->create([
        'name' => 'Petugas Publik',
        'email' => 'rahasia@example.com',
        'jabatan' => 'Pustakawan',
        'pendidikan_terakhir' => 'S1 Ilmu Perpustakaan',
        'role' => 'petugas',
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('welcome')
            ->has('officers', 1)
            ->has('officers.0', fn (Assert $officer) => $officer
                ->where('name', 'Petugas Publik')
                ->where('jabatan', 'Pustakawan')
                ->missing('email')
                ->missing('email_verified_at')
                ->missing('two_factor_confirmed_at')
                ->etc()
            )
        );

    $this->get(route('public.about'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tentang')
            ->has('officers', 1)
            ->has('officers.0', fn (Assert $officer) => $officer
                ->where('name', 'Petugas Publik')
                ->missing('email')
                ->missing('email_verified_at')
                ->missing('two_factor_confirmed_at')
                ->etc()
            )
        );
});
