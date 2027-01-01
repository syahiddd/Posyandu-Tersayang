export type * from './auth';

/** Meja yang dipegang kader hari ini (FR-03). */
export type MejaAktif = {
    nomor: number;
    tahap: string;
};

/** Jumlah antrean satu meja hari ini (FR-07). */
export type AntreanMeja = {
    nomor: number;
    tahap: string;
    menunggu: number;
    ditunda: number;
};

export type JenisKelamin = 'L' | 'P';

/** Kategori data: balita atau data busui (ibu menyusui). */
export type KategoriAnak = 'balita' | 'busui';

/** Peringatan lunak hasil ukur: merah (tidak wajar) atau kuning (perlu dicek). */
export type PeringatanUkur = {
    tingkat: 'bahaya' | 'waspada';
    jumlah: number;
    pesan: string[];
};

/** Kartu anak di antrean (DESIGN bab 7). */
export type KartuAntrean = {
    id: number;
    nomorAntrean: number;
    nama: string;
    jenisKelamin: JenisKelamin;
    umurBulan: number;
    namaIbu: string;
    status: 'menunggu' | 'sedang_dilayani' | 'ditunda' | 'selesai';
    terkunci: boolean;
    dibukaOleh: string | null;
    dibukaPada: string | null;
    ditundaPada: string | null;
    perluUkurUlang: boolean;
};

/** Identitas anak di header layar meja (DESIGN bab 7). */
export type HeaderKunjungan = {
    id: number;
    meja: number;
    nomorAntrean: number;
    nama: string;
    jenisKelamin: JenisKelamin;
    umurBulan: number;
    nikSamar: string | null;
    perluUkurUlang: boolean;
    alasanKembali: string | null;
};

/** Notifikasi dari server lewat flash Inertia. */
export type FlashToast = {
    pesan: string;
    jenis?: 'sukses' | 'error';
    batal?: boolean;
    /** Alamat Batal selain antrean, misalnya riwayat Buku KIA. */
    urlBatal?: string;
};

/** Ringkasan anak untuk pencarian dan kartu pembanding Meja 1 (FR-15). */
export type RingkasanAnak = {
    id: number;
    nama: string;
    jenisKelamin: JenisKelamin;
    kategori?: KategoriAnak;
    umurBulan: number;
    tanggalLahir: string;
    namaIbu: string;
    nikSamar: string | null;
    kunjunganTerakhir: string | null;
    sudahDiAntrean: boolean;
    /** Hasil ukur terakhir; hanya diisi pada kartu daftar Data Anak (FR-50). */
    ukurTerakhir?: UkurTerakhir | null;
    /** Status imunisasi; hanya diisi pada kartu daftar Data Anak (FR-50). */
    imunisasi?: StatusImunisasi;
    /** Status stunting; hanya diisi pada kartu daftar Data Anak (FR-50). */
    stunting?: StatusStunting;
};

/** Hasil ukur terakhir anak di kartu daftar Data Anak (FR-50). */
export type UkurTerakhir = {
    tanggal: string;
    bb: string | null;
    pbTb: string | null;
    peringatan?: PeringatanUkur | null;
};

/** Status imunisasi anak di kartu daftar Data Anak (FR-30, FR-50). */
export type StatusImunisasi = {
    /** True bila tidak ada dosis yang jatuh tempo dan belum tercatat. */
    sesuai: boolean;
    /** Nama dosis berikutnya yang perlu dikejar, bila ada. */
    berikutnya: string | null;
    /** Dosis berikutnya sudah melewati jadwal umurnya. */
    terlambat: boolean;
};

/** Hasil skrining stunting (PRD 5.8, Tabel 28; FR-42). */
export type HasilStunting =
    | 'normal'
    | 'berisiko_stunting'
    | 'diprediksi_berisiko'
    | 'stunting';

/**
 * Status stunting anak: aman (normal), rentan (berisiko/diprediksi
 * berisiko), atau stunting. Dipakai di Meja 5 dan Data Anak.
 */
export type StatusStunting = {
    hasil: HasilStunting;
    judul: string;
    alasan: string | null;
    tindakan: string;
};

/** Statistik seluruh anak di atas daftar Data Anak (FR-50). */
export type StatistikAnak = {
    total: number;
    lakiLaki: number;
    perempuan: number;
    belumDitimbangBulanIni: number;
};

/** Pilihan meja untuk isian "meja yang biasa dipegang" (FR-60). */
export type PilihanMeja = {
    nomor: number;
    tahap: string;
};

/** Data akun kader di Pengaturan Akun (FR-02, FR-60). */
export type AkunKader = {
    id: number;
    nama: string;
    username: string;
    noHp: string | null;
    mejaBiasa: number | null;
};

/** Penyaring aktif di Data Anak (FR-50); dipakai juga untuk rekap (FR-54). */
export type PenyaringDataAnak = {
    cari: string;
    jk: JenisKelamin | null;
    umur: string | null;
};

/** Identitas lengkap anak di Detail Anak; NIK lengkap hanya di sini (NFR-05). */
export type DetailAnak = {
    id: number;
    nama: string;
    jenisKelamin: JenisKelamin;
    kategori: KategoriAnak;
    umurBulan: number;
    tempatLahir: string | null;
    tanggalLahir: string;
    nik: string | null;
    /** Nomor Kartu Keluarga; boleh kosong. */
    noKk: string | null;
    /** Huruf K pada SKDN (FR-61); null bila belum diisi. */
    punyaBukuKia: boolean | null;
    namaIbu: string;
    nikIbu: string | null;
    namaAyah: string | null;
    nikAyah: string | null;
    noHp: string | null;
    alamat: string;
    rt: number | null;
    rw: string | null;
};

/** Satu pengukuran di riwayat anak (FR-51); nilai desimal bertitik dari server. */
export type RiwayatPengukuran = {
    id: number;
    tanggal: string;
    umurBulan: number;
    bb: string | null;
    pbTb: string | null;
    caraUkur: 'telentang' | 'berdiri' | null;
    lila: string | null;
    lk: string | null;
    bbIbu: string | null;
    tbIbu: string | null;
    peringatan: PeringatanUkur | null;
    statusNt: 'N' | 'T' | 'tidak_ditimbang' | null;
    dariBukuKia: boolean;
};

export type RiwayatKunjungan = {
    id: number;
    tanggal: string;
    nomorAntrean: number;
    keadaan: string;
    /** Catatan Meja 4, misalnya alasan imunisasi tidak diberikan. */
    catatanPelayanan: string | null;
};

/** Imunisasi, vitamin A, atau obat cacing (FR-51, FR-66). */
export type RiwayatLayanan = {
    id: number;
    jenis: string;
    detail: string;
    tanggal: string;
    nomorBatch: string | null;
    dariBukuKia: boolean;
};
