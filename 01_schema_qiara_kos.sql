BEGIN;
CREATE TABLE cabang (
    id_cabang CHAR(7) PRIMARY KEY,
    nama_cabang VARCHAR(100) NOT NULL UNIQUE,
    alamat VARCHAR(150) NOT NULL DEFAULT 'Jl. Cilubang Mekar RT02/RW08, Situgede, Kec. Bogor Barat, Kota Bogor, Jawa Barat 16115',
    kota VARCHAR(50) NOT NULL DEFAULT 'Kota Bogor',
    nomor_telepon VARCHAR(15) NOT NULL UNIQUE
);

-- 2. Tabel STAF (Memuat Relasi Rekursif id_atasan)
CREATE TABLE staf (
    id_staf CHAR(7) PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    jenis_kelamin CHAR(1) NOT NULL,
    nomor_kontak VARCHAR(15) NOT NULL,
    tanggal_masuk DATE NOT NULL,
    id_cabang CHAR(7) NOT NULL,
    id_atasan CHAR(7) NULL,
    CONSTRAINT fk_staf_cabang FOREIGN KEY (id_cabang)
        REFERENCES cabang (id_cabang) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_staf_atasan FOREIGN KEY (id_atasan)
        REFERENCES staf (id_staf) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_staf_jk CHECK (jenis_kelamin IN ('L', 'P')),
    CONSTRAINT chk_staf_rekursif CHECK (id_atasan <> id_staf)
);

-- 3. Tabel MANAGER
CREATE TABLE manager (
    id_manager CHAR(7) PRIMARY KEY,
    id_staf CHAR(7) NOT NULL UNIQUE,
    tanggal_pengangkatan DATE NOT NULL,
    tunjangan_jabatan NUMERIC(12, 2) NOT NULL DEFAULT 0,
    CONSTRAINT fk_manager_staf FOREIGN KEY (id_staf)
        REFERENCES staf (id_staf) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_manager_tunjangan CHECK (tunjangan_jabatan >= 0)
);

-- 4. Tabel STAF_PEMELIHARAAN (Subclass dari STAF)
CREATE TABLE staf_pemeliharaan (
    id_staf CHAR(7) PRIMARY KEY,
    spesialisasi_teknis VARCHAR(100) NOT NULL,
    sertifikasi_keahlian VARCHAR(100) NOT NULL,
    CONSTRAINT fk_pemeliharaan_staf FOREIGN KEY (id_staf)
        REFERENCES staf (id_staf) ON UPDATE CASCADE ON DELETE CASCADE
);

-- 5. Tabel STAF_ADMINISTRASI (Subclass dari STAF)
CREATE TABLE staf_administrasi (
    id_staf CHAR(7) PRIMARY KEY,
    shift_kerja VARCHAR(20) NOT NULL,
    keahlian_pembukuan VARCHAR(100) NOT NULL,
    CONSTRAINT fk_administrasi_staf FOREIGN KEY (id_staf)
        REFERENCES staf (id_staf) ON UPDATE CASCADE ON DELETE CASCADE
);

-- 6. Tabel KAMAR
CREATE TABLE kamar (
    id_kamar CHAR(7) PRIMARY KEY,
    nomor_kamar VARCHAR(10) NOT NULL,
    lantai INT NOT NULL,
    tipe_kamar VARCHAR(30) NOT NULL,
    tarif_bulanan NUMERIC(12, 2) NOT NULL,
    status_kamar VARCHAR(15) NOT NULL DEFAULT 'Available',
    id_cabang CHAR(7) NOT NULL,
    CONSTRAINT fk_kamar_cabang FOREIGN KEY (id_cabang)
        REFERENCES cabang (id_cabang) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT uq_kamar_cabang UNIQUE (id_cabang, nomor_kamar),
    CONSTRAINT chk_kamar_tarif CHECK (tarif_bulanan >= 0),
    CONSTRAINT chk_kamar_status CHECK (status_kamar IN ('Available', 'Occupied', 'Maintenance'))
);

