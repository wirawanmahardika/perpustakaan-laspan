import { Head, router, useForm } from '@inertiajs/react';
import {
    BookCopy as BookCopyIcon,
    BookOpen,
    Edit,
    Layers,
    Plus,
    Search,
    Tag,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Badge } from '@/components/ui/badge';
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
    destroy as destroyBook,
    index as booksIndex,
    store as storeBook,
    update as updateBook,
} from '@/routes/books';
import {
    destroy as destroyCopy,
    store as storeCopy,
    update as updateCopy,
} from '@/routes/books/copies';
import {
    destroy as destroyCategory,
    store as storeCategory,
} from '@/routes/categories';
import type {
    Book,
    BookCopy,
    Category,
    JenisKoleksi,
    KondisiEksemplar,
    PaginatedData,
    StatusEksemplar,
} from '@/types/my-type/library';

interface Props {
    books: PaginatedData<Book>;
    categories: Category[];
    filters: {
        search?: string;
        category_id?: string;
        jenis_koleksi?: string;
    };
    summary: {
        total_judul: number;
        total_eksemplar: number;
        eksemplar_tersedia: number;
        eksemplar_dipinjam: number;
    };
}

const JENIS_LABEL: Record<JenisKoleksi, string> = {
    fiksi: 'Fiksi',
    nonfiksi: 'Non-Fiksi',
    referensi: 'Referensi',
    digital: 'Digital',
};

const STATUS_COPY_COLOR: Record<StatusEksemplar, string> = {
    tersedia:
        'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
    dipinjam:
        'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
    perbaikan:
        'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
    hilang: 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
};

