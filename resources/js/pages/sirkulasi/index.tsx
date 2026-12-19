import { Head, router, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeftRight,
    Banknote,
    CalendarPlus,
    CheckCircle2,
    Clock,
    Plus,
    RotateCcw,
    Search,
} from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    extend as extendBorrowing,
    index as borrowingsIndex,
    payFine as payBorrowingFine,
    returnMethod as returnBorrowingBook,
    store as storeBorrowing,
} from '@/routes/borrowings';
import type {
    Borrowing,
    KondisiEksemplar,
    PaginatedData,
    StatusPeminjaman,
} from '@/types/my-type/library';

interface Props {
    borrowings: PaginatedData<Borrowing>;
    filters: {
        search?: string;
        status?: string;
    };
    members: Array<{ id: number; kode_anggota: string; nama: string }>;
    available_copies: Array<{
        id: number;
        book_id: number;
        kode_eksemplar: string;
        kondisi: KondisiEksemplar;
        book?: { id: number; judul: string; penulis: string };
    }>;
    rules: {
        maks_buku_pinjam: number;
        lama_pinjam_hari: number;
        maks_perpanjangan: number;
        denda_per_hari: number;
    };
    summary: {
        sedang_dipinjam: number;
        terlambat: number;
        kembali_hari_ini: number;
        denda_belum_lunas: number;
    };
}

const STATUS_BADGE: Record<StatusPeminjaman, string> = {
    dipinjam:
        'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
    terlambat: 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
    kembali:
        'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
    hilang: 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200',
};

