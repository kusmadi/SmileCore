# Browser tests (E2E)

Playwright menjalankan panel admin dan API hasil generator di aplikasi sementara.

```bash
composer install
cd tests/e2e
npm install
npx playwright install chromium   # sekali per mesin
npm test
```

`server.sh` membangun fixture lewat `setup.php`, lalu menjalankan
`php -S 127.0.0.1:8123` (loopback saja). Fixture:

- disalin dari `packages/appskeleton` ke `tests/e2e/.work/app` (diabaikan git);
- memakai database khusus `smilecore_e2e` yang **dihapus dan dibuat ulang** setiap kali;
  `setup.php` menolak nama database yang tidak berakhiran `_e2e`;
- menjalankan `auth:install`, `make:admin`, `bake crud Student --ui`, `migrate`, role/permission,
  dan membuat user `e2e@example.test` / `e2e-password-123`;
- membangun aset admin (`npm install && npm run build`) sebelum server siap.

Tidak ada data produksi yang dibaca atau ditulis. Port dapat diganti dengan `E2E_PORT`;
kredensial database memakai `E2E_DB_HOST`, `E2E_DB_PORT`, `E2E_DB_DATABASE`,
`E2E_DB_USERNAME`, `E2E_DB_PASSWORD` (default `root` tanpa password, database
`smilecore_e2e`).

Cakupan: redirect tamu ke login, login sesi, navigasi hash tanpa reload, create + edit +
delete lewat UI, validasi 422 per kolom, 401 API tanpa sesi, serta daftar/validasi/buat/hapus
lewat `/admin/api/*` dan API publik `/api/v1`. Trace dan screenshot disimpan saat gagal
(`test-results/`, `playwright-report/`).

CI menjalankan suite ini di `.github/workflows/ci.yml` dengan MySQL service.
