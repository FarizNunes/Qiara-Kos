BEGIN;
INSERT INTO cabang (id_cabang, nama_cabang, alamat, kota, nomor_telepon) VALUES
('CBG01', 'Qiara_1', 'Jl. Cilubang Mekar RT02/RW08, Situgede, Kec. Bogor Barat, Kota Bogor, Jawa Barat 16115', 'Kota Bogor', '08112233441'),
('CBG02', 'Qiara_2', 'Jl. Cilubang Mekar RT02/RW08, Situgede, Kec. Bogor Barat, Kota Bogor, Jawa Barat 16115', 'Kota Bogor', '08112233442'),
('CBG03', 'Qiara_3', 'Jl. Cilubang Mekar RT02/RW08, Situgede, Kec. Bogor Barat, Kota Bogor, Jawa Barat 16115', 'Kota Bogor', '08112233443'),
('CBG04', 'Qiara_4', 'Jl. Cilubang Mekar RT02/RW08, Situgede, Kec. Bogor Barat, Kota Bogor, Jawa Barat 16115', 'Kota Bogor', '08112233444'),
('CBG05', 'Qiara_5', 'Jl. Cilubang Mekar RT02/RW08, Situgede, Kec. Bogor Barat, Kota Bogor, Jawa Barat 16115', 'Kota Bogor', '08112233445'),
('CBG06', 'Qiara_6', 'Jl. Cilubang Mekar RT02/RW08, Situgede, Kec. Bogor Barat, Kota Bogor, Jawa Barat 16115', 'Kota Bogor', '08112233446'),
('CBG07', 'Qiara_7', 'Jl. Cilubang Mekar RT02/RW08, Situgede, Kec. Bogor Barat, Kota Bogor, Jawa Barat 16115', 'Kota Bogor', '08112233447');

-- 2. Insert Data Staf
--    Manager Utama    : Robby (STF01, membawahi seluruh staf operasional kawasan Qiara Kos)
--    Staf Administrasi: Dinda Agustina (STF02, di bawah supervisi langsung Robby)
--    Staf Pemeliharaan: 6 personel (Divisi Perbaikan Teknis & Divisi Kebersihan/Housekeeping)
INSERT INTO staf (id_staf, nama_lengkap, jenis_kelamin, nomor_kontak, tanggal_masuk, id_cabang, id_atasan) VALUES
('STF01', 'Robby', 'L', '085711223301', '2023-01-10', 'CBG01', NULL),
('STF02', 'Dinda Agustina', 'P', '085711223302', '2024-03-01', 'CBG01', 'STF01'),
('STF03', 'Agus Wahyudi', 'L', '085711223303', '2024-06-01', 'CBG02', 'STF01'),
('STF04', 'Rizky Pratama', 'L', '085711223304', '2024-06-15', 'CBG03', 'STF01'),
('STF05', 'Dedi Kurniawan', 'L', '085711223305', '2024-07-10', 'CBG04', 'STF01'),
('STF06', 'Bagas Saputra', 'L', '085711223306', '2024-08-05', 'CBG05', 'STF01'),
('STF07', 'Wahyu Hidayat', 'L', '085711223307', '2024-09-01', 'CBG06', 'STF01'),
('STF08', 'Surya Gunawan', 'L', '085711223308', '2024-09-15', 'CBG07', 'STF01');

-- 3. Insert Data Manager (Robby sebagai Manager Pengelola Utama Qiara Kos)
INSERT INTO manager (id_manager, id_staf, tanggal_pengangkatan, tunjangan_jabatan) VALUES
('MGR01', 'STF01', '2023-06-01', 1500000.00);

-- 4. Insert Data Staf Administrasi (Dinda Agustina sebagai Staf Administrasi Utama)
INSERT INTO staf_administrasi (id_staf, shift_kerja, keahlian_pembukuan) VALUES
('STF02', 'Pagi', 'Accurate Accounting & Google Spreadsheets');

-- 5. Insert Data Staf Pemeliharaan (6 Personel: Teknisi Perbaikan & Petugas Kebersihan)
INSERT INTO staf_pemeliharaan (id_staf, spesialisasi_teknis, sertifikasi_keahlian) VALUES
('STF03', 'Teknisi Perbaikan Kelistrikan & AC', 'BNSP Teknisi Pendingin & Instalasi Listrik'),
('STF04', 'Petugas Kebersihan & Sanitasi Gedung', 'Sertifikasi K3 Housekeeping & Hygiene Hunian'),
('STF05', 'Teknisi Perbaikan Pipa Air & Struktur', 'BNSP Teknisi Plambing & Bangunan Gedung'),
('STF06', 'Petugas Kebersihan & Perawatan Area Kos', 'Sertifikasi Environmental Care & Landscape'),
('STF07', 'Teknisi Perbaikan Furnitur & Jaringan Wi-Fi', 'Sertifikasi Teknis Jaringan & Perawatan Aset'),
('STF08', 'Petugas Kebersihan & Pengelolaan Sampah', 'Sertifikasi Sanitasi Lingkungan & Housekeeping');

