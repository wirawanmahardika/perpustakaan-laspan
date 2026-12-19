<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'kode_ddc' => 'nullable|string|max:20',
        ]);

        $slug = Str::slug($validated['nama']);
        $originalSlug = $slug;
        $counter = 1;

        while (Category::where('slug', $slug)->exists()) {
            $slug = "{$originalSlug}-{$counter}";
            $counter++;
        }

        Category::create([
            'nama' => $validated['nama'],
            'kode_ddc' => $validated['kode_ddc'] ?? null,
            'slug' => $slug,
        ]);

        return back()->with('message', 'Kategori buku berhasil ditambahkan.');
    }

    public function destroy(Category $category)
    {
        $category->delete();

        return back()->with('message', 'Kategori buku berhasil dihapus.');
    }
}
