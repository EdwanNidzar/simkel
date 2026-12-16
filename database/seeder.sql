-- ==========================================================
-- SEEDER DATA AWAL SIMKEL BANJARMASIN SELATAN
-- Sumber: Blangko Lap RT15.xlsx (Kel. Kelayan Timur)
-- Password default semua akun: password123
-- ==========================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM laporan_kriminalitas;
DELETE FROM laporan_bulanan;
DELETE FROM transaksi_pelayanan;
DELETE FROM rekap_kehadiran;
DELETE FROM kegiatan_kelurahan;
DELETE FROM inventaris_kantor;
DELETE FROM lembaga_organisasi;
DELETE FROM pelaku_usaha;
DELETE FROM fasilitas_wilayah;
DELETE FROM warga_miskin;
DELETE FROM retribusi_sampah;
DELETE FROM mutasi_penduduk;
DELETE FROM penduduk;
DELETE FROM kartu_keluarga;
DELETE FROM pegawai_kelurahan;
DELETE FROM master_kriminalitas;
DELETE FROM master_jenis_pelayanan;
DELETE FROM users;
DELETE FROM rt;
DELETE FROM rw;
DELETE FROM kelurahan;
DELETE FROM kecamatan;

ALTER TABLE pegawai_kelurahan AUTO_INCREMENT = 1;
ALTER TABLE fasilitas_wilayah AUTO_INCREMENT = 1;
ALTER TABLE pelaku_usaha AUTO_INCREMENT = 1;
ALTER TABLE retribusi_sampah AUTO_INCREMENT = 1;
ALTER TABLE warga_miskin AUTO_INCREMENT = 1;

-- 1. Kecamatan & 12 Kelurahan Banjarmasin Selatan
INSERT INTO kecamatan (id, kode_kecamatan, nama_kecamatan) VALUES
(1, '637101', 'Banjarmasin Selatan');

INSERT INTO kelurahan (id, kecamatan_id, kode_kelurahan, nama_kelurahan, nama_lurah, jumlah_dk_l, jumlah_dk_p) VALUES
(1, 1, '6371010001', 'MANTUIL', 'NORMANSYAH, S.AP', 1, 0),
(2, 1, '6371010002', 'BASIRIH SELATAN', 'MUHAMMAD SHOLHANI, S.AP', 1, 0),
(3, 1, '6371010003', 'KELAYAN TENGAH', 'MUHAMMAD AFRIANSYAH, ST', 1, 0),
(4, 1, '6371010004', 'KELAYAN BARAT', 'MUHAMMAD, S.AP', 0, 1),
(5, 1, '6371010005', 'KELAYAN TIMUR', 'IHDA AZEMI, SE', 1, 0),
(6, 1, '6371010006', 'KELAYAN DALAM', 'DARMAWAN', 1, 0),
(7, 1, '6371010007', 'TANJUNG PAGAR', 'AINA, SKM', 1, 0),
(8, 1, '6371010008', 'MURUNG RAYA', 'Sugeng, S.Pd, M.Pd', 1, 0),
(9, 1, '6371010009', 'PEMURUS DALAM', 'SHELLEYA DESSESTA, S.KM., MM', 1, 0),
(10, 1, '6371010010', 'PEMURUS BARU', 'M. SYARMANI, SSTP. M.Eng', 1, 0),
(11, 1, '6371010011', 'PEKAUMAN', 'Dra. DAHLIANOOR', 1, 0),
(12, 1, '6371010012', 'KELAYAN SELATAN', 'MUHAMMAD APLAH, SE', 1, 0);

-- 2. RW & RT (Kelayan Timur id=5)
INSERT INTO rw (id, kelurahan_id, nomor_rw, nama_ketua_rw, jenis_kelamin_ketua) VALUES
(1, 5, '002', 'Ketua RW 002 Kelayan Timur', 'L');

INSERT INTO rt (id, rw_id, nomor_rt, nama_ketua_rt, jenis_kelamin_ketua, total_rumah) VALUES
(1, 1, '015', 'SARIPUDIN', 'L', 89);

