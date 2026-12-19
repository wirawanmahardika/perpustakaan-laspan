import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Edit,
    Eye,
    Plus,
    Search,
    Trash2,
    UserCheck,
    Users,
    UserX,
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
    destroy as destroyMember,
    index as membersIndex,
    show as showMember,
    store as storeMember,
    update as updateMember,
} from '@/routes/members';
import type {
    Member,
    PaginatedData,
    StatusAnggota,
} from '@/types/my-type/library';

interface Props {
    members: PaginatedData<Member>;
    filters: {
        search?: string;
        status?: string;
    };
    summary: {
        total_anggota: number;
        anggota_aktif: number;
        anggota_nonaktif: number;
        anggota_diblokir: number;
    };
}

const STATUS_BADGE: Record<StatusAnggota, string> = {
    aktif: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
    nonaktif:
        'bg-slate-100 text-slate-700 dark:bg-slate-500/15 dark:text-slate-300',
    diblokir: 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
};

export default function AnggotaIndex({ members, filters, summary }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? '');
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editing, setEditing] = useState<Member | null>(null);

    const form = useForm<{
        kode_anggota: string;
        nama: string;
        nik: string;
        jenis_kelamin: 'L' | 'P';
        alamat: string;
        no_telepon: string;
        pekerjaan_atau_sekolah: string;
        berlaku_hingga: string;
        status: StatusAnggota;
        foto: File | null;
    }>({
        kode_anggota: '',
        nama: '',
        nik: '',
        jenis_kelamin: 'L',
        alamat: '',
        no_telepon: '',
        pekerjaan_atau_sekolah: '',
        berlaku_hingga: '',
        status: 'aktif',
        foto: null,
    });

    const applyFilter = (overrides?: { search?: string; status?: string }) => {
        const nextSearch = overrides?.search ?? search;
        const nextStatus = overrides?.status ?? status;

        router.get(
            membersIndex.url({
                query: {
                    search: nextSearch || undefined,
                    status: nextStatus || undefined,
                },
            }),
            {},
            { preserveState: true, replace: true },
        );
    };

    const openCreate = () => {
        setEditing(null);
        form.reset();
        form.clearErrors();
        setDialogOpen(true);
    };

    const openEdit = (member: Member) => {
        setEditing(member);
        form.clearErrors();
        form.setData({
            kode_anggota: member.kode_anggota,
            nama: member.nama,
            nik: member.nik ?? '',
            jenis_kelamin: member.jenis_kelamin,
            alamat: member.alamat ?? '',
            no_telepon: member.no_telepon ?? '',
            pekerjaan_atau_sekolah: member.pekerjaan_atau_sekolah ?? '',
            berlaku_hingga: member.berlaku_hingga
                ? member.berlaku_hingga.slice(0, 10)
                : '',
            status: member.status,
            foto: null,
        });
        setDialogOpen(true);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (editing) {
            form.transform((data) => ({ ...data, _method: 'put' }));
            form.post(updateMember.url(editing.id), {
                forceFormData: true,
                onSuccess: () => {
                    toast.success('Data anggota berhasil diperbarui.');
                    setDialogOpen(false);
                },
            });

            return;
        }

        form.transform((data) => data);
        form.post(storeMember.url(), {
            forceFormData: true,
            onSuccess: () => {
                toast.success('Anggota baru berhasil didaftarkan.');
                setDialogOpen(false);
                form.reset();
            },
        });
    };

    const handleDelete = (member: Member) => {
        if (!window.confirm(`Hapus anggota "${member.nama}"?`)) {
            return;
        }

        router.delete(destroyMember.url(member.id), {
            onSuccess: () => toast.success('Data anggota berhasil dihapus.'),
            onError: (errors) => {
                const msg = Object.values(errors)[0];

                if (msg) {
                    toast.error(String(msg));
                }
            },
        });
    };

    return (
        <>
            <Head title="Manajemen Anggota" />

            <div className="flex flex-col gap-6 p-4 md:p-8">
                <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h1 className="text-2xl font-black tracking-tight text-foreground">
                            Anggota / Pemustaka
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Kelola data pendaftaran, masa berlaku kartu, dan
                            riwayat peminjaman anggota.
                        </p>
                    </div>
                    <Button onClick={openCreate}>
                        <Plus className="mr-2 h-4 w-4" />
                        Daftar Anggota
                    </Button>
                </div>

                <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <div className="rounded-xl border border-border bg-card p-4 shadow-xs">
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground uppercase">
                            <span>Total Anggota</span>
                            <Users className="h-4 w-4 text-primary" />
                        </div>
                        <p className="mt-2 text-2xl font-black text-foreground">
                            {summary.total_anggota}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4 shadow-xs">
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground uppercase">
                            <span>Aktif</span>
                            <UserCheck className="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                        </div>
                        <p className="mt-2 text-2xl font-black text-emerald-600 dark:text-emerald-400">
                            {summary.anggota_aktif}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4 shadow-xs">
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground uppercase">
                            <span>Nonaktif</span>
                            <Users className="h-4 w-4 text-muted-foreground" />
                        </div>
                        <p className="mt-2 text-2xl font-black text-foreground">
                            {summary.anggota_nonaktif}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4 shadow-xs">
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground uppercase">
                            <span>Diblokir</span>
                            <UserX className="h-4 w-4 text-red-600 dark:text-red-400" />
                        </div>
                        <p className="mt-2 text-2xl font-black text-red-600 dark:text-red-400">
                            {summary.anggota_diblokir}
                        </p>
                    </div>
                </div>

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
                            placeholder="Cari nama, kode anggota, alamat, atau nomor telepon..."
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
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                        <option value="diblokir">Diblokir</option>
                    </select>
                    <Button variant="secondary" onClick={() => applyFilter()}>
                        Cari
                    </Button>
                </div>

                <div className="overflow-hidden rounded-xl border border-border bg-card shadow-xs">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-border bg-muted/50 text-xs font-bold text-muted-foreground uppercase">
                                <tr>
                                    <th className="px-4 py-3">Kode</th>
                                    <th className="px-4 py-3">Nama Anggota</th>
                                    <th className="px-4 py-3">Kontak</th>
                                    <th className="px-4 py-3 text-center">
                                        Pinjaman Aktif
                                    </th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {members.data.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-12 text-center text-muted-foreground"
                                        >
                                            Belum ada data anggota.
                                        </td>
                                    </tr>
                                ) : (
                                    members.data.map((member) => (
                                        <tr
                                            key={member.id}
                                            className="hover:bg-muted/30"
                                        >
                                            <td className="px-4 py-3 font-mono text-xs font-semibold text-foreground">
                                                {member.kode_anggota}
                                            </td>
                                            <td className="px-4 py-3">
                                                <p className="font-semibold text-foreground">
                                                    {member.nama}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {member.pekerjaan_atau_sekolah ||
                                                        member.alamat ||
                                                        '-'}
                                                </p>
                                            </td>
                                            <td className="px-4 py-3 text-xs text-muted-foreground">
                                                {member.no_telepon || '-'}
                                            </td>
                                            <td className="px-4 py-3 text-center font-semibold">
                                                <span
                                                    className={
                                                        (member.pinjaman_aktif ??
                                                            0) > 0
                                                            ? 'text-amber-600 dark:text-amber-400'
                                                            : 'text-muted-foreground'
                                                    }
                                                >
                                                    {member.pinjaman_aktif ?? 0}
                                                </span>
                                                <span className="text-xs font-normal text-muted-foreground">
                                                    {' '}
                                                    / total{' '}
                                                    {member.total_pinjaman ?? 0}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={`rounded-full px-2.5 py-0.5 text-[11px] font-semibold uppercase ${STATUS_BADGE[member.status]}`}
                                                >
                                                    {member.status}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex justify-end gap-1">
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        asChild
                                                        title="Detail & Riwayat"
                                                    >
                                                        <Link
                                                            href={showMember.url(
                                                                member.id,
                                                            )}
                                                        >
                                                            <Eye className="h-4 w-4" />
                                                        </Link>
                                                    </Button>
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() =>
                                                            openEdit(member)
                                                        }
                                                        title="Edit Anggota"
                                                    >
                                                        <Edit className="h-4 w-4" />
                                                    </Button>
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        className="text-destructive hover:text-destructive"
                                                        onClick={() =>
                                                            handleDelete(member)
                                                        }
                                                        title="Hapus Anggota"
                                                    >
                                                        <Trash2 className="h-4 w-4" />
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {members.last_page > 1 && (
                        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-border px-4 py-3 text-xs text-muted-foreground">
                            <span>
                                Halaman {members.current_page} dari{' '}
                                {members.last_page} ({members.total} anggota)
                            </span>
                            <div className="flex flex-wrap gap-1">
                                {members.links.map((link, idx) => (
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

            <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                <DialogContent className="max-h-[90vh] max-w-xl overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            {editing
                                ? 'Edit Data Anggota'
                                : 'Daftar Anggota Baru'}
                        </DialogTitle>
                        <DialogDescription>
                            Anggota dikelola oleh petugas perpustakaan tanpa
                            memerlukan akun login.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            {!editing && (
                                <div>
                                    <Label htmlFor="kode_anggota">
                                        Kode Anggota (opsional)
                                    </Label>
                                    <Input
                                        id="kode_anggota"
                                        value={form.data.kode_anggota}
                                        onChange={(e) =>
                                            form.setData(
                                                'kode_anggota',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Otomatis jika kosong"
                                    />
                                </div>
                            )}
                            <div className={editing ? 'md:col-span-2' : ''}>
                                <Label htmlFor="nama">Nama Lengkap *</Label>
                                <Input
                                    id="nama"
                                    value={form.data.nama}
                                    onChange={(e) =>
                                        form.setData('nama', e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div>
                                <Label htmlFor="jenis_kelamin">
                                    Jenis Kelamin *
                                </Label>
                                <select
                                    id="jenis_kelamin"
                                    value={form.data.jenis_kelamin}
                                    onChange={(e) =>
                                        form.setData(
                                            'jenis_kelamin',
                                            e.target.value as 'L' | 'P',
                                        )
                                    }
                                    className="mt-1 h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>
                            <div>
                                <Label htmlFor="status">Status *</Label>
                                <select
                                    id="status"
                                    value={form.data.status}
                                    onChange={(e) =>
                                        form.setData(
                                            'status',
                                            e.target.value as StatusAnggota,
                                        )
                                    }
                                    className="mt-1 h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="aktif">Aktif</option>
                                    <option value="nonaktif">Nonaktif</option>
                                    <option value="diblokir">Diblokir</option>
                                </select>
                            </div>
                            <div>
                                <Label htmlFor="no_telepon">No. Telepon</Label>
                                <Input
                                    id="no_telepon"
                                    value={form.data.no_telepon}
                                    onChange={(e) =>
                                        form.setData(
                                            'no_telepon',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div>
                                <Label htmlFor="nik">NIK (Opsional)</Label>
                                <Input
                                    id="nik"
                                    value={form.data.nik}
                                    onChange={(e) =>
                                        form.setData('nik', e.target.value)
                                    }
                                />
                            </div>
                            <div>
                                <Label htmlFor="pekerjaan_atau_sekolah">
                                    Pekerjaan / Sekolah
                                </Label>
                                <Input
                                    id="pekerjaan_atau_sekolah"
                                    value={form.data.pekerjaan_atau_sekolah}
                                    onChange={(e) =>
                                        form.setData(
                                            'pekerjaan_atau_sekolah',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div>
                                <Label htmlFor="berlaku_hingga">
                                    Berlaku Hingga
                                </Label>
                                <Input
                                    id="berlaku_hingga"
                                    type="date"
                                    value={form.data.berlaku_hingga}
                                    onChange={(e) =>
                                        form.setData(
                                            'berlaku_hingga',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="md:col-span-2">
                                <Label htmlFor="alamat">Alamat</Label>
                                <Input
                                    id="alamat"
                                    value={form.data.alamat}
                                    onChange={(e) =>
                                        form.setData('alamat', e.target.value)
                                    }
                                />
                            </div>
                            <div className="md:col-span-2">
                                <Label htmlFor="foto">
                                    Foto Anggota (Opsional)
                                </Label>
                                <Input
                                    id="foto"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    onChange={(e) =>
                                        form.setData(
                                            'foto',
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                            </div>
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setDialogOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {editing
                                    ? 'Simpan Perubahan'
                                    : 'Daftarkan Anggota'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}
