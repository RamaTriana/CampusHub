# Menjalankan CampusHub di GitHub Codespaces

Codespaces memberi alamat **HTTPS** (`https://<nama>-80.app.github.dev`), jadi
fitur pindai QR dengan kamera bisa dipakai dari HP. Gratis untuk akun pribadi
sampai kuota bulanan GitHub (sekitar 60 jam inti 2-core per bulan).

## Membuat Codespace

1. Buka repo di GitHub → tombol **Code** → tab **Codespaces** →
   **Create codespace on main** (atau pada branch yang ingin dicoba).
2. Tunggu sampai terminal menampilkan blok **CampusHub di Codespaces** berisi
   akun admin, panitia, dan mahasiswa. Password dibuat acak sekali dan
   disimpan di `/root/campushub-akun.txt` (di luar folder web). Lihat lagi
   dengan `cat /root/campushub-akun.txt`.
3. Buka tab **PORTS**, cari port **80 (CampusHub)**, klik ikon globe untuk
   membukanya di browser.

## Membuka dari HP (untuk scan QR)

Port Codespaces bersifat **Private**: hanya bisa dibuka oleh akun GitHub-mu
yang sedang login. Pilih salah satu:

- Login GitHub di browser HP, lalu buka alamat port tadi, atau
- Klik kanan port 80 → **Port Visibility** → **Public**. Siapa pun yang tahu
  alamatnya bisa membuka aplikasi, jadi kembalikan ke **Private** setelah demo.

Lalu: panitia membuka sesi check-in di laptop (QR tampil di layar), mahasiswa
login di HP → **Check-in** → **Nyalakan kamera** → arahkan ke QR.

## Catatan

- Codespace berhenti sendiri setelah 30 menit tidak dipakai. Data tetap ada
  saat dijalankan lagi; hapus Codespace untuk mulai dari nol.
- Ini lingkungan demo, bukan hosting produksi. Untuk hosting permanen
  dibutuhkan server PHP + MySQL (GitHub Pages hanya untuk situs statis).
- Poster asli: taruh file di `scripts/showcase/posters/` lalu jalankan
  `php scripts/apply-posters.php` (lihat README di folder itu).
