# SI Arsiparis (PHP native + MySQL)

## Instalasi
1. Buat database kosong bernama `arsiparis` (phpMyAdmin), lalu **Import** `database.sql`.
2. Sesuaikan `config.php` (DB_HOST, DB_NAME, DB_USER, DB_PASS).
3. Upload semua file ke hosting (public_html atau folder subdomain). Pastikan folder `uploads/` bisa ditulis (chmod 755/775).
4. Buka alamat situs, login dengan akun demo. Kebutuhan: PHP 7.4+ (disarankan 8.x), ekstensi PDO MySQL.

## Akun demo (password semua: `password`)
| Role | Email |
|---|---|
| Admin | admin@arsip.test |
| Arsiparis | arsiparis@arsip.test |
| Pimpinan | pimpinan@arsip.test |
| Pegawai | pegawai@arsip.test |