-- 6. Insert Data Kamar (Total 54 Kamar: Qiara_1..4 = 7 kamar, Qiara_5 = 6 kamar, Qiara_6 = 8 kamar, Qiara_7 = 12 kamar)
INSERT INTO kamar (id_kamar, nomor_kamar, lantai, tipe_kamar, tarif_bulanan, status_kamar, id_cabang) VALUES
('KMR101', '101', 1, 'Deluxe AC', 1200000.00, 'Occupied', 'CBG01'),
('KMR102', '102', 1, 'Standar', 850000.00, 'Occupied', 'CBG01'),
('KMR103', '103', 1, 'Deluxe AC', 1200000.00, 'Available', 'CBG01'),
('KMR104', '104', 1, 'Standar', 850000.00, 'Available', 'CBG01'),
('KMR105', '105', 2, 'Standar', 850000.00, 'Available', 'CBG01'),
('KMR106', '106', 2, 'Standar', 850000.00, 'Available', 'CBG01'),
('KMR107', '107', 2, 'Standar', 850000.00, 'Available', 'CBG01'),
('KMR201', '201', 1, 'Deluxe AC', 1200000.00, 'Occupied', 'CBG02'),
('KMR202', '202', 1, 'Deluxe AC', 1200000.00, 'Available', 'CBG02'),
('KMR203', '203', 1, 'Deluxe AC', 1200000.00, 'Available', 'CBG02'),
('KMR204', '204', 1, 'Standar', 850000.00, 'Available', 'CBG02'),
('KMR205', '205', 2, 'Standar', 850000.00, 'Available', 'CBG02'),
('KMR206', '206', 2, 'Standar', 850000.00, 'Available', 'CBG02'),
('KMR207', '207', 2, 'Standar', 850000.00, 'Available', 'CBG02'),
('KMR301', '301', 1, 'Deluxe AC', 1200000.00, 'Occupied', 'CBG03'),
('KMR302', '302', 1, 'Deluxe AC', 1200000.00, 'Maintenance', 'CBG03'),
('KMR303', '303', 1, 'Deluxe AC', 1200000.00, 'Available', 'CBG03'),
('KMR304', '304', 1, 'Standar', 850000.00, 'Available', 'CBG03'),
('KMR305', '305', 2, 'Standar', 850000.00, 'Available', 'CBG03'),
('KMR306', '306', 2, 'Standar', 850000.00, 'Available', 'CBG03'),
('KMR307', '307', 2, 'VIP Smart Room', 1500000.00, 'Available', 'CBG03'),
('KMR401', '401', 1, 'Deluxe AC', 1200000.00, 'Occupied', 'CBG04'),
('KMR402', '402', 1, 'Deluxe AC', 1200000.00, 'Available', 'CBG04'),
('KMR403', '403', 1, 'Deluxe AC', 1200000.00, 'Available', 'CBG04'),
('KMR404', '404', 1, 'Standar', 850000.00, 'Available', 'CBG04'),
('KMR405', '405', 2, 'Standar', 850000.00, 'Available', 'CBG04'),
('KMR406', '406', 2, 'Standar', 850000.00, 'Available', 'CBG04'),
('KMR407', '407', 2, 'Standar', 850000.00, 'Available', 'CBG04'),
('KMR501', '501', 1, 'Deluxe AC', 1200000.00, 'Occupied', 'CBG05'),
('KMR502', '502', 1, 'Deluxe AC', 1200000.00, 'Available', 'CBG05'),
('KMR503', '503', 1, 'Deluxe AC', 1200000.00, 'Available', 'CBG05'),
('KMR504', '504', 1, 'Standar', 850000.00, 'Available', 'CBG05'),
('KMR505', '505', 2, 'Standar', 850000.00, 'Available', 'CBG05'),
('KMR506', '506', 2, 'Standar', 850000.00, 'Available', 'CBG05'),
('KMR601', '601', 1, 'Deluxe AC', 1200000.00, 'Occupied', 'CBG06'),
('KMR602', '602', 1, 'Deluxe AC', 1200000.00, 'Available', 'CBG06'),
('KMR603', '603', 1, 'Deluxe AC', 1200000.00, 'Available', 'CBG06'),
('KMR604', '604', 1, 'Standar', 850000.00, 'Available', 'CBG06'),
('KMR605', '605', 2, 'Standar', 850000.00, 'Available', 'CBG06'),
('KMR606', '606', 2, 'Standar', 850000.00, 'Available', 'CBG06'),
('KMR607', '607', 2, 'Standar', 850000.00, 'Available', 'CBG06'),
('KMR608', '608', 2, 'VIP Smart Room', 1500000.00, 'Maintenance', 'CBG06'),
('KMR701', '701', 1, 'Deluxe AC', 1200000.00, 'Occupied', 'CBG07'),
('KMR702', '702', 1, 'Deluxe AC', 1200000.00, 'Available', 'CBG07'),
('KMR703', '703', 1, 'Deluxe AC', 1200000.00, 'Available', 'CBG07'),
('KMR704', '704', 1, 'Standar', 850000.00, 'Available', 'CBG07'),
('KMR705', '705', 1, 'Standar', 850000.00, 'Available', 'CBG07'),
('KMR706', '706', 1, 'Standar', 850000.00, 'Available', 'CBG07'),
('KMR707', '707', 2, 'Standar', 850000.00, 'Available', 'CBG07'),
('KMR708', '708', 2, 'Standar', 850000.00, 'Available', 'CBG07'),
('KMR709', '709', 2, 'Standar', 850000.00, 'Available', 'CBG07'),
('KMR710', '710', 2, 'Standar', 850000.00, 'Available', 'CBG07'),
('KMR711', '711', 2, 'Standar', 850000.00, 'Available', 'CBG07'),
('KMR712', '712', 2, 'VIP Smart Room', 1500000.00, 'Maintenance', 'CBG07');

