import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, BookOpen, Calendar, Phone, Printer } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index as membersIndex } from '@/routes/members';
import type { Member, StatusPeminjaman } from '@/types/my-type/library';

interface Props {
    member: Member;
}

const STATUS_PINJAM_CLASS: Record<StatusPeminjaman, string> = {
    dipinjam:
        'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
    kembali:
        'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
    terlambat: 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
    hilang: 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200',
};

export default function AnggotaShow({ member }: Props) {
    const borrowings = member.borrowings ?? [];

    return (
        <>
            <Head title={`Anggota - ${member.nama}`} />

            <div className="flex flex-col gap-6 p-4 md:p-8">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Button variant="ghost" asChild className="-ml-2">
                        <Link href={membersIndex.url()}>
                            <ArrowLeft className="mr-2 h-4 w-4" />
                            Kembali ke Daftar Anggota
                        </Link>
                    </Button>
                    <Button variant="outline" onClick={() => window.print()}>
                        <Printer className="mr-2 h-4 w-4" />
                        Cetak Kartu Anggota
                    </Button>
                </div>

                {/* Kartu Anggota */}
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <div className="rounded-2xl border border-border bg-card p-6 shadow-xs">
                        <div className="flex items-start justify-between">
                            <div>
                                <p className="text-[11px] font-bold tracking-widest text-muted-foreground uppercase">
                                    Kartu Anggota
                                </p>
                                <h1 className="mt-1 text-xl font-black text-foreground">
                                    {member.nama}
                                </h1>
                                <p className="font-mono text-sm font-semibold text-primary">
                                    {member.kode_anggota}
                                </p>
                            </div>
                            <Badge
                                variant={
                                    member.status === 'aktif'
                                        ? 'default'
                                        : 'secondary'
                                }
                            >
                                {member.status.toUpperCase()}
                            </Badge>
                        </div>

                        <div className="mt-5 space-y-2 text-sm text-muted-foreground">
                            <p className="flex items-center gap-2">
                                <Phone className="h-4 w-4 shrink-0" />
                                {member.no_telepon || '-'}
                            </p>
                            <p className="flex items-center gap-2">
                                <Calendar className="h-4 w-4 shrink-0" />
                                Berlaku hingga:{' '}
                                {member.berlaku_hingga
                                    ? member.berlaku_hingga.slice(0, 10)
                                    : '-'}
                            </p>
                            <p>
                                <span className="font-medium text-foreground">
                                    Pekerjaan/Sekolah:
                                </span>{' '}
                                {member.pekerjaan_atau_sekolah || '-'}
                            </p>
                            <p>
                                <span className="font-medium text-foreground">
                                    Alamat:
                                </span>{' '}
                                {member.alamat || '-'}
                            </p>
                        </div>
                    </div>

                    {/* Riwayat Peminjaman */}
                    <div className="overflow-hidden rounded-2xl border border-border bg-card shadow-xs lg:col-span-2">
                        <div className="flex items-center justify-between border-b border-border px-5 py-4">
                            <div className="flex items-center gap-2">
                                <BookOpen className="h-4 w-4 text-primary" />
                                <h2 className="font-bold text-foreground">
                                    Riwayat Peminjaman ({borrowings.length})
                                </h2>
                            </div>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-border bg-muted/50 text-xs font-bold text-muted-foreground uppercase">
                                    <tr>
                                        <th className="px-4 py-3">Transaksi</th>
                                        <th className="px-4 py-3">Buku</th>
                                        <th className="px-4 py-3">
                                            Jatuh Tempo
                                        </th>
                                        <th className="px-4 py-3">Status</th>
                                        <th className="px-4 py-3 text-right">
                                            Denda
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {borrowings.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={5}
                                                className="px-4 py-10 text-center text-muted-foreground"
                                            >
                                                Anggota ini belum memiliki
                                                riwayat peminjaman.
                                            </td>
                                        </tr>
                                    ) : (
                                        borrowings.map((item) => (
                                            <tr key={item.id}>
                                                <td className="px-4 py-3 font-mono text-xs">
                                                    {item.kode_transaksi}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <p className="font-medium text-foreground">
                                                        {item.book_copy?.book
                                                            ?.judul ?? '-'}
                                                    </p>
                                                    <p className="font-mono text-xs text-muted-foreground">
                                                        {
                                                            item.book_copy
                                                                ?.kode_eksemplar
                                                        }
                                                    </p>
                                                </td>
                                                <td className="px-4 py-3 text-xs text-muted-foreground">
                                                    {item.tanggal_jatuh_tempo.slice(
                                                        0,
                                                        10,
                                                    )}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <span
                                                        className={`rounded-full px-2 py-0.5 text-[11px] font-semibold uppercase ${STATUS_PINJAM_CLASS[item.status]}`}
                                                    >
                                                        {item.status}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3 text-right text-xs font-semibold">
                                                    {item.denda > 0
                                                        ? `Rp${item.denda.toLocaleString('id-ID')}`
                                                        : '-'}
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
        </>
    );
}
