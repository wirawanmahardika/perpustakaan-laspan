import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeftRight,
    ArrowUpRight,
    Banknote,
    BookOpen,
    Calendar,
    ChevronRight,
    FileText,
    Library,
    Users,
} from 'lucide-react';
import { index as booksIndex } from '@/routes/books';
import { index as borrowingsIndex } from '@/routes/borrowings';
import { index as membersIndex } from '@/routes/members';
import type { StatusPeminjaman } from '@/types/my-type/library';

interface Activity {
    id: number;
    nama_kegiatan: string;
    tanggal: string;
    tipe: string;
}

interface RecentBorrowing {
    id: number;
    kode_transaksi: string;
    nama_anggota: string;
    judul_buku: string;
    tanggal_jatuh_tempo: string;
    status: StatusPeminjaman;
}

interface DashboardProps {
    stats: {
        total_judul: number;
        total_eksemplar: number;
        eksemplar_tersedia: number;
        total_anggota_aktif: number;
        sedang_dipinjam: number;
        terlambat: number;
        jatuh_tempo_hari_ini: number;
        denda_belum_lunas: number;
        total_kegiatan: number;
        total_dokumen: number;
        total_koleksi: number;
        total_pengunjung: number;
        total_anggota: number;
        koleksi_digital: number;
        doc_by_category: Record<string, number>;
    };
    recent_borrowings: RecentBorrowing[];
    activities: Activity[];
    profile_status: boolean;
}

const STATUS_BADGE: Record<StatusPeminjaman, string> = {
    dipinjam:
        'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
    terlambat: 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
    kembali:
        'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
    hilang: 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200',
};