-- 3. Users (Password default: 'password123')
INSERT INTO users (id, nama_lengkap, username, password_hash, role, kelurahan_id, rw_id, rt_id, is_active) VALUES
(1, 'Admin Kecamatan Banjarmasin Selatan', 'admin_kec', '$2y$12$B0Nek6gIkCdmIvETFT8sje/ujtJSKhlvEYRW4lLXCxyBJlmwlXfZu', 'admin_kecamatan', NULL, NULL, NULL, 1),
(2, 'Operator Kel. Kelayan Timur', 'op_kelayantimur', '$2y$12$B0Nek6gIkCdmIvETFT8sje/ujtJSKhlvEYRW4lLXCxyBJlmwlXfZu', 'operator_kelurahan', 5, NULL, NULL, 1),
(3, 'Ketua RW 002 Kelayan Timur', 'rw002_kt', '$2y$12$B0Nek6gIkCdmIvETFT8sje/ujtJSKhlvEYRW4lLXCxyBJlmwlXfZu', 'ketua_rw', 5, 1, NULL, 1),
(4, 'Saripudin (Ketua RT 015)', 'rt015_kt', '$2y$12$B0Nek6gIkCdmIvETFT8sje/ujtJSKhlvEYRW4lLXCxyBJlmwlXfZu', 'ketua_rt', 5, 1, 1, 1);

-- 4. Pegawai Kelurahan Kelayan Timur (kelurahan_id = 5)
INSERT INTO pegawai_kelurahan (kelurahan_id, nama_pegawai, jabatan, status_kepegawaian, is_active) VALUES
(5, 'IHDA AZEMI, SE', 'Lurah', 'ASN', 1),
(5, 'ASHA NATJIAH, S.KOM', 'Sekretaris Lurah', 'ASN', 1),
(5, 'SA''DIAH', 'Kasi Pemkes', 'ASN', 1),
(5, 'Hj. UTIN RIMA MELATI, A.Md', 'Kasi Ekobang', 'ASN', 1),
(5, 'MUHAMMAD RIDUAN, A.Md', 'Kasi Trantib', 'ASN', 1),
(5, 'NUR HIDAYAH, SE', 'TK', 'PTT', 1),
(5, 'IRMA SURYANI', 'Pramubakti', 'PTT', 1),
(5, 'FATIMAH', 'Keamanan', 'PTT', 1);

