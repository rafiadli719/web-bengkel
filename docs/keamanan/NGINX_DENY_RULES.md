# Aturan nginx (fm1 / server nginx lain)

`.htaccess` tidak berlaku di nginx. Tambahkan di blok `server { }` situs ini:

```nginx
# berkas non-aplikasi
location ~ /\.(?!well-known) { deny all; return 404; }
location ~* ^/(composer\.(json|lock)|package(-lock)?\.json|Makefile|CLAUDE\.md|AGENTS\.md|skills-lock\.json)$ { return 404; }
location ~* \.(log|sql|md|mdb|sh|bak|env|vbs|rvf|db|lock|pem|key|crt)$ { return 404; }
location ~* /(stderr|db_env\.php)$ { return 404; }
location ~* _log\.txt$ { return 404; }
location ~* ^/(vendor|db|backups|scripts|docs|tests|tools|\.ai|audit|logs|uploads|file_upload/.*\.php)(/|$) { return 404; }
# jangan jalankan PHP di folder unggahan
location ~* ^/file_upload/.*\.php$ { return 404; }
# sembunyikan versi
server_tokens off;
fastcgi_hide_header X-Powered-By;
```

Setelah `nginx -t` dan reload, uji: `curl -I https://<host>/composer.json` harus 404.
Di `php.ini` produksi (jika bisa): `expose_php=Off`, `session.cookie_httponly=1`, `session.cookie_samesite=Lax`.
Origin tambahan untuk penjaga POST lintas-origin: env `FM_ALLOWED_ORIGINS` (host dipisah koma).