-- 7. Insert Data Barang Kamar (Inventaris perabotan kamar pada masing-masing gedung)
INSERT INTO barang_kamar (kode_barang, id_kamar, nama_barang, kondisi_barang) VALUES
('BRG001', 'KMR101', 'Kasur Springbed', 'Baik'),
('BRG002', 'KMR101', 'AC Sharp 1/2 PK', 'Baik'),
('BRG003', 'KMR102', 'Kasur Busa Inoac', 'Baik'),
('BRG004', 'KMR102', 'Meja Belajar Kayu', 'Rusak'),
('BRG005', 'KMR201', 'Kasur Springbed', 'Baik'),
('BRG006', 'KMR201', 'Lemari 2 Pintu', 'Baik'),
('BRG007', 'KMR301', 'Kasur Springbed & AC 1/2 PK', 'Baik'),
('BRG008', 'KMR302', 'Engsel Pintu Kamar Mandi', 'Rusak'),
('BRG009', 'KMR401', 'Kasur Springbed & Meja Kerja', 'Baik'),
('BRG010', 'KMR501', 'Kasur Springbed & Lemari Pakaian', 'Baik'),
('BRG011', 'KMR608', 'Instalasi Kran Shower Kamar Mandi', 'Rusak'),
('BRG012', 'KMR712', 'Modul AC Inverter & Lampu Plafon', 'Rusak');

-- 8. Insert Data Penghuni (Dapat ditambahkan lagi sesuai pembaruan data penyewa)
INSERT INTO penghuni (id_penghuni, nama_lengkap, nik, nomor_telepon, nomor_rekening) VALUES
('PGH01', 'Auffa Rafha', '3201011503040000', '081234567801', '5220304011'),
('PGH02', 'Fariz Bintang', '3201012008040000', '081234567802', '5220304022'),
('PGH03', 'Ja''far Shodiq', '3201011012030000', '081234567803', '5220304033'),
('PGH04', 'Naufal Ramadhan', '3201011805040004', '081234567804', '5220304044'),
('PGH05', 'Rafi Aditya', '3201012509040005', '081234567805', '5220304055');

-- 9. Insert Data Kontrak Sewa
INSERT INTO kontrak_sewa (id_kontrak, id_kamar, id_penghuni, tanggal_mulai, tanggal_selesai, nominal_pembayaran, status_kontrak) VALUES
('KTR01', 'KMR101', 'PGH01', '2026-01-01', '2026-06-30', 1200000.00, 'Aktif'),
('KTR02', 'KMR102', 'PGH02', '2026-02-01', '2026-07-31', 850000.00, 'Aktif'),
('KTR03', 'KMR201', 'PGH03', '2026-01-15', '2026-07-15', 1200000.00, 'Aktif'),
('KTR04', 'KMR301', 'PGH04', '2026-02-01', '2026-07-31', 1200000.00, 'Aktif'),
('KTR05', 'KMR401', 'PGH05', '2026-03-01', '2026-08-31', 1200000.00, 'Aktif');

-- 10. Insert Data Pembayaran
INSERT INTO pembayaran (id_pembayaran, id_kontrak, periode, tanggal_jatuh_tempo, tanggal_bayar, total_dibayar, metode_pembayaran) VALUES
('BYR01', 'KTR01', 'Januari 2026', '2026-01-05', '2026-01-03', 1200000.00, 'Transfer BCA'),
('BYR02', 'KTR01', 'Februari 2026', '2026-02-05', '2026-02-04', 1200000.00, 'Transfer BCA'),
('BYR03', 'KTR02', 'Februari 2026', '2026-02-05', '2026-02-05', 850000.00, 'Tunai'),
('BYR04', 'KTR03', 'Januari 2026', '2026-01-20', '2026-01-18', 1200000.00, 'QRIS'),
('BYR05', 'KTR04', 'Februari 2026', '2026-02-05', '2026-02-02', 1200000.00, 'Transfer Mandiri'),
('BYR06', 'KTR05', 'Maret 2026', '2026-03-05', '2026-03-01', 1200000.00, 'QRIS');


-- ============================================================================

COMMIT;