-- 5. Master Jenis Pelayanan (32 Layanan Administrasi & Pertanahan)
INSERT INTO master_jenis_pelayanan (id, kode_surat, nama_layanan, kategori) VALUES
(1, 'SRV-001', 'Surat Ket. Kelahiran', 'kependudukan'),
(2, 'SRV-002', 'Surat Ket. Kematian', 'kependudukan'),
(3, 'SRV-003', 'Surat Keterangan Tidak Mampu ( SKTM )', 'kependudukan'),
(4, 'SRV-004', 'Surat Keterangan Belum Memiliki Rumah', 'pertanahan'),
(5, 'SRV-005', 'Surat Keterangan Catatan Kepolisian ( SKCK )', 'kependudukan'),
(6, 'SRV-006', 'Surat Keterangan Pensiun', 'kependudukan'),
(7, 'SRV-007', 'Keterangan Belum Pernah Menikah', 'kependudukan'),
(8, 'SRV-008', 'Surat Pernyataan Ahli Waris & Kuasa Waris', 'kependudukan'),
(9, 'SRV-009', 'SKTS WNI - WNA', 'kependudukan'),
(10, 'SRV-010', 'Legalisasi Dokumen', 'kependudukan'),
(11, 'SRV-011', 'KK ( Warga Masuk / Berdomisili Seb. Mesjid )', 'kependudukan'),
(12, 'SRV-012', 'Pindah Alamat ( Keluar Domisili )', 'kependudukan'),
(13, 'SRV-013', 'Surat Pernyataan Penghasilan', 'kependudukan'),
(14, 'SRV-014', 'Sporadik', 'pertanahan'),
(15, 'SRV-015', 'Surat Keterangan / Pernyataan Beda Data', 'kependudukan'),
(16, 'SRV-016', 'Ijin Domisili Usaha / Organisasi / Yayasan', 'perizinan'),
(17, 'SRV-017', 'Surat Ket. Masuk TNI-POLRI-IPDN', 'kependudukan'),
(18, 'SRV-018', 'Ijin Mendirikan Bangunan (IMB)', 'perizinan'),
(19, 'SRV-019', 'Jaminan Cuti - Bebas Bersyarat dari LP', 'kependudukan'),
(20, 'SRV-020', 'Pembuatan Baru - Perubahan Data PBB', 'pertanahan'),
(21, 'SRV-021', 'Surat Ket. Penerapan harga tanah', 'pertanahan'),
(22, 'SRV-022', 'Laporan Kejadian - Peristiwa', 'kependudukan'),
(23, 'SRV-023', 'Ijin Riset Penelitian - Survey Lapangan', 'perizinan'),
(24, 'SRV-024', 'Pengantar Nikah', 'kependudukan'),
(25, 'SRV-025', 'Sengketa Tanah', 'pertanahan'),
(26, 'SRV-026', 'Ijin Penumpukan BBM', 'perizinan'),
(27, 'SRV-027', 'Ijin Penyeberangan Sungai (Kapal Ferry)', 'perizinan'),
(28, 'SRV-028', 'Ijin Keramaian', 'perizinan'),
(29, 'SRV-029', 'Ijin HO', 'perizinan'),
(30, 'SRV-030', 'Kegiatan PNPM Mandiri (Dana Paket)', 'kependudukan'),
(31, 'SRV-031', 'Rekomendasi Sumbangan', 'kependudukan'),
(32, 'SRV-032', 'Rekomendasi Warga Masuk Panti Asuhan', 'kependudukan');

-- 6. Master Kriminalitas (28 Jenis Gangguan Trantib)
INSERT INTO master_kriminalitas (id, nama_kejahatan) VALUES
(1, 'Perjudian'),
(2, 'Pembunuhan'),
(3, 'Penganiayaan Ringan'),
(4, 'Penganiayaan Berat'),
(5, 'Pengeroyokan'),
(6, 'Pemerasan'),
(7, 'Penggelapan'),
(8, 'Penipuan'),
(9, 'Pengrusakan'),
(10, 'Penadahan'),
(11, 'Narkoba'),
(12, 'Senjata Tajam'),
(13, 'Minuman Keras'),
(14, 'Perkosaan'),
(15, 'Penculikan'),
(16, 'Pemalsuan Surat'),
(17, 'Perbuatan cabul'),
(18, 'Curanmor'),
(19, 'Pencurian'),
(20, 'Curat'),
(21, 'Curbis'),
(22, 'Jambret'),
(23, 'KDRT'),
(24, 'Pengancaman'),
(25, 'Pencemaran Nama Baik'),
(26, 'Bunuh Diri'),
(27, 'Serobot Tanah'),
(28, 'Lain-Lainnya');

-- 7. Fasilitas Wilayah & Pelaku Usaha RT 015
INSERT INTO fasilitas_wilayah (kelurahan_id, rt_id, kategori, sub_kategori, nama_fasilitas, alamat, status_aktif) VALUES
(5, 1, 'pendidikan', 'TK', 'TK Al-Amin', 'Jl. Kelayan B RT. 15', 1),
(5, 1, 'pendidikan', 'SD', 'SDN Kelayan Timur 3', 'Jl. Kelayan B RT. 15', 1);

