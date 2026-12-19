export interface Category {
    id: number;
    nama: string;
    kode_ddc: string | null;
    slug: string;
    books_count?: number;
}

export type JenisKoleksi = 'fiksi' | 'nonfiksi' | 'referensi' | 'digital';
export type KondisiEksemplar =
    'baik' | 'rusak_ringan' | 'rusak_berat' | 'hilang';
export type StatusEksemplar = 'tersedia' | 'dipinjam' | 'perbaikan' | 'hilang';

export interface BookCopy {
    id: number;
    book_id: number;
    kode_eksemplar: string;
    kondisi: KondisiEksemplar;
    status: StatusEksemplar;
    book?: Pick<Book, 'id' | 'judul' | 'penulis' | 'kode_ddc'>;
}

export interface Book {
    id: number;
    category_id: number | null;
    judul: string;
    penulis: string;
    penerbit: string | null;
    tahun_terbit: number | null;
    isbn: string | null;
    kode_ddc: string | null;
    jenis_koleksi: JenisKoleksi;
    lokasi_rak: string | null;
    cover_path: string | null;
    cover_url: string | null;
    file_digital_path: string | null;
    file_digital_url: string | null;
    deskripsi: string | null;
    created_at?: string;
    updated_at?: string;
    category?: Category | null;
    copies?: BookCopy[];
    total_eksemplar?: number;
    tersedia_eksemplar?: number;
}

export type StatusAnggota = 'aktif' | 'nonaktif' | 'diblokir';

export interface Member {
    id: number;
    kode_anggota: string;
    nama: string;
    nik: string | null;
    jenis_kelamin: 'L' | 'P';
    alamat: string | null;
    no_telepon: string | null;
    pekerjaan_atau_sekolah: string | null;
    tanggal_daftar: string;
    berlaku_hingga: string | null;
    status: StatusAnggota;
    foto_path: string | null;
    foto_url: string | null;
    total_pinjaman?: number;
    pinjaman_aktif?: number;
    borrowings?: Borrowing[];
}

export type StatusPeminjaman = 'dipinjam' | 'kembali' | 'terlambat' | 'hilang';
export type StatusDenda = 'tidak_ada' | 'belum_lunas' | 'lunas';

export interface Borrowing {
    id: number;
    kode_transaksi: string;
    member_id: number;
    book_copy_id: number;
    user_id: number | null;
    tanggal_pinjam: string;
    tanggal_jatuh_tempo: string;
    tanggal_kembali: string | null;
    jumlah_perpanjangan: number;
    status: StatusPeminjaman;
    denda: number;
    estimasi_denda?: number;
    status_denda: StatusDenda;
    catatan: string | null;
    member?: Pick<Member, 'id' | 'kode_anggota' | 'nama' | 'status'>;
    book_copy?: BookCopy;
    officer?: { id: number; name: string } | null;
}

export interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}
