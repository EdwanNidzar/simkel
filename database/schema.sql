-- ==========================================================
-- 1. KLASTER WILAYAH, USER & WORKFLOW PELAPORAN
-- ==========================================================

CREATE TABLE kecamatan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_kecamatan VARCHAR(20) UNIQUE,
    nama_kecamatan VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE kelurahan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kecamatan_id INT NOT NULL,
    kode_kelurahan VARCHAR(20) UNIQUE,
    nama_kelurahan VARCHAR(100) NOT NULL,
    nama_lurah VARCHAR(150),
    jumlah_dk_l INT DEFAULT 0,
    jumlah_dk_p INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kecamatan_id) REFERENCES kecamatan(id) ON DELETE CASCADE
);

CREATE TABLE rw (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kelurahan_id INT NOT NULL,
    nomor_rw VARCHAR(10) NOT NULL, -- contoh: '002'
    nama_ketua_rw VARCHAR(150),
    jenis_kelamin_ketua ENUM('L', 'P') DEFAULT 'L',
    FOREIGN KEY (kelurahan_id) REFERENCES kelurahan(id) ON DELETE CASCADE
);

CREATE TABLE rt (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rw_id INT NOT NULL,
    nomor_rt VARCHAR(10) NOT NULL, -- contoh: '015'
    nama_ketua_rt VARCHAR(150),
    jenis_kelamin_ketua ENUM('L', 'P') DEFAULT 'L',
    total_rumah INT DEFAULT 0,
    FOREIGN KEY (rw_id) REFERENCES rw(id) ON DELETE CASCADE
);

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap VARCHAR(150) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin_kecamatan', 'operator_kelurahan', 'ketua_rw', 'ketua_rt') NOT NULL,
    kelurahan_id INT NULL,
    rw_id INT NULL,
    rt_id INT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kelurahan_id) REFERENCES kelurahan(id) ON DELETE SET NULL,
    FOREIGN KEY (rw_id) REFERENCES rw(id) ON DELETE SET NULL,
    FOREIGN KEY (rt_id) REFERENCES rt(id) ON DELETE SET NULL
);

-- Menggantikan sheet 'LAPORAN MASUK' & header periode blangko RT/Kelurahan
CREATE TABLE laporan_bulanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kelurahan_id INT NOT NULL,
    rt_id INT NULL, -- NULL jika laporan rekap tingkat kelurahan
    bulan TINYINT NOT NULL, -- 1 s/d 12
    tahun YEAR NOT NULL,
    status_laporan ENUM('draft', 'dikirim', 'revisi', 'disetujui') DEFAULT 'draft',
    tanggal_diterima DATE NULL,
    keterangan_pengiriman VARCHAR(150), -- misal: 'Via Sistem / Via WA Admin'
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kelurahan_id) REFERENCES kelurahan(id),
    FOREIGN KEY (rt_id) REFERENCES rt(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- ==========================================================
-- 2. KLASTER KEPENDUDUKAN, WARGA MISKIN & SAMPAH
-- ==========================================================

CREATE TABLE kartu_keluarga (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_kk VARCHAR(20) UNIQUE NOT NULL,
    rt_id INT NOT NULL,
    alamat TEXT NOT NULL,
    status_kk ENUM('kk_setempat', 'non_kk_setempat') DEFAULT 'kk_setempat', -- Sheet Lap.Kependudukan point 7 & 8
    memiliki_kompos TINYINT(1) DEFAULT 0,
    memilah_sampah TINYINT(1) DEFAULT 0,
    anggota_bank_sampah TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rt_id) REFERENCES rt(id) ON DELETE CASCADE
);

CREATE TABLE penduduk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kk_id INT NOT NULL,
    nik VARCHAR(20) UNIQUE NOT NULL,
    nama_lengkap VARCHAR(150) NOT NULL,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    tanggal_lahir DATE NOT NULL, -- Otomatis hitung Tingkat Umur 0..75+ di Sheet 1
    kewarganegaraan ENUM('WNI', 'WNA') DEFAULT 'WNI',
    agama ENUM('Islam', 'Kristen Protestan', 'Kristen Katolik', 'Hindu', 'Budha', 'Konghucu', 'Lainnya') NOT NULL,
    pendidikan_terakhir ENUM(
        'Tidak/belum pernah sekolah', 'Tidak/belum tamat SD', 'SD', 'SLTP',
        'SLTA Umum/SMU', 'SLTA Kejuruan/SMK', 'Diploma I', 'Diploma II',
        'Diploma III', 'Diploma IV/S.1', 'S-2', 'S-3'
    ) NOT NULL,
    pekerjaan VARCHAR(100) NOT NULL, -- Pelajar/Mahasiswa, Wiraswasta, Buruh Harian Lepas, dll.
    status_perkawinan ENUM('Belum Kawin', 'Kawin Tercatat', 'Kawin Tidak Tercatat', 'Cerai Hidup', 'Cerai Mati') NOT NULL,
    is_pemilih_pemilu TINYINT(1) DEFAULT 0, -- Sheet 5 poin i
    no_hp VARCHAR(25) NULL,
    status_hidup ENUM('hidup', 'meninggal', 'pindah') DEFAULT 'hidup',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kk_id) REFERENCES kartu_keluarga(id) ON DELETE CASCADE
);