INSERT INTO pelaku_usaha (kelurahan_id, rt_id, skala_usaha, jenis_usaha, nama_usaha, alamat, perkiraan_modal, jumlah_karyawan) VALUES
(5, 1, 'mikro_kecil_umkm', 'Toko', 'Toko Johan', 'Jl. Kelayan B RT. 15', 5000000, 1),
(5, 1, 'mikro_kecil_umkm', 'Warung', 'Warung Alhirkani', 'Jl. Kelayan B RT. 15', 5000000, 3),
(5, 1, 'mikro_kecil_umkm', 'Warung', 'Warung Thailah', 'Jl. Kelayan B RT. 15', 5000000, 3),
(5, 1, 'mikro_kecil_umkm', 'Warung', 'Warung Erna', 'Jl. Kelayan B RT. 15', 3000000, 1),
(5, 1, 'mikro_kecil_umkm', 'Warung', 'Warung H. Rustam', 'Jl. Kelayan B RT. 15', 5000000, 1),
(5, 1, 'mikro_kecil_umkm', 'Warung', 'Warung Muslimah', 'Jl. Kelayan B RT. 15', 40000000, 2),
(5, 1, 'mikro_kecil_umkm', 'Warung', 'Warung Sanusi', 'Jl. Kelayan B RT. 15', 40000000, 3),
(5, 1, 'mikro_kecil_umkm', 'Warung', 'Warung Dayat', 'Jl. Kelayan B RT. 15', 10000000, 1),
(5, 1, 'mikro_kecil_umkm', 'Warung', 'Warung Noni', 'Jl. Kelayan B RT. 15', 10000000, 1),
(5, 1, 'mikro_kecil_umkm', 'Warung', 'Warung Asiah', 'Jl. Kelayan B RT. 15', 5000000, 2),
(5, 1, 'mikro_kecil_umkm', 'Warung', 'Warung Wanang', 'Jl. Kelayan B Gg. Amilin 1 RT. 15', 5000000, 1),
(5, 1, 'mikro_kecil_umkm', 'Warung', 'Warung Asnah', 'Jl. Kelayan B Gg. Amilin 2 RT. 15', 3000000, 1),
(5, 1, 'mikro_kecil_umkm', 'Warung', 'Warung Amir', 'Jl. Kelayan B Gg. Amilin 2 RT. 15', 3000000, 1);

-- 8. Kartu Keluarga, Penduduk, dan Retribusi Sampah RT 015
INSERT INTO kartu_keluarga (id, no_kk, rt_id, alamat, status_kk, memiliki_kompos, memilah_sampah, anggota_bank_sampah) VALUES
(1, '6371010101000001', 1, 'Jl. Kelayan B RT. 015 RW. 002', 'kk_setempat', 1, 1, 1),
(2, '6371010101000002', 1, 'Jl. Kelayan B RT. 015 RW. 002', 'kk_setempat', 1, 1, 1),
(3, '6371010101000003', 1, 'Jl. Kelayan B RT. 015 RW. 002', 'kk_setempat', 1, 1, 1),
(4, '6371010101000004', 1, 'Jl. Kelayan B RT. 015 RW. 002', 'kk_setempat', 1, 1, 1),
(5, '6371010101000005', 1, 'Jl. Kelayan B RT. 015 RW. 002', 'kk_setempat', 1, 1, 1),
(6, '6371010101000006', 1, 'Jl. Kelayan B RT. 015 RW. 002', 'kk_setempat', 0, 1, 1),
(7, '6371010101000007', 1, 'Jl. Kelayan B RT. 015 RW. 002', 'kk_setempat', 0, 1, 1),
(8, '6371010101000008', 1, 'Jl. Kelayan B RT. 015 RW. 002', 'kk_setempat', 0, 1, 1),
(9, '6371010101000009', 1, 'Jl. Kelayan B RT. 015 RW. 002', 'kk_setempat', 0, 1, 1),
(10, '6371010101000010', 1, 'Jl. Kelayan B RT. 015 RW. 002', 'kk_setempat', 0, 0, 0),
(11, '6371010201000011', 1, 'RT. 15', 'kk_setempat', 0, 0, 0),
(12, '6371010201000012', 1, 'RT. 15', 'kk_setempat', 0, 0, 0),
(13, '6371010201000013', 1, 'RT. 15', 'kk_setempat', 0, 0, 0),
(14, '6371010201000014', 1, 'RT. 15', 'kk_setempat', 0, 0, 0),
(15, '6371010201000015', 1, 'RT. 15', 'kk_setempat', 0, 0, 0),
(16, '6371010201000016', 1, 'RT. 15', 'kk_setempat', 0, 0, 0),
(17, '6371010201000017', 1, 'RT. 15', 'kk_setempat', 0, 0, 0),
(18, '6371010201000018', 1, 'RT. 15', 'kk_setempat', 0, 0, 0),
(19, '6371010201000019', 1, 'RT. 15', 'kk_setempat', 0, 0, 0);