export default function BukuIndex({
    books,
    categories,
    filters,
    summary,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [categoryId, setCategoryId] = useState(filters.category_id ?? '');
    const [jenisKoleksi, setJenisKoleksi] = useState(
        filters.jenis_koleksi ?? '',
    );

    const [bookDialogOpen, setBookDialogOpen] = useState(false);
    const [editingBook, setEditingBook] = useState<Book | null>(null);
    const [categoryDialogOpen, setCategoryDialogOpen] = useState(false);
    const [copyBook, setCopyBook] = useState<Book | null>(null);

    const bookForm = useForm<{
        category_id: string;
        judul: string;
        penulis: string;
        penerbit: string;
        tahun_terbit: string;
        isbn: string;
        kode_ddc: string;
        jenis_koleksi: JenisKoleksi;
        lokasi_rak: string;
        deskripsi: string;
        jumlah_eksemplar_awal: string;
        cover: File | null;
        file_digital: File | null;
    }>({
        category_id: '',
        judul: '',
        penulis: '',
        penerbit: '',
        tahun_terbit: '',
        isbn: '',
        kode_ddc: '',
        jenis_koleksi: 'nonfiksi',
        lokasi_rak: '',
        deskripsi: '',
        jumlah_eksemplar_awal: '1',
        cover: null,
        file_digital: null,
    });

    const categoryForm = useForm({
        nama: '',
        kode_ddc: '',
    });

    const copyForm = useForm<{
        kode_eksemplar: string;
        kondisi: KondisiEksemplar;
        status: 'tersedia' | 'perbaikan' | 'hilang';
    }>({
        kode_eksemplar: '',
        kondisi: 'baik',
        status: 'tersedia',
    });

    const applyFilter = (overrides?: {
        search?: string;
        category_id?: string;
        jenis_koleksi?: string;
    }) => {
        const nextSearch = overrides?.search ?? search;
        const nextCategory = overrides?.category_id ?? categoryId;
        const nextJenis = overrides?.jenis_koleksi ?? jenisKoleksi;

        router.get(
            booksIndex.url({
                query: {
                    search: nextSearch || undefined,
                    category_id: nextCategory || undefined,
                    jenis_koleksi: nextJenis || undefined,
                },
            }),
            {},
            { preserveState: true, replace: true },
        );
    };

    const openCreateDialog = () => {
        setEditingBook(null);
        bookForm.reset();
        bookForm.clearErrors();
        setBookDialogOpen(true);
    };

    const openEditDialog = (book: Book) => {
        setEditingBook(book);
        bookForm.clearErrors();
        bookForm.setData({
            category_id: book.category_id ? String(book.category_id) : '',
            judul: book.judul,
            penulis: book.penulis,
            penerbit: book.penerbit ?? '',
            tahun_terbit: book.tahun_terbit ? String(book.tahun_terbit) : '',
            isbn: book.isbn ?? '',
            kode_ddc: book.kode_ddc ?? '',
            jenis_koleksi: book.jenis_koleksi,
            lokasi_rak: book.lokasi_rak ?? '',
            deskripsi: book.deskripsi ?? '',
            jumlah_eksemplar_awal: '0',
            cover: null,
            file_digital: null,
        });
        setBookDialogOpen(true);
    };

    const handleBookSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (editingBook) {
            bookForm.transform((data) => ({
                ...data,
                _method: 'put',
            }));
            bookForm.post(updateBook.url(editingBook.id), {
                forceFormData: true,
                onSuccess: () => {
                    toast.success('Data buku berhasil diperbarui.');
                    setBookDialogOpen(false);
                },
            });

            return;
        }

        bookForm.transform((data) => data);
        bookForm.post(storeBook.url(), {
            forceFormData: true,
            onSuccess: () => {
                toast.success('Buku baru berhasil ditambahkan.');
                setBookDialogOpen(false);
                bookForm.reset();
            },
        });
    };

    const handleDeleteBook = (book: Book) => {
        if (
            !window.confirm(
                `Hapus buku "${book.judul}" beserta seluruh eksemplarnya?`,
            )
        ) {
            return;
        }

        router.delete(destroyBook.url(book.id), {
            onSuccess: () => toast.success('Buku berhasil dihapus.'),
            onError: (errors) => {
                const msg = Object.values(errors)[0];

                if (msg) {
                    toast.error(String(msg));
                }
            },
        });
    };

    const handleCategorySubmit = (e: React.FormEvent) => {
        e.preventDefault();
        categoryForm.post(storeCategory.url(), {
            onSuccess: () => {
                toast.success('Kategori berhasil ditambahkan.');
                categoryForm.reset();
            },
        });
    };

    const handleDeleteCategory = (category: Category) => {
        if (!window.confirm(`Hapus kategori "${category.nama}"?`)) {
            return;
        }

        router.delete(destroyCategory.url(category.id), {
            onSuccess: () => toast.success('Kategori berhasil dihapus.'),
        });
    };

    const handleCopySubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (!copyBook) {
            return;
        }

        copyForm.post(storeCopy.url(copyBook.id), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Eksemplar baru berhasil ditambahkan.');
                copyForm.reset();
                setCopyBook(null);
            },
        });
    };

    const handleToggleCopyStatus = (
        copy: BookCopy,
        status: StatusEksemplar,
    ) => {
        router.put(
            updateCopy.url(copy.id),
            { kondisi: copy.kondisi, status },
            {
                preserveScroll: true,
                onSuccess: () => toast.success('Status eksemplar diperbarui.'),
            },
        );
    };

    const handleDeleteCopy = (copy: BookCopy) => {
        if (!window.confirm(`Hapus eksemplar ${copy.kode_eksemplar}?`)) {
            return;
        }

        router.delete(destroyCopy.url(copy.id), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Eksemplar dihapus.');
                setCopyBook(null);
            },
            onError: (errors) => {
                const msg = Object.values(errors)[0];

                if (msg) {
                    toast.error(String(msg));
                }
            },
        });
    };

    const activeCopyBook = copyBook
        ? (books.data.find((b) => b.id === copyBook.id) ?? copyBook)
        : null;

    return (
        <>
            <Head title="Katalog Buku" />

            <div className="flex flex-col gap-6 p-4 md:p-8">
                {/* Header */}
                <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h1 className="text-2xl font-black tracking-tight text-foreground">
                            Katalog Buku & Eksemplar
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Kelola koleksi buku, klasifikasi DDC, serta kode
                            eksemplar fisik perpustakaan.
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Button
                            variant="outline"
                            onClick={() => setCategoryDialogOpen(true)}
                        >
                            <Tag className="mr-2 h-4 w-4" />
                            Kategori DDC
                        </Button>
                        <Button onClick={openCreateDialog}>
                            <Plus className="mr-2 h-4 w-4" />
                            Tambah Buku
                        </Button>
                    </div>
                </div>

                {/* Ringkasan */}
                <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <div className="rounded-xl border border-border bg-card p-4 shadow-xs">
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground uppercase">
                            <span>Total Judul</span>
                            <BookOpen className="h-4 w-4 text-primary" />
                        </div>
                        <p className="mt-2 text-2xl font-black text-foreground">
                            {summary.total_judul}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4 shadow-xs">
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground uppercase">
                            <span>Total Eksemplar</span>
                            <Layers className="h-4 w-4 text-blue-600 dark:text-blue-400" />
                        </div>
                        <p className="mt-2 text-2xl font-black text-foreground">
                            {summary.total_eksemplar}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4 shadow-xs">
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground uppercase">
                            <span>Tersedia</span>
                            <BookCopyIcon className="h-4 w-4 text-emerald-600 dark:text-emerald-400" />
                        </div>
                        <p className="mt-2 text-2xl font-black text-emerald-600 dark:text-emerald-400">
                            {summary.eksemplar_tersedia}
                        </p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4 shadow-xs">
                        <div className="flex items-center justify-between text-xs font-semibold text-muted-foreground uppercase">
                            <span>Dipinjam</span>
                            <BookOpen className="h-4 w-4 text-amber-600 dark:text-amber-400" />
                        </div>
                        <p className="mt-2 text-2xl font-black text-amber-600 dark:text-amber-400">
                            {summary.eksemplar_dipinjam}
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
                            placeholder="Cari judul, penulis, ISBN, DDC, atau kode eksemplar..."
                            className="pl-9"
                        />
                    </form>
                    <select
                        value={categoryId}
                        onChange={(e) => {
                            setCategoryId(e.target.value);
                            applyFilter({ category_id: e.target.value });
                        }}
                        className="h-9 rounded-md border border-input bg-background px-3 text-sm text-foreground"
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
                        className="h-9 rounded-md border border-input bg-background px-3 text-sm text-foreground"
                    >
                        <option value="">Semua Jenis</option>
                        <option value="fiksi">Fiksi</option>
                        <option value="nonfiksi">Non-Fiksi</option>
                        <option value="referensi">Referensi</option>
                        <option value="digital">Digital</option>
                    </select>
                    <Button variant="secondary" onClick={() => applyFilter()}>
                        Cari
                    </Button>
                </div>

                {/* Tabel Buku */}
                <div className="overflow-hidden rounded-xl border border-border bg-card shadow-xs">
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-border bg-muted/50 text-xs font-bold text-muted-foreground uppercase">
                                <tr>
                                    <th className="px-4 py-3">Buku</th>
                                    <th className="px-4 py-3">
                                        Kategori / DDC
                                    </th>
                                    <th className="px-4 py-3">Jenis</th>
                                    <th className="px-4 py-3">Rak</th>
                                    <th className="px-4 py-3 text-center">
                                        Eksemplar
                                    </th>
                                    <th className="px-4 py-3 text-right">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {books.data.length === 0 ? (
                                    <tr>
                                        <td
                                            colSpan={6}
                                            className="px-4 py-12 text-center text-muted-foreground"
                                        >
                                            Belum ada data buku yang sesuai
                                            pencarian.
                                        </td>
                                    </tr>
                                ) : (
                                    books.data.map((book) => (
                                        <tr
                                            key={book.id}
                                            className="hover:bg-muted/30"
                                        >
                                            <td className="px-4 py-3">
                                                <div className="flex items-center gap-3">
                                                    {book.cover_url ? (
                                                        <img
                                                            src={book.cover_url}
                                                            alt={book.judul}
                                                            className="h-14 w-10 shrink-0 rounded object-cover"
                                                        />
                                                    ) : (
                                                        <div className="flex h-14 w-10 shrink-0 items-center justify-center rounded bg-muted text-muted-foreground">
                                                            <BookOpen className="h-4 w-4" />
                                                        </div>
                                                    )}
                                                    <div className="min-w-0">
                                                        <p className="truncate font-semibold text-foreground">
                                                            {book.judul}
                                                        </p>
                                                        <p className="truncate text-xs text-muted-foreground">
                                                            {book.penulis}
                                                            {book.tahun_terbit
                                                                ? ` · ${book.tahun_terbit}`
                                                                : ''}
                                                        </p>
                                                        {book.isbn && (
                                                            <p className="text-[11px] text-muted-foreground">
                                                                ISBN:{' '}
                                                                {book.isbn}
                                                            </p>
                                                        )}
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-xs">
                                                <p className="font-medium text-foreground">
                                                    {book.category?.nama ?? '-'}
                                                </p>
                                                <p className="text-muted-foreground">
                                                    DDC: {book.kode_ddc ?? '-'}
                                                </p>
                                            </td>
                                            <td className="px-4 py-3">
                                                <Badge variant="outline">
                                                    {
                                                        JENIS_LABEL[
                                                            book.jenis_koleksi
                                                        ]
                                                    }
                                                </Badge>
                                            </td>
                                            <td className="px-4 py-3 text-xs text-muted-foreground">
                                                {book.lokasi_rak ?? '-'}
                                            </td>
                                            <td className="px-4 py-3 text-center">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setCopyBook(book)
                                                    }
                                                    className="inline-flex items-center gap-1 rounded-full bg-muted px-2.5 py-1 text-xs font-semibold text-foreground hover:bg-muted/80"
                                                >
                                                    <span className="text-emerald-600 dark:text-emerald-400">
                                                        {book.tersedia_eksemplar ??
                                                            0}
                                                    </span>
                                                    <span>/</span>
                                                    <span>
                                                        {book.total_eksemplar ??
                                                            0}
                                                    </span>
                                                </button>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex justify-end gap-1">
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() =>
                                                            setCopyBook(book)
                                                        }
                                                        title="Kelola Eksemplar"
                                                    >
                                                        <BookCopyIcon className="h-4 w-4" />
                                                    </Button>
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() =>
                                                            openEditDialog(book)
                                                        }
                                                        title="Edit Buku"
                                                    >
                                                        <Edit className="h-4 w-4" />
                                                    </Button>
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        className="text-destructive hover:text-destructive"
                                                        onClick={() =>
                                                            handleDeleteBook(
                                                                book,
                                                            )
                                                        }
                                                        title="Hapus Buku"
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

                    {/* Pagination */}
                    {books.last_page > 1 && (
                        <div className="flex flex-wrap items-center justify-between gap-2 border-t border-border px-4 py-3 text-xs text-muted-foreground">
                            <span>
                                Halaman {books.current_page} dari{' '}
                                {books.last_page} ({books.total} judul)
                            </span>
                            <div className="flex flex-wrap gap-1">
                                {books.links.map((link, idx) => (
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

            {/* Dialog Tambah / Edit Buku */}
            <Dialog open={bookDialogOpen} onOpenChange={setBookDialogOpen}>
                <DialogContent className="max-h-[90vh] max-w-2xl overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            {editingBook
                                ? 'Edit Data Buku'
                                : 'Tambah Buku Baru'}
                        </DialogTitle>
                        <DialogDescription>
                            Lengkapi metadata bibliografi buku untuk ditampilkan
                            di katalog internal dan OPAC publik.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleBookSubmit} className="space-y-4">
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div className="md:col-span-2">
                                <Label htmlFor="judul">Judul Buku *</Label>
                                <Input
                                    id="judul"
                                    value={bookForm.data.judul}
                                    onChange={(e) =>
                                        bookForm.setData(
                                            'judul',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                                {bookForm.errors.judul && (
                                    <p className="mt-1 text-xs text-destructive">
                                        {bookForm.errors.judul}
                                    </p>
                                )}
                            </div>
                            <div>
                                <Label htmlFor="penulis">Penulis *</Label>
                                <Input
                                    id="penulis"
                                    value={bookForm.data.penulis}
                                    onChange={(e) =>
                                        bookForm.setData(
                                            'penulis',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                            </div>
                            <div>
                                <Label htmlFor="penerbit">Penerbit</Label>
                                <Input
                                    id="penerbit"
                                    value={bookForm.data.penerbit}
                                    onChange={(e) =>
                                        bookForm.setData(
                                            'penerbit',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div>
                                <Label htmlFor="category_id">
                                    Kategori DDC
                                </Label>
                                <select
                                    id="category_id"
                                    value={bookForm.data.category_id}
                                    onChange={(e) =>
                                        bookForm.setData(
                                            'category_id',
                                            e.target.value,
                                        )
                                    }
                                    className="mt-1 h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="">
                                        -- Pilih Kategori --
                                    </option>
                                    {categories.map((cat) => (
                                        <option key={cat.id} value={cat.id}>
                                            {cat.kode_ddc
                                                ? `${cat.kode_ddc} - `
                                                : ''}
                                            {cat.nama}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div>
                                <Label htmlFor="jenis_koleksi">
                                    Jenis Koleksi *
                                </Label>
                                <select
                                    id="jenis_koleksi"
                                    value={bookForm.data.jenis_koleksi}
                                    onChange={(e) =>
                                        bookForm.setData(
                                            'jenis_koleksi',
                                            e.target.value as JenisKoleksi,
                                        )
                                    }
                                    className="mt-1 h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="fiksi">Fiksi</option>
                                    <option value="nonfiksi">Non-Fiksi</option>
                                    <option value="referensi">Referensi</option>
                                    <option value="digital">Digital</option>
                                </select>
                            </div>
                            <div>
                                <Label htmlFor="isbn">ISBN</Label>
                                <Input
                                    id="isbn"
                                    value={bookForm.data.isbn}
                                    onChange={(e) =>
                                        bookForm.setData('isbn', e.target.value)
                                    }
                                />
                            </div>
                            <div>
                                <Label htmlFor="kode_ddc">
                                    No. Klasifikasi / DDC
                                </Label>
                                <Input
                                    id="kode_ddc"
                                    value={bookForm.data.kode_ddc}
                                    onChange={(e) =>
                                        bookForm.setData(
                                            'kode_ddc',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="Contoh: 813"
                                />
                            </div>
                            <div>
                                <Label htmlFor="tahun_terbit">
                                    Tahun Terbit
                                </Label>
                                <Input
                                    id="tahun_terbit"
                                    type="number"
                                    value={bookForm.data.tahun_terbit}
                                    onChange={(e) =>
                                        bookForm.setData(
                                            'tahun_terbit',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div>
                                <Label htmlFor="lokasi_rak">Lokasi Rak</Label>
                                <Input
                                    id="lokasi_rak"
                                    value={bookForm.data.lokasi_rak}
                                    onChange={(e) =>
                                        bookForm.setData(
                                            'lokasi_rak',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="Contoh: Rak F-01"
                                />
                            </div>
                            {!editingBook && (
                                <div>
                                    <Label htmlFor="jumlah_eksemplar_awal">
                                        Jumlah Eksemplar Awal
                                    </Label>
                                    <Input
                                        id="jumlah_eksemplar_awal"
                                        type="number"
                                        min={0}
                                        max={100}
                                        value={
                                            bookForm.data.jumlah_eksemplar_awal
                                        }
                                        onChange={(e) =>
                                            bookForm.setData(
                                                'jumlah_eksemplar_awal',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>
                            )}
                            <div>
                                <Label htmlFor="cover">
                                    Sampul Buku (JPG/PNG/WebP)
                                </Label>
                                <Input
                                    id="cover"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    onChange={(e) =>
                                        bookForm.setData(
                                            'cover',
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                            </div>
                            <div className="md:col-span-2">
                                <Label htmlFor="file_digital">
                                    File E-Book PDF (Opsional)
                                </Label>
                                <Input
                                    id="file_digital"
                                    type="file"
                                    accept="application/pdf"
                                    onChange={(e) =>
                                        bookForm.setData(
                                            'file_digital',
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                            </div>
                            <div className="md:col-span-2">
                                <Label htmlFor="deskripsi">
                                    Sinopsis / Deskripsi
                                </Label>
                                <textarea
                                    id="deskripsi"
                                    rows={3}
                                    value={bookForm.data.deskripsi}
                                    onChange={(e) =>
                                        bookForm.setData(
                                            'deskripsi',
                                            e.target.value,
                                        )
                                    }
                                    className="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                />
                            </div>
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setBookDialogOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={bookForm.processing}
                            >
                                {editingBook
                                    ? 'Simpan Perubahan'
                                    : 'Simpan Buku'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Dialog Kategori DDC */}
            <Dialog
                open={categoryDialogOpen}
                onOpenChange={setCategoryDialogOpen}
            >
                <DialogContent className="max-h-[85vh] max-w-lg overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>Kelola Kategori / DDC</DialogTitle>
                        <DialogDescription>
                            Daftar klasifikasi buku yang digunakan pada katalog
                            dan OPAC.
                        </DialogDescription>
                    </DialogHeader>

                    <form
                        onSubmit={handleCategorySubmit}
                        className="flex flex-col gap-2 sm:flex-row"
                    >
                        <Input
                            placeholder="DDC (mis: 800)"
                            value={categoryForm.data.kode_ddc}
                            onChange={(e) =>
                                categoryForm.setData('kode_ddc', e.target.value)
                            }
                            className="sm:w-28"
                        />
                        <Input
                            placeholder="Nama kategori..."
                            value={categoryForm.data.nama}
                            onChange={(e) =>
                                categoryForm.setData('nama', e.target.value)
                            }
                            required
                            className="flex-1"
                        />
                        <Button
                            type="submit"
                            disabled={categoryForm.processing}
                        >
                            Tambah
                        </Button>
                    </form>

                    <div className="mt-4 divide-y divide-border rounded-lg border border-border">
                        {categories.map((cat) => (
                            <div
                                key={cat.id}
                                className="flex items-center justify-between px-3 py-2 text-sm"
                            >
                                <span>
                                    {cat.kode_ddc && (
                                        <span className="mr-2 font-mono text-xs text-muted-foreground">
                                            {cat.kode_ddc}
                                        </span>
                                    )}
                                    {cat.nama}
                                </span>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    className="text-destructive hover:text-destructive"
                                    onClick={() => handleDeleteCategory(cat)}
                                >
                                    <Trash2 className="h-4 w-4" />
                                </Button>
                            </div>
                        ))}
                    </div>
                </DialogContent>
            </Dialog>

            {/* Dialog Manajemen Eksemplar */}
            <Dialog
                open={Boolean(activeCopyBook)}
                onOpenChange={(open) => {
                    if (!open) {
                        setCopyBook(null);
                    }
                }}
            >
                <DialogContent className="max-h-[85vh] max-w-2xl overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            Eksemplar: {activeCopyBook?.judul}
                        </DialogTitle>
                        <DialogDescription>
                            Tambahkan atau ubah status ketersediaan
                            masing-masing eksemplar fisik.
                        </DialogDescription>
                    </DialogHeader>

                    <form
                        onSubmit={handleCopySubmit}
                        className="grid grid-cols-1 gap-2 rounded-lg border border-border bg-muted/40 p-3 sm:grid-cols-4"
                    >
                        <Input
                            placeholder="Kode otomatis jika kosong"
                            value={copyForm.data.kode_eksemplar}
                            onChange={(e) =>
                                copyForm.setData(
                                    'kode_eksemplar',
                                    e.target.value,
                                )
                            }
                            className="sm:col-span-2"
                        />
                        <select
                            value={copyForm.data.kondisi}
                            onChange={(e) =>
                                copyForm.setData(
                                    'kondisi',
                                    e.target.value as KondisiEksemplar,
                                )
                            }
                            className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                        >
                            <option value="baik">Baik</option>
                            <option value="rusak_ringan">Rusak Ringan</option>
                            <option value="rusak_berat">Rusak Berat</option>
                        </select>
                        <Button type="submit" disabled={copyForm.processing}>
                            + Eksemplar
                        </Button>
                    </form>

                    <div className="mt-2 divide-y divide-border rounded-lg border border-border">
                        {(activeCopyBook?.copies ?? []).length === 0 ? (
                            <p className="p-6 text-center text-sm text-muted-foreground">
                                Belum ada eksemplar untuk buku ini.
                            </p>
                        ) : (
                            (activeCopyBook?.copies ?? []).map((copy) => (
                                <div
                                    key={copy.id}
                                    className="flex flex-wrap items-center justify-between gap-2 px-3 py-2.5 text-sm"
                                >
                                    <div className="flex items-center gap-2">
                                        <span className="font-mono font-semibold text-foreground">
                                            {copy.kode_eksemplar}
                                        </span>
                                        <span
                                            className={`rounded-full px-2 py-0.5 text-[11px] font-semibold uppercase ${STATUS_COPY_COLOR[copy.status]}`}
                                        >
                                            {copy.status}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            ({copy.kondisi.replace('_', ' ')})
                                        </span>
                                    </div>
                                    <div className="flex items-center gap-1">
                                        {copy.status !== 'dipinjam' && (
                                            <select
                                                value={copy.status}
                                                onChange={(e) =>
                                                    handleToggleCopyStatus(
                                                        copy,
                                                        e.target
                                                            .value as StatusEksemplar,
                                                    )
                                                }
                                                className="h-8 rounded-md border border-input bg-background px-2 text-xs"
                                            >
                                                <option value="tersedia">
                                                    Tersedia
                                                </option>
                                                <option value="perbaikan">
                                                    Perbaikan
                                                </option>
                                                <option value="hilang">
                                                    Hilang
                                                </option>
                                            </select>
                                        )}
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            disabled={
                                                copy.status === 'dipinjam'
                                            }
                                            className="text-destructive hover:text-destructive"
                                            onClick={() =>
                                                handleDeleteCopy(copy)
                                            }
                                        >
                                            <Trash2 className="h-4 w-4" />
                                        </Button>
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                </DialogContent>
            </Dialog>
        </>
    );
}