-- Menggantikan sheet 'MUTASI PENDUDUK', 'Lap.Kependudukan', dan 'NIKAH,TALAQ DAN RUJUK'
CREATE TABLE mutasi_penduduk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    penduduk_id INT NOT NULL,
    rt_id INT NOT NULL,
    jenis_mutasi ENUM('lahir', 'mati', 'datang', 'pindah', 'nikah', 'talaq', 'rujuk', 'cerai') NOT NULL,
    tanggal_peristiwa DATE NOT NULL,
    keterangan TEXT NULL,
    FOREIGN KEY (penduduk_id) REFERENCES penduduk(id) ON DELETE CASCADE,
    FOREIGN KEY (rt_id) REFERENCES rt(id)
);

-- Menggantikan sheet '6.Lap.warga miskin'
CREATE TABLE warga_miskin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    penduduk_id INT NOT NULL,
    rt_id INT NOT NULL,
    keterangan_kondisi TEXT NULL,
    status_bantuan VARCHAR(100) NULL,
    tahun_pendataan YEAR NOT NULL,
    FOREIGN KEY (penduduk_id) REFERENCES penduduk(id) ON DELETE CASCADE,
    FOREIGN KEY (rt_id) REFERENCES rt(id)
);

-- Menggantikan sheet '3.data angkut sampah'
CREATE TABLE retribusi_sampah (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kk_id INT NOT NULL,
    berlangganan_gerobak TINYINT(1) DEFAULT 0,
    nama_petugas_gerobak VARCHAR(100) NULL, -- misal: 'ACHMADI'
    nominal_iuran DECIMAL(10, 2) DEFAULT 0, -- misal: 5000, 10000
    FOREIGN KEY (kk_id) REFERENCES kartu_keluarga(id) ON DELETE CASCADE
);

-- ==========================================================
-- 3. KLASTER PELAYANAN ADMINISTRASI & PERTANAHAN (SPORADIK)
-- ==========================================================

CREATE TABLE master_jenis_pelayanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_surat VARCHAR(30) UNIQUE,
    nama_layanan VARCHAR(150) NOT NULL, -- SKTM, SKCK, Kelahiran, Sporadik, Sengketa Tanah, dll.
    kategori ENUM('kependudukan', 'pertanahan', 'perizinan', 'umum') DEFAULT 'umum'
);

CREATE TABLE transaksi_pelayanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kelurahan_id INT NOT NULL,
    rt_id INT NULL,
    jenis_pelayanan_id INT NOT NULL,
    penduduk_id INT NULL, -- Opsional jika pemohon warga luar
    nama_pemohon VARCHAR(150) NOT NULL,
    nomor_surat VARCHAR(100) NULL,
    tanggal_pengajuan DATE NOT NULL,
    status_pengajuan ENUM('proses', 'selesai', 'ditolak') DEFAULT 'selesai',
    keterangan TEXT NULL,
    FOREIGN KEY (kelurahan_id) REFERENCES kelurahan(id),
    FOREIGN KEY (rt_id) REFERENCES rt(id),
    FOREIGN KEY (jenis_pelayanan_id) REFERENCES master_jenis_pelayanan(id),
    FOREIGN KEY (penduduk_id) REFERENCES penduduk(id) ON DELETE SET NULL
);

-- ==========================================================
-- 4. KLASTER KEPEGAWAIAN & ABSENSI KELURAHAN
-- ==========================================================

-- Menggantikan sheet 'DATA APARAT'
CREATE TABLE pegawai_kelurahan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kelurahan_id INT NOT NULL,
    nip VARCHAR(30) NULL,
    nama_pegawai VARCHAR(150) NOT NULL,
    jabatan ENUM('Lurah', 'Sekretaris Lurah', 'Kasi Pemkes', 'Kasi Ekobang', 'Kasi Trantib', 'Staf', 'TK', 'Pramubakti', 'Keamanan') NOT NULL,
    status_kepegawaian ENUM('ASN', 'PTT') NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (kelurahan_id) REFERENCES kelurahan(id) ON DELETE CASCADE
);

-- Menggantikan sheet 'REKAP HADIR ASN' & 'REKAP KEHADIRAN'
CREATE TABLE rekap_kehadiran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pegawai_id INT NOT NULL,
    bulan TINYINT NOT NULL,
    tahun YEAR NOT NULL,
    jhk TINYINT DEFAULT 22, -- Jumlah Hari Kerja
    jh TINYINT DEFAULT 0,   -- Jumlah Hadir
    tk TINYINT DEFAULT 0,   -- Tanpa Kabar
    izin TINYINT DEFAULT 0, -- Izin (I)
    sakit TINYINT DEFAULT 0,-- Sakit (S)
    dl TINYINT DEFAULT 0,   -- Dinas Luar (DL)
    ct TINYINT DEFAULT 0,   -- Cuti (CT)
    FOREIGN KEY (pegawai_id) REFERENCES pegawai_kelurahan(id) ON DELETE CASCADE
);