INSERT INTO penduduk (id, kk_id, nik, nama_lengkap, jenis_kelamin, tanggal_lahir, kewarganegaraan, agama, pendidikan_terakhir, pekerjaan, status_perkawinan, is_pemilih_pemilu, status_hidup) VALUES
(1, 1, '6371010101800001', 'ARBAINAH', 'P', '1980-05-15', 'WNI', 'Islam', 'SLTA Umum/SMU', 'Wiraswasta', 'Kawin Tercatat', 1, 'hidup'),
(2, 2, '6371010101800002', 'SAIFUL ANWAR', 'L', '1980-05-15', 'WNI', 'Islam', 'SLTA Umum/SMU', 'Wiraswasta', 'Kawin Tercatat', 1, 'hidup'),
(3, 3, '6371010101800003', 'RUSIDAH', 'P', '1980-05-15', 'WNI', 'Islam', 'SLTA Umum/SMU', 'Wiraswasta', 'Kawin Tercatat', 1, 'hidup'),
(4, 4, '6371010101800004', 'FAHRUL', 'L', '1980-05-15', 'WNI', 'Islam', 'SLTA Umum/SMU', 'Wiraswasta', 'Kawin Tercatat', 1, 'hidup'),
(5, 5, '6371010101800005', 'MASTAN', 'L', '1980-05-15', 'WNI', 'Islam', 'SLTA Umum/SMU', 'Wiraswasta', 'Kawin Tercatat', 1, 'hidup'),
(6, 6, '6371010101800006', 'ABD. GAFAR', 'L', '1980-05-15', 'WNI', 'Islam', 'SLTA Umum/SMU', 'Wiraswasta', 'Kawin Tercatat', 1, 'hidup'),
(7, 7, '6371010101800007', 'ZAINI', 'L', '1980-05-15', 'WNI', 'Islam', 'SLTA Umum/SMU', 'Wiraswasta', 'Kawin Tercatat', 1, 'hidup'),
(8, 8, '6371010101800008', 'A. YAMANI', 'L', '1980-05-15', 'WNI', 'Islam', 'SLTA Umum/SMU', 'Wiraswasta', 'Kawin Tercatat', 1, 'hidup'),
(9, 9, '6371010101800009', 'SUPIANOR', 'L', '1981-01-01', 'WNI', 'Islam', 'SLTA Umum/SMU', 'Wiraswasta', 'Kawin Tercatat', 1, 'hidup'),
(10, 10, '6371010101800010', 'ABDURRAHMAN', 'L', '1980-05-15', 'WNI', 'Islam', 'SLTA Umum/SMU', 'Wiraswasta', 'Kawin Tercatat', 1, 'hidup'),
(11, 11, '6371010201800011', 'AGUS SUPIANNOR', 'L', '1988-01-01', 'WNI', 'Islam', 'SD', 'Buruh Harian Lepas', 'Kawin Tercatat', 1, 'hidup'),
(12, 12, '6371010201800012', 'MAISARAH', 'P', '1986-01-01', 'WNI', 'Islam', 'SD', 'Buruh Harian Lepas', 'Kawin Tercatat', 1, 'hidup'),
(13, 13, '6371010201800013', 'SALHAH', 'P', '1945-01-01', 'WNI', 'Islam', 'SD', 'Tidak Bekerja', 'Cerai Mati', 1, 'hidup'),
(14, 14, '6371010201800014', 'WARDANI', 'L', '1986-01-01', 'WNI', 'Islam', 'SD', 'Buruh Harian Lepas', 'Kawin Tercatat', 1, 'hidup'),
(15, 15, '6371010201800015', 'FAHRUL RAZY', 'L', '1986-01-01', 'WNI', 'Islam', 'SD', 'Buruh Harian Lepas', 'Kawin Tercatat', 1, 'hidup'),
(16, 16, '6371010201800016', 'NORMANSYAH', 'L', '1985-01-01', 'WNI', 'Islam', 'SD', 'Buruh Harian Lepas', 'Kawin Tercatat', 1, 'hidup'),
(17, 17, '6371010201800017', 'MISRAN', 'L', '1973-01-01', 'WNI', 'Islam', 'SD', 'Buruh Harian Lepas', 'Kawin Tercatat', 1, 'hidup'),
(18, 18, '6371010201800018', 'RAHMIDAWATI', 'P', '1985-01-01', 'WNI', 'Islam', 'SD', 'Buruh Harian Lepas', 'Kawin Tercatat', 1, 'hidup'),
(19, 19, '6371010201800019', 'M. YANTO', 'L', '1979-01-01', 'WNI', 'Islam', 'SD', 'Buruh Harian Lepas', 'Kawin Tercatat', 1, 'hidup');

