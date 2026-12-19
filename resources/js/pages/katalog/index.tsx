import { Link, router } from '@inertiajs/react';
import { BookOpen, CheckCircle2, MapPin, Search } from 'lucide-react';
import { useState } from 'react';
import { SeoHead } from '@/components/my-components/seo-head';
import { PublicNavbar } from '@/components/public-navbar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { catalog } from '@/routes/public';
import { show as catalogShow } from '@/routes/public/catalog';
import type {
    Book,
    Category,
    JenisKoleksi,
    PaginatedData,
} from '@/types/my-type/library';
import type { ProfilPerpus } from '@/types/my-type/profil-perpus';
import type { SeoMeta } from '@/types/my-type/seo';

interface Props {
    profile: ProfilPerpus;
    books: PaginatedData<Book>;
    categories: Category[];
    filters: {
        search?: string;
        category_id?: string;
        jenis_koleksi?: string;
        tersedia?: boolean;
    };
    summary: {
        total_judul: number;
        eksemplar_tersedia: number;
    };
    seo?: SeoMeta;
}

const JENIS_LABEL: Record<JenisKoleksi, string> = {
    fiksi: 'Fiksi',
    nonfiksi: 'Non-Fiksi',
    referensi: 'Referensi',
    digital: 'Digital',
};