-- ==========================================================
-- 5. KLASTER POTENSI WILAYAH, UMKM, SARPRAS & KELEMBAGAAN
-- ==========================================================

-- Menggabungkan Sekolah, Sarana Kesehatan, Tempat Ibadah, BPK/Damkar, Fasum
CREATE TABLE fasilitas_wilayah (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kelurahan_id INT NOT NULL,
    rt_id INT NULL,
    kategori ENUM('pendidikan', 'kesehatan', 'ibadah', 'bpk_damkar', 'fasilitas_umum') NOT NULL,
    sub_kategori VARCHAR(100) NOT NULL, -- PAUD, TK, SD, Puskesmas, Posyandu Balita, Langgar, Mesjid, BPK, dll.
    nama_fasilitas VARCHAR(150) NOT NULL,
    alamat TEXT NULL,
    status_aktif TINYINT(1) DEFAULT 1,
    FOREIGN KEY (kelurahan_id) REFERENCES kelurahan(id) ON DELETE CASCADE,
    FOREIGN KEY (rt_id) REFERENCES rt(id) ON DELETE SET NULL
);

-- Menggabungkan sheet 'UMKM', 'DATA UMKM', 'Industri', dan Sheet 5 poin k
CREATE TABLE pelaku_usaha (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kelurahan_id INT NOT NULL,
    rt_id INT NULL,
    skala_usaha ENUM('mikro_kecil_umkm', 'industri') NOT NULL,
    jenis_usaha VARCHAR(100) NOT NULL, -- Warung Makan, Kios Kelontong, Toko, Bengkel, dll.
    nama_usaha VARCHAR(150) NOT NULL,
    alamat TEXT NULL,
    perkiraan_modal DECIMAL(15, 2) DEFAULT 0,
    jumlah_karyawan INT DEFAULT 0,
    FOREIGN KEY (kelurahan_id) REFERENCES kelurahan(id) ON DELETE CASCADE,
    FOREIGN KEY (rt_id) REFERENCES rt(id) ON DELETE SET NULL
);

-- Menggabungkan sheet 'PKK', 'LK', 'DATA LEMBAGA', 'PARPOL'
CREATE TABLE lembaga_organisasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kelurahan_id INT NOT NULL,
    kategori ENUM('pkk', 'lembaga_kemasyarakatan', 'parpol') NOT NULL,
    nama_lembaga VARCHAR(150) NOT NULL, -- Karang Taruna, LPMK, PKS, PAN, PKK Pokja I-IV, dll.
    jumlah_pengurus_anggota INT DEFAULT 0,
    keterangan VARCHAR(150) NULL,
    FOREIGN KEY (kelurahan_id) REFERENCES kelurahan(id) ON DELETE CASCADE
);

-- Menggantikan sheet 'sarpras kantor'
CREATE TABLE inventaris_kantor (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kelurahan_id INT NOT NULL,
    nama_barang VARCHAR(150) NOT NULL,
    jumlah_baik INT DEFAULT 0,
    jumlah_kurang_baik INT DEFAULT 0,
    jumlah_rusak INT DEFAULT 0,
    tahun_pendataan YEAR NOT NULL,
    FOREIGN KEY (kelurahan_id) REFERENCES kelurahan(id) ON DELETE CASCADE
);

-- ==========================================================
-- 6. KLASTER TRANTIB (KRIMINALITAS) & KEGIATAN KELURAHAN
-- ==========================================================

CREATE TABLE master_kriminalitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kejahatan VARCHAR(100) NOT NULL -- Perjudian, Curanmor, Narkoba, KDRT, Sajam, dll.
);

-- Menggantikan Sheet 4 & 'DATA KRIMINALITAS'
CREATE TABLE laporan_kriminalitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    laporan_bulanan_id INT NOT NULL,
    master_kriminalitas_id INT NOT NULL,
    jumlah_dilaporkan INT DEFAULT 0,
    jumlah_diselesaikan INT DEFAULT 0,
    FOREIGN KEY (laporan_bulanan_id) REFERENCES laporan_bulanan(id) ON DELETE CASCADE,
    FOREIGN KEY (master_kriminalitas_id) REFERENCES master_kriminalitas(id)
);

-- Menggantikan sheet 'DATA KEG DIKELURAHAN' & 'KEGIATAN DI KELURAHAN'
CREATE TABLE kegiatan_kelurahan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kelurahan_id INT NOT NULL,
    nama_kegiatan VARCHAR(200) NOT NULL,
    tanggal_kegiatan DATE NOT NULL,
    lokasi VARCHAR(150) NULL,
    keterangan TEXT NULL,
    FOREIGN KEY (kelurahan_id) REFERENCES kelurahan(id) ON DELETE CASCADE
);