export default function Dashboard({
    stats,
    recent_borrowings,
    activities,
    profile_status,
}: DashboardProps) {
    const coreStats = [
        {
            label: 'Koleksi Buku',
            value: stats.total_judul,
            sub: `${stats.eksemplar_tersedia}/${stats.total_eksemplar} eksemplar tersedia`,
            icon: BookOpen,
            color: 'text-blue-600 dark:text-blue-400',
            bg: 'bg-blue-50 dark:bg-blue-500/10',
            href: booksIndex.url(),
        },
        {
            label: 'Anggota Aktif',
            value: stats.total_anggota_aktif,
            sub: 'Pemustaka terdaftar',
            icon: Users,
            color: 'text-emerald-600 dark:text-emerald-400',
            bg: 'bg-emerald-50 dark:bg-emerald-500/10',
            href: membersIndex.url(),
        },
        {
            label: 'Sedang Dipinjam',
            value: stats.sedang_dipinjam,
            sub: `${stats.jatuh_tempo_hari_ini} jatuh tempo hari ini`,
            icon: ArrowLeftRight,
            color: 'text-indigo-600 dark:text-indigo-400',
            bg: 'bg-indigo-50 dark:bg-indigo-500/10',
            href: borrowingsIndex.url(),
        },
        {
            label: 'Terlambat',
            value: stats.terlambat,
            sub:
                stats.denda_belum_lunas > 0
                    ? `Denda Rp${stats.denda_belum_lunas.toLocaleString('id-ID')}`
                    : 'Tidak ada tunggakan denda',
            icon: stats.terlambat > 0 ? AlertTriangle : Banknote,
            color:
                stats.terlambat > 0
                    ? 'text-red-600 dark:text-red-400'
                    : 'text-slate-600 dark:text-slate-400',
            bg:
                stats.terlambat > 0
                    ? 'bg-red-50 dark:bg-red-500/10'
                    : 'bg-slate-100 dark:bg-slate-800',
            href: borrowingsIndex.url({ query: { status: 'terlambat' } }),
        },
    ];

    return (
        <>
            <Head title="Dashboard Perpustakaan" />

            <div className="flex flex-col gap-6 p-4 md:p-8">
                {/* Header */}
                <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h1 className="text-2xl font-black tracking-tight text-foreground">
                            Dashboard Layanan Perpustakaan
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Ringkasan operasional katalog, keanggotaan, dan
                            sirkulasi peminjaman buku.
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Link
                            href={borrowingsIndex.url()}
                            className="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-xs font-bold text-primary-foreground shadow-xs hover:brightness-110"
                        >
                            <ArrowLeftRight className="h-4 w-4" />
                            Buka Sirkulasi
                        </Link>
                        <Link
                            href={booksIndex.url()}
                            className="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-4 py-2 text-xs font-bold text-foreground hover:bg-muted"
                        >
                            <Library className="h-4 w-4" />
                            Kelola Katalog
                        </Link>
                    </div>
                </div>

                {!profile_status && (
                    <div className="flex items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                        <AlertTriangle className="h-5 w-5 shrink-0" />
                        <p>
                            Profil perpustakaan (nama & NPP) belum lengkap.{' '}
                            <Link
                                href="/profile/edit"
                                className="font-bold underline"
                            >
                                Lengkapi sekarang
                            </Link>
                            .
                        </p>
                    </div>
                )}

                {/* Metrik Inti */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {coreStats.map((item) => {
                        const Icon = item.icon;

                        return (
                            <Link
                                key={item.label}
                                href={item.href}
                                className="group rounded-2xl border border-border bg-card p-5 shadow-xs transition hover:border-primary/40 hover:shadow-md"
                            >
                                <div className="flex items-center justify-between">
                                    <span
                                        className={`inline-flex h-10 w-10 items-center justify-center rounded-xl ${item.bg} ${item.color}`}
                                    >
                                        <Icon className="h-5 w-5" />
                                    </span>
                                    <ArrowUpRight className="h-4 w-4 text-muted-foreground transition group-hover:text-primary" />
                                </div>
                                <p className="mt-4 text-3xl font-black text-foreground">
                                    {item.value}
                                </p>
                                <p className="mt-1 text-xs font-bold text-muted-foreground uppercase">
                                    {item.label}
                                </p>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {item.sub}
                                </p>
                            </Link>
                        );
                    })}
                </div>

                {/* Transaksi Terbaru & Fitur Pendukung */}
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    {/* Peminjaman Terbaru */}
                    <div className="overflow-hidden rounded-2xl border border-border bg-card shadow-xs lg:col-span-2">
                        <div className="flex items-center justify-between border-b border-border px-5 py-4">
                            <h2 className="font-bold text-foreground">
                                Transaksi Sirkulasi Terbaru
                            </h2>
                            <Link
                                href={borrowingsIndex.url()}
                                className="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline"
                            >
                                Lihat Semua
                                <ChevronRight className="h-3.5 w-3.5" />
                            </Link>
                        </div>

                        <div className="divide-y divide-border">
                            {recent_borrowings.length === 0 ? (
                                <p className="p-8 text-center text-sm text-muted-foreground">
                                    Belum ada transaksi peminjaman tercatat.
                                </p>
                            ) : (
                                recent_borrowings.map((item) => (
                                    <div
                                        key={item.id}
                                        className="flex items-center justify-between gap-4 px-5 py-3.5 text-sm"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate font-semibold text-foreground">
                                                {item.judul_buku}
                                            </p>
                                            <p className="truncate text-xs text-muted-foreground">
                                                {item.nama_anggota} ·{' '}
                                                <span className="font-mono">
                                                    {item.kode_transaksi}
                                                </span>
                                            </p>
                                        </div>
                                        <div className="shrink-0 text-right">
                                            <span
                                                className={`rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase ${STATUS_BADGE[item.status]}`}
                                            >
                                                {item.status}
                                            </span>
                                            <p className="mt-1 text-[11px] text-muted-foreground">
                                                Tempo:{' '}
                                                {item.tanggal_jatuh_tempo}
                                            </p>
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>

                    {/* Ringkasan Fitur Pendukung (Akreditasi & Publikasi) */}
                    <div className="flex flex-col gap-4">
                        <div className="rounded-2xl border border-border bg-card p-5 shadow-xs">
                            <h2 className="mb-3 text-xs font-bold tracking-wider text-muted-foreground uppercase">
                                Publikasi & Akreditasi
                            </h2>
                            <div className="grid grid-cols-2 gap-3">
                                <Link
                                    href="/kegiatan"
                                    className="rounded-xl bg-muted/50 p-3 transition hover:bg-muted"
                                >
                                    <Calendar className="h-4 w-4 text-blue-600 dark:text-blue-400" />
                                    <p className="mt-2 text-xl font-black text-foreground">
                                        {stats.total_kegiatan}
                                    </p>
                                    <p className="text-[11px] text-muted-foreground">
                                        Kegiatan
                                    </p>
                                </Link>
                                <Link
                                    href="/documents"
                                    className="rounded-xl bg-muted/50 p-3 transition hover:bg-muted"
                                >
                                    <FileText className="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                                    <p className="mt-2 text-xl font-black text-foreground">
                                        {stats.total_dokumen}
                                    </p>
                                    <p className="text-[11px] text-muted-foreground">
                                        Dokumen
                                    </p>
                                </Link>
                            </div>
                        </div>

                        <div className="rounded-2xl border border-border bg-card p-5 shadow-xs">
                            <div className="mb-3 flex items-center justify-between">
                                <h2 className="text-xs font-bold tracking-wider text-muted-foreground uppercase">
                                    Kegiatan Terbaru
                                </h2>
                                <Link
                                    href="/kegiatan"
                                    className="text-xs font-semibold text-primary hover:underline"
                                >
                                    Kelola
                                </Link>
                            </div>
                            <div className="space-y-3">
                                {activities.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">
                                        Belum ada kegiatan.
                                    </p>
                                ) : (
                                    activities.slice(0, 4).map((act) => (
                                        <div key={act.id} className="text-xs">
                                            <p className="line-clamp-1 font-semibold text-foreground">
                                                {act.nama_kegiatan}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {act.tanggal} · {act.tipe}
                                            </p>
                                        </div>
                                    ))
                                )}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