INSERT INTO retribusi_sampah (kk_id, berlangganan_gerobak, nama_petugas_gerobak, nominal_iuran) VALUES
(1, 1, 'ACHMADI', 5000.00),
(2, 0, NULL, 0.00),
(3, 0, NULL, 0.00),
(4, 0, NULL, 0.00),
(5, 0, NULL, 0.00),
(6, 0, NULL, 0.00),
(7, 0, NULL, 0.00),
(8, 1, 'ACHMADI', 5000.00),
(9, 0, NULL, 0.00),
(10, 0, NULL, 0.00);

-- 9. Warga Miskin RT 015
INSERT INTO warga_miskin (penduduk_id, rt_id, keterangan_kondisi, status_bantuan, tahun_pendataan) VALUES
(11, 1, 'Terdata pada Laporan Warga Miskin RT. 015', 'Terdaftar DTKS/Usulan', 2025),
(12, 1, 'Terdata pada Laporan Warga Miskin RT. 015', 'Terdaftar DTKS/Usulan', 2025),
(13, 1, 'Terdata pada Laporan Warga Miskin RT. 015', 'Terdaftar DTKS/Usulan', 2025),
(14, 1, 'Terdata pada Laporan Warga Miskin RT. 015', 'Terdaftar DTKS/Usulan', 2025),
(15, 1, 'Terdata pada Laporan Warga Miskin RT. 015', 'Terdaftar DTKS/Usulan', 2025),
(9, 1, 'Terdata pada Laporan Warga Miskin RT. 015', 'Terdaftar DTKS/Usulan', 2025),
(16, 1, 'Terdata pada Laporan Warga Miskin RT. 015', 'Terdaftar DTKS/Usulan', 2025),
(17, 1, 'Terdata pada Laporan Warga Miskin RT. 015', 'Terdaftar DTKS/Usulan', 2025),
(18, 1, 'Terdata pada Laporan Warga Miskin RT. 015', 'Terdaftar DTKS/Usulan', 2025),
(19, 1, 'Terdata pada Laporan Warga Miskin RT. 015', 'Terdaftar DTKS/Usulan', 2025);

-- 10. Laporan Bulanan Sample
INSERT INTO laporan_bulanan (id, kelurahan_id, rt_id, bulan, tahun, status_laporan, tanggal_diterima, keterangan_pengiriman, created_by) VALUES
(1, 5, 1, 11, 2025, 'disetujui', '2025-12-05', 'Disetujui Operator Kelurahan', 4),
(2, 5, 1, 12, 2025, 'draft', NULL, 'Draft Laporan Bulan Berjalan', 4);

SET FOREIGN_KEY_CHECKS = 1;
