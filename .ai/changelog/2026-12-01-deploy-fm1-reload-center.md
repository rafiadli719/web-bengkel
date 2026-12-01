# 2026-12-01: deploy fm1 ke ca5e683 dan muat ulang data dari fitmotor_center terbaru

## Changed
- fm1: kode `ca5e683` (fast-forward lewat git bundle). Backup `~/backups/pre-deploy-20261201-fitmotor_dbbengkel.sql.gz`.
- Nginx fm1: tolak PHP di `file_upload|uploads|media` dan akses ke `backups|db|docs|scripts|tests|tools|archive|logs|.git|.ai|.claude`.
  Backup konfigurasi `/root/default.bak-20261201`. Uji dari 127.0.0.1: semua 403, login tetap 200.
- Data: dump `fitmotor_center` dari VPS (read-only, 81 tabel) dimuat ke `fitmotor_center_20261201` di fm1 (salinan lama `fitmotor_center` tidak disentuh).
  Reload 5 cabang (tag `1201`, tabel backup `bak_cr1201_*`), lalu statistik pelanggan 4 cabang.

## Hasil verify
- Semua COCOK, kecuali PESALAKAN: pembelian -1 baris dan PO -3 baris. Nomornya bentrok dengan baris input web asli, sengaja dilewati.
- `audit_no_service --monitor` STATUS: OK. Kode cabang lama PSL/PCL/CDT/TRM di `tblservice`: 0.
- Servis per cabang: PESALAKAN 50.450, PACUL 41.502, CIKDITIRO 16.629, TRAYEMAN 3.010, PST 2.

## Temuan
- ngrok sempat hidup lagi di port 8080 (dijalankan di luar systemd; service sudah `disabled`). Dimatikan dua kali. Nginx mengizinkan 127.0.0.1, sehingga tunnel ngrok melewati allow-list jaringan.
- fm1 sempat melapor `Read-only file system` lalu reboot sendiri; sesudahnya normal.

## Belum
- Push ke GitHub (token ditolak). Uji klik dengan login di fm1. Produksi shared hosting. Akun TEST/e2e belum dinonaktifkan.
