<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        $query = Member::query()
            ->withCount([
                'borrowings as total_pinjaman',
                'borrowings as pinjaman_aktif' => fn ($q) => $q->whereIn('status', ['dipinjam', 'terlambat']),
            ]);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('kode_anggota', 'like', "%{$search}%")
                    ->orWhere('no_telepon', 'like', "%{$search}%")
                    ->orWhere('alamat', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->status);
        }

        return Inertia::render('anggota/index', [
            'members' => $query->latest()->paginate(15)->withQueryString(),
            'filters' => $request->only(['search', 'status']),
            'summary' => [
                'total_anggota' => Member::count(),
                'anggota_aktif' => Member::where('status', 'aktif')->count(),
                'anggota_nonaktif' => Member::where('status', 'nonaktif')->count(),
                'anggota_diblokir' => Member::where('status', 'diblokir')->count(),
            ],
        ]);
    }

    public function show(Member $member)
    {
        $member->load([
            'borrowings' => fn ($q) => $q->with(['bookCopy.book', 'officer:id,name'])->latest('tanggal_pinjam'),
        ]);

        return Inertia::render('anggota/show', [
            'member' => $member,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_anggota' => 'nullable|string|max:32|unique:members,kode_anggota',
            'nama' => 'required|string|max:255',
            'nik' => 'nullable|string|max:32',
            'jenis_kelamin' => 'required|in:L,P',
            'alamat' => 'nullable|string|max:255',
            'no_telepon' => 'nullable|string|max:32',
            'pekerjaan_atau_sekolah' => 'nullable|string|max:255',
            'tanggal_daftar' => 'nullable|date',
            'berlaku_hingga' => 'nullable|date',
            'status' => 'required|in:aktif,nonaktif,diblokir',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $fotoPath = null;

        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->storePublicly('members/photos');
        }

        $kodeAnggota = trim((string) ($validated['kode_anggota'] ?? ''));

        if ($kodeAnggota === '') {
            $kodeAnggota = Member::generateKodeAnggota();
        }

        $tanggalDaftar = $validated['tanggal_daftar'] ?? now()->toDateString();

        Member::create([
            'kode_anggota' => $kodeAnggota,
            'nama' => $validated['nama'],
            'nik' => $validated['nik'] ?? null,
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'alamat' => $validated['alamat'] ?? null,
            'no_telepon' => $validated['no_telepon'] ?? null,
            'pekerjaan_atau_sekolah' => $validated['pekerjaan_atau_sekolah'] ?? null,
            'tanggal_daftar' => $tanggalDaftar,
            'berlaku_hingga' => $validated['berlaku_hingga'] ?? now()->parse($tanggalDaftar)->addYear()->toDateString(),
            'status' => $validated['status'],
            'foto_path' => $fotoPath,
        ]);

        return back()->with('message', 'Anggota baru berhasil didaftarkan.');
    }

    public function update(Request $request, Member $member)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'nik' => 'nullable|string|max:32',
            'jenis_kelamin' => 'required|in:L,P',
            'alamat' => 'nullable|string|max:255',
            'no_telepon' => 'nullable|string|max:32',
            'pekerjaan_atau_sekolah' => 'nullable|string|max:255',
            'berlaku_hingga' => 'nullable|date',
            'status' => 'required|in:aktif,nonaktif,diblokir',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $dataToUpdate = [
            'nama' => $validated['nama'],
            'nik' => $validated['nik'] ?? null,
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'alamat' => $validated['alamat'] ?? null,
            'no_telepon' => $validated['no_telepon'] ?? null,
            'pekerjaan_atau_sekolah' => $validated['pekerjaan_atau_sekolah'] ?? null,
            'berlaku_hingga' => $validated['berlaku_hingga'] ?? null,
            'status' => $validated['status'],
        ];

        if ($request->hasFile('foto')) {
            if ($member->foto_path) {
                Storage::delete($member->foto_path);
            }

            $dataToUpdate['foto_path'] = $request->file('foto')->storePublicly('members/photos');
        }

        $member->update($dataToUpdate);

        return back()->with('message', 'Data anggota berhasil diperbarui.');
    }

    public function destroy(Member $member)
    {
        if ($member->activeBorrowings()->exists()) {
            throw ValidationException::withMessages([
                'member' => 'Anggota tidak dapat dihapus karena masih memiliki pinjaman buku aktif.',
            ]);
        }

        if ($member->foto_path) {
            Storage::delete($member->foto_path);
        }

        $member->delete();

        return back()->with('message', 'Data anggota berhasil dihapus.');
    }
}
