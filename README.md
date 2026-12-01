# Sistem Antrean Responsi Praktikum

Aplikasi web **Sistem Antrean Responsi Praktikum** berbasis **PHP 8.4+ Native MVC** tanpa database SQL, menerapkan 4 pilar OOP serta struktur data **Queue (FIFO)** dan **Stack (LIFO)** dengan penyimpanan file JSON sederhana.

## Konfigurasi Awal

1. Salin `src/.env.example` menjadi `src/.env` (jika belum ada):
   ```bash
   cp src/.env.example src/.env
   ```
2. Password sementara Asprak pada `src/.env` pengembangan adalah `admin123`. Untuk menggantinya, buat hash baru dengan:
   ```bash
   php -r "echo password_hash('password_baru', PASSWORD_DEFAULT) . PHP_EOL;"
   ```
   lalu tempelkan hasilnya pada `ASPRAK_PASSWORD_HASH` di `src/.env`.

## Menjalankan Aplikasi

```bash
cd src && php -S localhost:8000 -t public
```

Buka `http://localhost:8000` di browser.
