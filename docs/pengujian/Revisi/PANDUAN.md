# Pengujian SIFAK

Ekstrak ZIP ke folder baru dan buka Katalon/SIFAK.prj melalui Open Project di Katalon Studio. Jika sudah mempunyai proyek Katalon, salin folder Keywords/sifak, Test Cases/SIFAK, Scripts/SIFAK dan file Test Suites ke proyek tersebut. Gabungkan variabel profil tanpa menimpa profil aktif.

## Persiapan

1. Gunakan instalasi QA lokal dengan DNS dan sertifikat HTTPS tepercaya. Periksa nama tenant aktif melalui panel pusat. Cocokkan dengan URL_TENANT_A. Pastikan login langsung berhasil sebelum menjalankan suite.
2. Profil default memuat 19 variabel XML yang diberikan. USER_KAPRODI_A dan USER_MHS_B masih contoh. Pada data seeder FasilkomActorSeeder pilih seeder_ueu jika tenant memang ueu. Profil ini mengganti URL_TENANT_A, USER_DOSEN_A dan USER_KAPRODI_A. Jika slug terpasang fasilkom, buat salinan profil dan sesuaikan URL dan slug. Jangan mengirim akun uji ke host lain. Sandi demo tersimpan sebagai teks sesuai profil. Jangan unggah profil berisi rahasia ke repositori publik.
3. DataKhusus menguji R016 dan R101–R103. Siapkan B aktif yang berbeda dari A, USER_MHS_B, ID_MHS_B yang tidak ada di A, NAMA_MHS_B unik dan ID_LOG_A tersedia. Pastikan objek mahasiswa B dapat dibuka admin B dan admin A dapat membuka formulir edit mahasiswa lokal. Uji R102 memerlukan B aktif walaupun tidak menggunakan kredensial B. R103 memerlukan log yang bisa dibaca.
4. Pilih profil dari toolbar dan Chrome. Jalankan R003, lalu R011 sebagai pemeriksaan awal. Jalankan suite Login, Panel, Fitur_M, Fitur_D, Fitur_K, Fitur_A, Fitur_P dan DataKhusus. Gunakan eksekusi berurutan. Kasus membuka dan menutup browser sendiri. Bila ada pembatasan login, tunggu hingga periode pembatasan berakhir dan periksa kesesuaian akun sebelum mengulang.

## Membaca hasil

- Setiap berkas Scripts/SIFAK/Rxxx memanggil Keywords/sifak/Panel.groovy. Selektor berdasarkan Filament dan URL hasil pembacaan kode. Bila tampilan berubah, cek DOM dan rute di lingkungan uji. Kegagalan DNS, TLS, data kosong atau pesan BLOCKED perlu direkap sebagai Blocked di RTM walau Katalon menandainya Failed. Kesalahan skrip juga harus diselidiki sebelum dicatat sebagai cacat aplikasi.
- Sebelum menyimpulkan 403/404, pastikan akses pembanding untuk peran berhak berhasil. Pemeriksaan HTTP dilakukan dalam sesi browser melalui fetch untuk daftar, pengalihan, penolakan dan detail. Pemeriksaan login mengandalkan URL dan elemen halaman. Tes tabel tidak memeriksa setiap baris. Jalankan pembanding data manual pada PDF.
- Salin RTM.csv untuk setiap build. Isi Iterasi1 sampai Iterasi3 dengan Lulus, Gagal, Blocked atau Not run. Untuk riwayat lengkap buat salinan per iterasi dan simpan bukti dengan nama ID-iterasi. Catat versi, data awal, aktual, bukti, ID defect dan severity. Satu ID dengan banyak variasi hanya lulus bila seluruh variasi lulus. Ulangi dari snapshot awal.
- API_URL, TOKEN_MHS_A, TOKEN_ADMIN_A dan TOKEN_EXPIRED disediakan untuk pengembangan. Tidak ada panggilan API token dalam suite karena belum ada kontrak API-01 hingga API-06 di routes/api.php. Jangan mengisi token sungguhan pada paket ini.
- Berkas PDF dan CSV merupakan rancangan. Validasi statis XML, sintaks Groovy dan keterkaitan ID belum menggantikan uji aktual di Katalon.