-- 7. Tabel BARANG_KAMAR (Relasi Komposisi dari KAMAR)
CREATE TABLE barang_kamar (
    kode_barang CHAR(7) PRIMARY KEY,
    id_kamar CHAR(7) NOT NULL,
    nama_barang VARCHAR(100) NOT NULL,
    kondisi_barang VARCHAR(10) NOT NULL DEFAULT 'Baik',
    CONSTRAINT fk_barang_kamar FOREIGN KEY (id_kamar)
        REFERENCES kamar (id_kamar) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_barang_kondisi CHECK (kondisi_barang IN ('Baik', 'Rusak'))
);

-- 8. Tabel PENGHUNI
CREATE TABLE penghuni (
    id_penghuni CHAR(7) PRIMARY KEY,
    nama_lengkap VARCHAR(100) NOT NULL,
    nik CHAR(16) NOT NULL UNIQUE,
    nomor_telepon VARCHAR(15) NOT NULL UNIQUE,
    nomor_rekening VARCHAR(30) NULL,
    CONSTRAINT chk_penghuni_nik CHECK (nik ~ '^[0-9]{16}$')
);

-- 9. Tabel KONTRAK_SEWA
CREATE TABLE kontrak_sewa (
    id_kontrak CHAR(7) PRIMARY KEY,
    id_kamar CHAR(7) NOT NULL,
    id_penghuni CHAR(7) NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    nominal_pembayaran NUMERIC(12, 2) NOT NULL,
    status_kontrak VARCHAR(15) NOT NULL DEFAULT 'Aktif',
    CONSTRAINT fk_kontrak_kamar FOREIGN KEY (id_kamar)
        REFERENCES kamar (id_kamar) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_kontrak_penghuni FOREIGN KEY (id_penghuni)
        REFERENCES penghuni (id_penghuni) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_kontrak_tanggal CHECK (tanggal_selesai > tanggal_mulai),
    CONSTRAINT chk_kontrak_nominal CHECK (nominal_pembayaran >= 0),
    CONSTRAINT chk_kontrak_status CHECK (status_kontrak IN ('Aktif', 'Selesai', 'Dibatalkan'))
);

-- 10. Tabel PEMBAYARAN
CREATE TABLE pembayaran (
    id_pembayaran CHAR(7) PRIMARY KEY,
    id_kontrak CHAR(7) NOT NULL,
    periode VARCHAR(25) NOT NULL,
    tanggal_jatuh_tempo DATE NOT NULL,
    tanggal_bayar DATE NOT NULL,
    total_dibayar NUMERIC(12, 2) NOT NULL,
    metode_pembayaran VARCHAR(25) NOT NULL,
    CONSTRAINT fk_pembayaran_kontrak FOREIGN KEY (id_kontrak)
        REFERENCES kontrak_sewa (id_kontrak) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT uq_pembayaran_periode UNIQUE (id_kontrak, periode),
    CONSTRAINT chk_pembayaran_total CHECK (total_dibayar > 0),
    CONSTRAINT chk_pembayaran_metode CHECK (metode_pembayaran IN ('Transfer BCA', 'Transfer Mandiri', 'QRIS', 'Tunai'))
);

-- ============================================================================
-- OPTIMASI STRUKTUR TABEL: CREATE INDEX
-- ============================================================================
CREATE INDEX idx_kamar_pencarian ON kamar (id_cabang, status_kamar, tipe_kamar, tarif_bulanan);
CREATE INDEX idx_kontrak_aktif ON kontrak_sewa (status_kontrak, tanggal_selesai);
CREATE INDEX idx_pembayaran_periode ON pembayaran (periode, metode_pembayaran);
CREATE INDEX idx_barang_kondisi ON barang_kamar (id_kamar, kondisi_barang);
CREATE INDEX idx_staf_atasan ON staf (id_atasan);

-- ============================================================================

DO $$ DECLARE t text;
BEGIN
 FOREACH t IN ARRAY ARRAY['cabang','kamar','barang_kamar','penghuni','kontrak_sewa','pembayaran','staf','manager','staf_administrasi','staf_pemeliharaan'] LOOP
  EXECUTE format('ALTER TABLE public.%I ENABLE ROW LEVEL SECURITY',t);
 END LOOP;
END $$;
COMMIT;