export default function KatalogIndex({
    profile,
    books,
    categories,
    filters,
    summary,
    seo,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [categoryId, setCategoryId] = useState(filters.category_id ?? '');
    const [jenisKoleksi, setJenisKoleksi] = useState(
        filters.jenis_koleksi ?? '',
    );
    const [onlyAvailable, setOnlyAvailable] = useState(
        Boolean(filters.tersedia),
    );

    const applyFilter = (overrides?: {
        search?: string;
        category_id?: string;
        jenis_koleksi?: string;
        tersedia?: boolean;
    }) => {
        const nextSearch = overrides?.search ?? search;
        const nextCat = overrides?.category_id ?? categoryId;
        const nextJenis = overrides?.jenis_koleksi ?? jenisKoleksi;
        const nextAvail = overrides?.tersedia ?? onlyAvailable;

        router.get(
            catalog.url({
                query: {
                    search: nextSearch || undefined,
                    category_id: nextCat || undefined,
                    jenis_koleksi: nextJenis || undefined,
                    tersedia: nextAvail ? '1' : undefined,
                },
            }),
            {},
            { preserveState: true, replace: true },
        );
    };

    return (
        <div className="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-50">
            <SeoHead
                seo={seo}
                fallbackTitle={`Katalog Buku (OPAC) - ${profile?.nama_perpustakaan || 'Perpustakaan'}`}
            />
            <PublicNavbar />

            <main className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                {/* Header & Search */}
                <div className="mb-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-xs sm:p-10 dark:border-slate-800 dark:bg-slate-900">
                    <div className="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                        <div>
                            <p className="mb-2 text-[11px] font-black tracking-widest text-blue-600 uppercase dark:text-blue-400">
                                OPAC · Katalog Koleksi Publik
                            </p>
                            <h1 className="text-3xl font-black tracking-tight sm:text-4xl">
                                Temukan Buku Favorit Anda
                            </h1>
                            <p className="mt-2 text-sm text-slate-600 dark:text-slate-400">
                                Cari berdasarkan judul, penulis, ISBN, atau
                                klasifikasi DDC dan cek ketersediaan rak secara
                                langsung.
                            </p>
                        </div>
                        <div className="flex shrink-0 gap-4 text-center">
                            <div className="rounded-2xl bg-slate-50 px-5 py-3 dark:bg-slate-800/60">
                                <p className="text-2xl font-black text-blue-600 dark:text-blue-400">
                                    {summary.total_judul}
                                </p>
                                <p className="text-[11px] font-bold text-slate-500 uppercase">
                                    Judul
                                </p>
                            </div>
                            <div className="rounded-2xl bg-slate-50 px-5 py-3 dark:bg-slate-800/60">
                                <p className="text-2xl font-black text-emerald-600 dark:text-emerald-400">
                                    {summary.eksemplar_tersedia}
                                </p>
                                <p className="text-[11px] font-bold text-slate-500 uppercase">
                                    Tersedia
                                </p>
                            </div>
                        </div>
                    </div>

                    <form
                        className="mt-6 grid grid-cols-1 gap-3 md:grid-cols-12"
                        onSubmit={(e) => {
                            e.preventDefault();
                            applyFilter();
                        }}
                    >
                        <div className="relative md:col-span-5">
                            <Search className="absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari judul buku, penulis, atau ISBN..."
                                className="h-11 rounded-xl pl-10"
                            />
                        </div>
                        <select
                            value={categoryId}
                            onChange={(e) => {
                                setCategoryId(e.target.value);
                                applyFilter({ category_id: e.target.value });
                            }}
                            className="h-11 rounded-xl border border-input bg-background px-3 text-sm md:col-span-3"
                        >
                            <option value="">Semua Kategori</option>
                            {categories.map((cat) => (
                                <option key={cat.id} value={cat.id}>
                                    {cat.kode_ddc ? `${cat.kode_ddc} - ` : ''}
                                    {cat.nama}
                                </option>
                            ))}
                        </select>
                        <select
                            value={jenisKoleksi}
                            onChange={(e) => {
                                setJenisKoleksi(e.target.value);
                                applyFilter({ jenis_koleksi: e.target.value });
                            }}
                            className="h-11 rounded-xl border border-input bg-background px-3 text-sm md:col-span-2"
                        >
                            <option value="">Semua Jenis</option>
                            <option value="fiksi">Fiksi</option>
                            <option value="nonfiksi">Non-Fiksi</option>
                            <option value="referensi">Referensi</option>
                            <option value="digital">Digital</option>
                        </select>
                        <Button
                            type="submit"
                            className="h-11 rounded-xl md:col-span-2"
                        >
                            Cari Buku
                        </Button>
                    </form>

                    <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                        <label className="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300">
                            <input
                                type="checkbox"
                                checked={onlyAvailable}
                                onChange={(e) => {
                                    setOnlyAvailable(e.target.checked);
                                    applyFilter({ tersedia: e.target.checked });
                                }}
                            />
                            Hanya tampilkan buku yang tersedia di rak
                        </label>
                        {(search ||
                            categoryId ||
                            jenisKoleksi ||
                            onlyAvailable) && (
                            <button
                                type="button"
                                onClick={() => {
                                    setSearch('');
                                    setCategoryId('');
                                    setJenisKoleksi('');
                                    setOnlyAvailable(false);
                                    router.get(catalog.url());
                                }}
                                className="text-xs font-bold text-blue-600 hover:underline dark:text-blue-400"
                            >
                                Reset Filter
                            </button>
                        )}
                    </div>
                </div>

                {/* Daftar Buku */}
                {books.data.length === 0 ? (
                    <div className="rounded-3xl border border-dashed border-slate-300 bg-white p-16 text-center dark:border-slate-800 dark:bg-slate-900">
                        <BookOpen className="mx-auto mb-3 h-10 w-10 text-slate-400" />
                        <p className="font-bold text-slate-700 dark:text-slate-200">
                            Buku tidak ditemukan
                        </p>
                        <p className="mt-1 text-sm text-slate-500">
                            Coba ubah kata kunci pencarian atau reset filter
                            kategori.
                        </p>
                    </div>
                ) : (
                    <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {books.data.map((book) => {
                            const available = book.tersedia_eksemplar ?? 0;
                            const total = book.total_eksemplar ?? 0;

                            return (
                                <Link
                                    key={book.id}
                                    href={catalogShow.url(book.id)}
                                    className="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition-all hover:-translate-y-0.5 hover:shadow-lg dark:border-slate-800 dark:bg-slate-900"
                                >
                                    <div className="flex gap-4 p-5">
                                        {book.cover_url ? (
                                            <img
                                                src={book.cover_url}
                                                alt={book.judul}
                                                className="aspect-3/4 w-24 shrink-0 rounded-xl object-cover shadow-xs"
                                            />
                                        ) : (
                                            <div className="flex aspect-3/4 w-24 shrink-0 flex-col items-center justify-center rounded-xl bg-linear-to-br from-blue-50 to-slate-100 text-blue-600 dark:from-blue-950/50 dark:to-slate-800 dark:text-blue-400">
                                                <BookOpen className="h-7 w-7" />
                                                <span className="mt-1 text-[10px] font-bold uppercase">
                                                    {book.kode_ddc ?? 'BUKU'}
                                                </span>
                                            </div>
                                        )}
                                        <div className="flex min-w-0 flex-1 flex-col">
                                            <div className="mb-2 flex flex-wrap gap-1.5">
                                                <Badge variant="outline">
                                                    {
                                                        JENIS_LABEL[
                                                            book.jenis_koleksi
                                                        ]
                                                    }
                                                </Badge>
                                                {book.kode_ddc && (
                                                    <Badge variant="secondary">
                                                        DDC {book.kode_ddc}
                                                    </Badge>
                                                )}
                                            </div>
                                            <h2 className="line-clamp-2 text-base font-black text-slate-900 group-hover:text-blue-600 dark:text-white dark:group-hover:text-blue-400">
                                                {book.judul}
                                            </h2>
                                            <p className="mt-1 line-clamp-1 text-xs font-medium text-slate-600 dark:text-slate-400">
                                                {book.penulis}
                                                {book.tahun_terbit
                                                    ? ` · ${book.tahun_terbit}`
                                                    : ''}
                                            </p>
                                            <div className="mt-auto pt-3 text-xs">
                                                <p className="flex items-center gap-1 text-slate-500">
                                                    <MapPin className="h-3.5 w-3.5 shrink-0" />
                                                    {book.lokasi_rak ||
                                                        'Rak Umum'}
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                    <div className="mt-auto flex items-center justify-between border-t border-slate-100 bg-slate-50/70 px-5 py-3 text-xs dark:border-slate-800 dark:bg-slate-950/40">
                                        <span className="truncate text-slate-500">
                                            {book.category?.nama ?? 'Umum'}
                                        </span>
                                        <span
                                            className={`inline-flex shrink-0 items-center gap-1 font-bold ${
                                                available > 0
                                                    ? 'text-emerald-600 dark:text-emerald-400'
                                                    : 'text-amber-600 dark:text-amber-400'
                                            }`}
                                        >
                                            <CheckCircle2 className="h-3.5 w-3.5" />
                                            {available > 0
                                                ? `Tersedia ${available}/${total}`
                                                : 'Sedang Dipinjam'}
                                        </span>
                                    </div>
                                </Link>
                            );
                        })}
                    </div>
                )}

                {books.last_page > 1 && (
                    <div className="mt-8 flex flex-wrap items-center justify-center gap-1.5">
                        {books.links.map((link, idx) => (
                            <Button
                                key={idx}
                                size="sm"
                                variant={link.active ? 'default' : 'outline'}
                                disabled={!link.url}
                                onClick={() => {
                                    if (link.url) {
                                        router.visit(link.url, {
                                            preserveState: true,
                                        });
                                    }
                                }}
                                dangerouslySetInnerHTML={{ __html: link.label }}
                            />
                        ))}
                    </div>
                )}
            </main>
        </div>
    );
}