export default function SirkulasiIndex({
    borrowings,
    filters,
    members,
    available_copies,
    rules,
    summary,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? '');
    const [loanDialogOpen, setLoanDialogOpen] = useState(false);
    const [returningItem, setReturningItem] = useState<Borrowing | null>(null);

    const loanForm = useForm({
        member_id: '',
        book_copy_id: '',
        tanggal_pinjam: new Date().toISOString().slice(0, 10),
        catatan: '',
    });

    const returnForm = useForm<{
        tanggal_kembali: string;
        bayar_denda: boolean;
        kondisi_buku: KondisiEksemplar;
        catatan: string;
    }>({
        tanggal_kembali: new Date().toISOString().slice(0, 10),
        bayar_denda: true,
        kondisi_buku: 'baik',
        catatan: '',
    });

    const applyFilter = (overrides?: { search?: string; status?: string }) => {
        const nextSearch = overrides?.search ?? search;
        const nextStatus = overrides?.status ?? status;

        router.get(
            borrowingsIndex.url({
                query: {
                    search: nextSearch || undefined,
                    status: nextStatus || undefined,
                },
            }),
            {},
            { preserveState: true, replace: true },
        );
    };

    const handleLoanSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        loanForm.post(storeBorrowing.url(), {
            onSuccess: () => {
                toast.success('Transaksi peminjaman berhasil dicatat.');
                setLoanDialogOpen(false);
                loanForm.reset();
            },
            onError: (errors) => {
                const msg = Object.values(errors)[0];

                if (msg) {
                    toast.error(String(msg));
                }
            },
        });
    };

    const openReturnDialog = (item: Borrowing) => {
        setReturningItem(item);
        returnForm.setData({
            tanggal_kembali: new Date().toISOString().slice(0, 10),
            bayar_denda: true,
            kondisi_buku: item.book_copy?.kondisi ?? 'baik',
            catatan: item.catatan ?? '',
        });
    };

    const handleReturnSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (!returningItem) {
            return;
        }

        returnForm.post(returnBorrowingBook.url(returningItem.id), {
            onSuccess: () => {
                toast.success('Pengembalian buku berhasil diproses.');
                setReturningItem(null);
            },
            onError: (errors) => {
                const msg = Object.values(errors)[0];

                if (msg) {
                    toast.error(String(msg));
                }
            },
        });
    };

    const handleExtend = (item: Borrowing) => {
        if (
            !window.confirm(
                `Perpanjang masa pinjam ${item.kode_transaksi} selama ${rules.lama_pinjam_hari} hari?`,
            )
        ) {
            return;
        }

        router.post(
            extendBorrowing.url(item.id),
            {},
            {
                preserveScroll: true,
                onSuccess: () => toast.success('Masa pinjam diperpanjang.'),
                onError: (errors) => {
                    const msg = Object.values(errors)[0];

                    if (msg) {
                        toast.error(String(msg));
                    }
                },
            },
        );
    };

    const handlePayFine = (item: Borrowing) => {
        if (
            !window.confirm(
                `Tandai denda Rp${item.denda.toLocaleString('id-ID')} sebagai LUNAS?`,
            )
        ) {
            return;
        }

        router.post(
            payBorrowingFine.url(item.id),
            {},
            {
                preserveScroll: true,
                onSuccess: () => toast.success('Denda ditandai lunas.'),
            },
        );
    };

    const formatRupiah = (amount: number) =>
        `Rp${amount.toLocaleString('id-ID')}`;

    return (
        <>
            <Head title="Sirkulasi Perpustakaan" />

            <div className="flex flex-col gap-6 p-4 md:p-8">
                <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h1 className="text-2xl font-black tracking-tight text-foreground">
                            Sirkulasi Peminjaman & Pengembalian
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Aturan aktif: Maks {rules.maks_buku_pinjam} buku ·{' '}
                            {rules.lama_pinjam_hari} hari · Perpanjangan{' '}
                            {rules.maks_perpanjangan}x · Denda{' '}
                            {formatRupiah(rules.denda_per_hari)}/hari.
                        </p>
                    </div>
                    <Button onClick={() => setLoanDialogOpen(true)}>
                        <Plus className="mr-2 h-4 w-4" />
                        Peminjaman Baru
                    </Button>
                </div>

                {/* Ringkasan */}
                <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <div className="rounded-xl border border-border bg-card p-4 shadow-xs">
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground uppercase">
                            <span>Sedang Dipinjam</span>
                            <ArrowLeftRight className="h-4 w-4 text-blue-600 dark:text-blue-400" />
                        </div>
                        <p className="mt-2 text-2xl font-black text-foreground">
                            {summary.sedang_dipinjam}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4 shadow-xs">
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground uppercase">
                            <span>Terlambat</span>
                            <AlertCircle className="h-4 w-4 text-red-600 dark:text-red-400" />
                        </div>
                        <p className="mt-2 text-2xl font-black text-red-600 dark:text-red-400">
                            {summary.terlambat}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4 shadow-xs">
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground uppercase">
                            <span>Kembali Hari Ini</span>
                            <CheckCircle2 className="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                        </div>
                        <p className="mt-2 text-2xl font-black text-emerald-600 dark:text-emerald-400">
                            {summary.kembali_hari_ini}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4 shadow-xs">
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground uppercase">
                            <span>Denda Belum Lunas</span>
                            <Banknote className="h-4 w-4 text-amber-600 dark:text-amber-400" />
                        </div>
                        <p className="mt-2 text-xl font-black text-amber-600 dark:text-amber-400">
                            {formatRupiah(summary.denda_belum_lunas)}
                        </p>
                    </div>
                </div>

                {/* Filter */}
                <div className="flex flex-col gap-3 rounded-xl border border-border bg-card p-4 md:flex-row">
                    <form
                        className="relative flex-1"
                        onSubmit={(e) => {
                            e.preventDefault();
                            applyFilter();
                        }}
                    >
                        <Search className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari kode transaksi, nama/kode anggota, judul, atau kode eksemplar..."
                            className="pl-9"
                        />
                    </form>
                    <select
                        value={status}
                        onChange={(e) => {
                            setStatus(e.target.value);
                            applyFilter({ status: e.target.value });
                        }}
                        className="h-9 rounded-md border border-input bg-background px-3 text-sm text-foreground"
                    >
                        <option value="">Semua Status</option>
                        <option value="dipinjam">Sedang Dipinjam</option>
                        <option value="terlambat">Terlambat</option>
                        <option value="kembali">Sudah Kembali</option>
                        <option value="hilang">Hilang</option>
                    </select>
                    <Button variant="secondary" onClick={() => applyFilter()}>
                        Cari
                    </Button>
                </div>

                {/* Tabel Transaksi */}
                <div className="overflow-hidden rounded-xl border border-border bg-card shadow-xs">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-border bg-muted/50 text-xs font-bold text-muted-foreground uppercase">
                                <tr>
                                    <th className="px-4 py-3">Transaksi</th>
                                    <th className="px-4 py-3">Anggota</th>
                                    <th className="px-4 py-3">Buku</th>
                                    <th className="px-4 py-3">Jatuh Tempo</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">
                                        Denda
                                    </th>
                                    <th className="px-4 py-3 text-right">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {borrowings.data.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={7}
                                            className="px-4 py-12 text-center text-muted-foreground"
                                        >
                                            Belum ada transaksi sirkulasi.
                                        </td>
                                    </tr>
                                ) : (
                                    borrowings.data.map((item) => {
                                        const isActive =
                                            item.status === 'dipinjam' ||
                                            item.status === 'terlambat';
                                        const feeDisplay =
                                            item.estimasi_denda ?? item.denda;

                                        return (
                                            <tr
                                                key={item.id}
                                                className="hover:bg-muted/30"
                                            >
                                                <td className="px-4 py-3">
                                                    <p className="font-mono text-xs font-semibold text-foreground">
                                                        {item.kode_transaksi}
                                                    </p>
                                                    <p className="text-[11px] text-muted-foreground">
                                                        {item.tanggal_pinjam.slice(
                                                            0,
                                                            10,
                                                        )}
                                                    </p>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <p className="font-semibold text-foreground">
                                                        {item.member?.nama ??
                                                            '-'}
                                                    </p>
                                                    <p className="font-mono text-[11px] text-muted-foreground">
                                                        {item.member
                                                            ?.kode_anggota ??
                                                            '-'}
                                                    </p>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <p className="font-medium text-foreground">
                                                        {item.book_copy?.book
                                                            ?.judul ?? '-'}
                                                    </p>
                                                    <p className="font-mono text-[11px] text-muted-foreground">
                                                        {item.book_copy
                                                            ?.kode_eksemplar ??
                                                            '-'}
                                                    </p>
                                                </td>
                                                <td className="px-4 py-3 text-xs">
                                                    <p className="flex items-center gap-1 font-medium text-foreground">
                                                        <Clock className="h-3.5 w-3.5 text-muted-foreground" />
                                                        {item.tanggal_jatuh_tempo.slice(
                                                            0,
                                                            10,
                                                        )}
                                                    </p>
                                                    {item.jumlah_perpanjangan >
                                                        0 && (
                                                        <p className="text-[11px] text-muted-foreground">
                                                            Diperpanjang{' '}
                                                            {
                                                                item.jumlah_perpanjangan
                                                            }
                                                            x
                                                        </p>
                                                    )}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <span
                                                        className={`rounded-full px-2.5 py-0.5 text-[11px] font-semibold uppercase ${STATUS_BADGE[item.status]}`}
                                                    >
                                                        {item.status}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3 text-right text-xs">
                                                    {feeDisplay > 0 ? (
                                                        <div>
                                                            <p className="font-bold text-red-600 dark:text-red-400">
                                                                {formatRupiah(
                                                                    feeDisplay,
                                                                )}
                                                            </p>
                                                            <p className="text-[10px] text-muted-foreground uppercase">
                                                                {isActive
                                                                    ? 'estimasi'
                                                                    : item.status_denda.replace(
                                                                          '_',
                                                                          ' ',
                                                                      )}
                                                            </p>
                                                        </div>
                                                    ) : (
                                                        <span className="text-muted-foreground">
                                                            -
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <div className="flex justify-end gap-1">
                                                        {item.status ===
                                                            'dipinjam' &&
                                                            item.jumlah_perpanjangan <
                                                                rules.maks_perpanjangan && (
                                                                <Button
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() =>
                                                                        handleExtend(
                                                                            item,
                                                                        )
                                                                    }
                                                                    title="Perpanjang"
                                                                >
                                                                    <CalendarPlus className="h-3.5 w-3.5" />
                                                                </Button>
                                                            )}
                                                        {isActive && (
                                                            <Button
                                                                size="sm"
                                                                onClick={() =>
                                                                    openReturnDialog(
                                                                        item,
                                                                    )
                                                                }
                                                            >
                                                                <RotateCcw className="mr-1 h-3.5 w-3.5" />
                                                                Kembali
                                                            </Button>
                                                        )}
                                                        {!isActive &&
                                                            item.status_denda ===
                                                                'belum_lunas' && (
                                                                <Button
                                                                    size="sm"
                                                                    variant="outline"
                                                                    onClick={() =>
                                                                        handlePayFine(
                                                                            item,
                                                                        )
                                                                    }
                                                                >
                                                                    <Banknote className="mr-1 h-3.5 w-3.5" />
                                                                    Lunas
                                                                </Button>
                                                            )}
                                                    </div>
                                                </td>
                                            </tr>
                                        );
                                    })
                                )}
                            </tbody>
                        </table>
                    </div>

                    {borrowings.last_page > 1 && (
                        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-border px-4 py-3 text-xs text-muted-foreground">
                            <span>
                                Halaman {borrowings.current_page} dari{' '}
                                {borrowings.last_page} ({borrowings.total}{' '}
                                transaksi)
                            </span>
                            <div className="flex flex-wrap gap-1">
                                {borrowings.links.map((link, idx) => (
                                    <Button
                                        key={idx}
                                        size="sm"
                                        variant={
                                            link.active ? 'default' : 'outline'
                                        }
                                        disabled={!link.url}
                                        onClick={() => {
                                            if (link.url) {
                                                router.visit(link.url, {
                                                    preserveState: true,
                                                });
                                            }
                                        }}
                                        dangerouslySetInnerHTML={{
                                            __html: link.label,
                                        }}
                                    />
                                ))}
                            </div>
                        </div>
                    )}
                </div>
            </div>

            {/* Dialog Peminjaman Baru */}
            <Dialog open={loanDialogOpen} onOpenChange={setLoanDialogOpen}>
                <DialogContent className="max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Catat Peminjaman Baru</DialogTitle>
                        <DialogDescription>
                            Pilih anggota aktif dan eksemplar buku yang sedang
                            tersedia. Jatuh tempo dihitung otomatis{' '}
                            {rules.lama_pinjam_hari} hari.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleLoanSubmit} className="space-y-4">
                        <div>
                            <Label htmlFor="member_id">Anggota *</Label>
                            <select
                                id="member_id"
                                required
                                value={loanForm.data.member_id}
                                onChange={(e) =>
                                    loanForm.setData(
                                        'member_id',
                                        e.target.value,
                                    )
                                }
                                className="mt-1 h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="">-- Pilih Anggota --</option>
                                {members.map((m) => (
                                    <option key={m.id} value={m.id}>
                                        {m.kode_anggota} - {m.nama}
                                    </option>
                                ))}
                            </select>
                            {loanForm.errors.member_id && (
                                <p className="mt-1 text-xs text-destructive">
                                    {loanForm.errors.member_id}
                                </p>
                            )}
                        </div>
                        <div>
                            <Label htmlFor="book_copy_id">
                                Eksemplar Buku Tersedia *
                            </Label>
                            <select
                                id="book_copy_id"
                                required
                                value={loanForm.data.book_copy_id}
                                onChange={(e) =>
                                    loanForm.setData(
                                        'book_copy_id',
                                        e.target.value,
                                    )
                                }
                                className="mt-1 h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="">-- Pilih Eksemplar --</option>
                                {available_copies.map((c) => (
                                    <option key={c.id} value={c.id}>
                                        {c.kode_eksemplar} —{' '}
                                        {c.book?.judul ?? 'Tanpa Judul'}
                                    </option>
                                ))}
                            </select>
                            {loanForm.errors.book_copy_id && (
                                <p className="mt-1 text-xs text-destructive">
                                    {loanForm.errors.book_copy_id}
                                </p>
                            )}
                        </div>
                        <div>
                            <Label htmlFor="tanggal_pinjam">
                                Tanggal Pinjam
                            </Label>
                            <Input
                                id="tanggal_pinjam"
                                type="date"
                                value={loanForm.data.tanggal_pinjam}
                                onChange={(e) =>
                                    loanForm.setData(
                                        'tanggal_pinjam',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>
                        <div>
                            <Label htmlFor="catatan">Catatan (Opsional)</Label>
                            <Input
                                id="catatan"
                                value={loanForm.data.catatan}
                                onChange={(e) =>
                                    loanForm.setData('catatan', e.target.value)
                                }
                            />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setLoanDialogOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={loanForm.processing}
                            >
                                Simpan Peminjaman
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Dialog Pengembalian */}
            <Dialog
                open={Boolean(returningItem)}
                onOpenChange={(open) => {
                    if (!open) {
                        setReturningItem(null);
                    }
                }}
            >
                <DialogContent className="max-w-md">
                    <DialogHeader>
                        <DialogTitle>Proses Pengembalian Buku</DialogTitle>
                        <DialogDescription>
                            {returningItem?.kode_transaksi} —{' '}
                            {returningItem?.book_copy?.book?.judul}
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleReturnSubmit} className="space-y-4">
                        {(returningItem?.estimasi_denda ?? 0) > 0 && (
                            <div className="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                                Estimasi denda keterlambatan saat ini:{' '}
                                <strong>
                                    {formatRupiah(
                                        returningItem?.estimasi_denda ?? 0,
                                    )}
                                </strong>
                            </div>
                        )}
                        <div>
                            <Label htmlFor="tanggal_kembali">
                                Tanggal Kembali
                            </Label>
                            <Input
                                id="tanggal_kembali"
                                type="date"
                                value={returnForm.data.tanggal_kembali}
                                onChange={(e) =>
                                    returnForm.setData(
                                        'tanggal_kembali',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>
                        <div>
                            <Label htmlFor="kondisi_buku">
                                Kondisi Buku Saat Dikembalikan
                            </Label>
                            <select
                                id="kondisi_buku"
                                value={returnForm.data.kondisi_buku}
                                onChange={(e) =>
                                    returnForm.setData(
                                        'kondisi_buku',
                                        e.target.value as KondisiEksemplar,
                                    )
                                }
                                className="mt-1 h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="baik">Baik</option>
                                <option value="rusak_ringan">
                                    Rusak Ringan
                                </option>
                                <option value="rusak_berat">
                                    Rusak Berat (Masuk Perbaikan)
                                </option>
                                <option value="hilang">Hilang</option>
                            </select>
                        </div>
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={returnForm.data.bayar_denda}
                                onChange={(e) =>
                                    returnForm.setData(
                                        'bayar_denda',
                                        e.target.checked,
                                    )
                                }
                            />
                            Tandai denda langsung lunas (jika ada)
                        </label>
                        <div>
                            <Label htmlFor="return_catatan">
                                Catatan (Opsional)
                            </Label>
                            <Input
                                id="return_catatan"
                                value={returnForm.data.catatan}
                                onChange={(e) =>
                                    returnForm.setData(
                                        'catatan',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setReturningItem(null)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={returnForm.processing}
                            >
                                Konfirmasi Kembali
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}
