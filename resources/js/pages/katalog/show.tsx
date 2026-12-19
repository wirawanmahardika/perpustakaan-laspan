import { Link } from '@inertiajs/react';
import { ArrowLeft, BookOpen, Download, MapPin, Tag } from 'lucide-react';
import { SeoHead } from '@/components/my-components/seo-head';
import { PublicNavbar } from '@/components/public-navbar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { catalog } from '@/routes/public';
import { show as catalogShow } from '@/routes/public/catalog';
import type {
    Book,
    JenisKoleksi,
    StatusEksemplar,
} from '@/types/my-type/library';
import type { ProfilPerpus } from '@/types/my-type/profil-perpus';
import type { SeoMeta } from '@/types/my-type/seo';

interface Props {
    profile: ProfilPerpus;
    book: Book;
    related_books: Book[];
    seo?: SeoMeta;
}

const JENIS_LABEL: Record<JenisKoleksi, string> = {
    fiksi: 'Fiksi',
    nonfiksi: 'Non-Fiksi',
    referensi: 'Referensi',
    digital: 'Digital',
};

const STATUS_BADGE: Record<StatusEksemplar, string> = {
    tersedia:
        'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
    dipinjam:
        'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
    perbaikan:
        'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
    hilang: 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
};

export default function KatalogShow({
    profile,
    book,
    related_books,
    seo,
}: Props) {
    const copies = book.copies ?? [];
    const available = book.tersedia_eksemplar ?? 0;
    const total = book.total_eksemplar ?? 0;

    return (
        <div className="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-50">
            <SeoHead
                seo={seo}
                fallbackTitle={`${book.judul} - ${profile?.nama_perpustakaan || 'Perpustakaan'}`}
            />
            <PublicNavbar />

            <main className="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
                <Button variant="ghost" asChild className="mb-6 -ml-2">
                    <Link href={catalog.url()}>
                        <ArrowLeft className="mr-2 h-4 w-4" />
                        Kembali ke Katalog Buku
                    </Link>
                </Button>

                <div className="grid grid-cols-1 gap-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-xs md:grid-cols-12 md:p-10 dark:border-slate-800 dark:bg-slate-900">
                    <div className="md:col-span-4">
                        {book.cover_url ? (
                            <img
                                src={book.cover_url}
                                alt={book.judul}
                                className="aspect-3/4 w-full rounded-2xl object-cover shadow-md"
                            />
                        ) : (
                            <div className="flex aspect-3/4 w-full flex-col items-center justify-center rounded-2xl bg-linear-to-br from-blue-50 to-slate-100 text-blue-600 dark:from-blue-950/50 dark:to-slate-800 dark:text-blue-400">
                                <BookOpen className="h-16 w-16" />
                                <span className="mt-3 text-sm font-black tracking-widest uppercase">
                                    {book.kode_ddc ?? 'KOLEKSI'}
                                </span>
                            </div>
                        )}

                        {book.file_digital_url && (
                            <Button asChild className="mt-4 w-full">
                                <a
                                    href={book.file_digital_url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <Download className="mr-2 h-4 w-4" />
                                    Baca / Unduh E-Book
                                </a>
                            </Button>
                        )}
                    </div>

                    <div className="md:col-span-8">
                        <div className="mb-3 flex flex-wrap gap-2">
                            <Badge variant="outline">
                                {JENIS_LABEL[book.jenis_koleksi]}
                            </Badge>
                            {book.category && (
                                <Badge variant="secondary">
                                    <Tag className="mr-1 h-3 w-3" />
                                    {book.category.nama}
                                </Badge>
                            )}
                            <span
                                className={`rounded-full px-3 py-0.5 text-xs font-bold ${
                                    available > 0
                                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                                        : 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300'
                                }`}
                            >
                                {available > 0
                                    ? `Tersedia ${available} dari ${total} eksemplar`
                                    : 'Semua eksemplar sedang dipinjam'}
                            </span>
                        </div>

                        <h1 className="text-3xl font-black tracking-tight sm:text-4xl">
                            {book.judul}
                        </h1>
                        <p className="mt-2 text-lg font-medium text-slate-600 dark:text-slate-300">
                            {book.penulis}
                        </p>

                        <dl className="mt-6 grid grid-cols-2 gap-4 rounded-2xl border border-slate-100 bg-slate-50/70 p-4 text-sm sm:grid-cols-3 dark:border-slate-800 dark:bg-slate-950/40">
                            <div>
                                <dt className="text-xs font-semibold text-slate-500 uppercase">
                                    Penerbit
                                </dt>
                                <dd className="mt-1 font-semibold">
                                    {book.penerbit || '-'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-semibold text-slate-500 uppercase">
                                    Tahun Terbit
                                </dt>
                                <dd className="mt-1 font-semibold">
                                    {book.tahun_terbit || '-'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-semibold text-slate-500 uppercase">
                                    ISBN
                                </dt>
                                <dd className="mt-1 font-mono font-semibold">
                                    {book.isbn || '-'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-semibold text-slate-500 uppercase">
                                    Klasifikasi DDC
                                </dt>
                                <dd className="mt-1 font-mono font-semibold">
                                    {book.kode_ddc || '-'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-xs font-semibold text-slate-500 uppercase">
                                    Lokasi Rak
                                </dt>
                                <dd className="mt-1 flex items-center gap-1 font-semibold">
                                    <MapPin className="h-3.5 w-3.5 text-blue-600 dark:text-blue-400" />
                                    {book.lokasi_rak || '-'}
                                </dd>
                            </div>
                        </dl>

                        {book.deskripsi && (
                            <div className="mt-6">
                                <h2 className="text-sm font-bold tracking-wider text-slate-500 uppercase">
                                    Sinopsis
                                </h2>
                                <p className="mt-2 leading-relaxed text-slate-700 dark:text-slate-300">
                                    {book.deskripsi}
                                </p>
                            </div>
                        )}

                        {/* Ketersediaan Eksemplar */}
                        <div className="mt-8">
                            <h2 className="mb-3 text-sm font-bold tracking-wider text-slate-500 uppercase">
                                Daftar Eksemplar Fisik
                            </h2>
                            <div className="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800">
                                <table className="w-full text-left text-sm">
                                    <thead className="bg-slate-50 text-xs font-bold text-slate-500 uppercase dark:bg-slate-950/60">
                                        <tr>
                                            <th className="px-4 py-2.5">
                                                Kode Eksemplar
                                            </th>
                                            <th className="px-4 py-2.5">
                                                Kondisi
                                            </th>
                                            <th className="px-4 py-2.5 text-right">
                                                Status
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-slate-800">
                                        {copies.length === 0 ? (
                                            <tr>
                                                <td
                                                    colSpan={3}
                                                    className="px-4 py-6 text-center text-slate-500"
                                                >
                                                    Belum ada data eksemplar
                                                    fisik.
                                                </td>
                                            </tr>
                                        ) : (
                                            copies.map((copy) => (
                                                <tr key={copy.id}>
                                                    <td className="px-4 py-2.5 font-mono font-semibold">
                                                        {copy.kode_eksemplar}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-slate-600 capitalize dark:text-slate-400">
                                                        {copy.kondisi.replace(
                                                            '_',
                                                            ' ',
                                                        )}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-right">
                                                        <span
                                                            className={`rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase ${STATUS_BADGE[copy.status]}`}
                                                        >
                                                            {copy.status}
                                                        </span>
                                                    </td>
                                                </tr>
                                            ))
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {related_books.length > 0 && (
                    <section className="mt-12">
                        <h2 className="mb-4 text-xl font-black">
                            Koleksi Serupa
                        </h2>
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            {related_books.map((rel) => (
                                <Link
                                    key={rel.id}
                                    href={catalogShow.url(rel.id)}
                                    className="rounded-2xl border border-slate-200 bg-white p-4 transition hover:shadow-md dark:border-slate-800 dark:bg-slate-900"
                                >
                                    <p className="line-clamp-2 font-bold">
                                        {rel.judul}
                                    </p>
                                    <p className="mt-1 line-clamp-1 text-xs text-slate-500">
                                        {rel.penulis}
                                    </p>
                                </Link>
                            ))}
                        </div>
                    </section>
                )}
            </main>
        </div>
    );
}
