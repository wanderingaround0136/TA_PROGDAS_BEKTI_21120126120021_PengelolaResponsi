# Sistem Antrean Responsi Praktikum

Aplikasi web **Sistem Antrean Responsi Praktikum** berbasis **PHP 8.4+ Native MVC** tanpa database SQL untuk manajemen antrean responsi oleh Asprak, menggunakan penyimpanan `$_SESSION`, 4 pilar OOP, serta struktur data **Priority Queue (Tanggal Terdekat + FIFO)** dan **Stack (LIFO)** dalam tampilan Kanban 3 kolom.

## Fitur Utama

- **Dropdown Kelompok (`Kelompok 1`–`Kelompok 20`) + Tanggal** langsung masuk ke `ResponsiQueue` dengan urutan prioritas tanggal terdekat (jika tanggal sama tetap FIFO).
- **Dequeue (`Panggil Berikutnya`)** memindahkan kelompok prioritas terdepan ke slot *Sedang Responsi*.
- **Push ke `CompletedStack` (LIFO)** saat selesai, atau **`CancelledStack` (LIFO)** beserta alasan saat batal/tidak hadir (kelompok batal dapat dijadwalkan ulang).
- **Reset** untuk mengosongkan antrean dan seluruh stack.

## Menjalankan Aplikasi

```bash
cd src && php -S localhost:8000 -t public
```

Buka `http://localhost:8000` di browser (atau `http://localhost` jika memakai Nginx pada `nginx/default`).
