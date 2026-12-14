# ADR-0003 — FastRoute sebagai matcher, SmileCore sebagai lapisan routing

- **Status:** Diterima
- **Tanggal:** 2026-11-28
- **Keputusan terkait:** D6
- **Menggantikan:** —

## Konteks

Router adalah komponen yang paling sering disentuh aplikasi dan paling mudah salah: urutan route, parameter opsional, konflik static vs dinamis, 405 vs 404, dan performa pada ratusan route. Menulis matcher sendiri berarti mengulang belasan edge case dan menambah permukaan bug di jalur kritis setiap request.

Sebaliknya, framework routing penuh (Symfony Routing, Laravel Router) membawa lapisan yang tidak kita butuhkan (loader XML/YAML, compiler dumper, konfigurasi kompleks) dan menambah ketergantungan besar.

## Keputusan

1. **`nikic/fast-route` ^1.3 (BSD-3-Clause)** dipakai murni sebagai *matcher/dispatcher*: input method + path, output handler + variabel.
2. Semua konsep tingkat aplikasi adalah milik SmileCore di namespace `SmileCore\Routing`:
   - `Router` (registrasi, grup, prefix, name, domain opsional),
   - `Route` (immutable value object: method, path, handler, middleware, name, where),
   - `RouteGroup` (prefix/nama/middleware warisan),
   - `UrlGenerator` (named route → URL, parameter binding, signed URL),
   - `Dispatcher` (matcher FastRoute + resolusi middleware + `405 Allow` header).
3. Controller di-resolve lewat container (PSR-11), bukan `new` langsung, dan argumen metode di-resolve oleh `ArgumentResolver` (route param, request, typed service).
4. Middleware mengikuti PSR-15; urutan eksekusi bersarang (global → grup → route) dan dapat di-introspeksi lewat `smile route:list --json`.
5. Caching route (fase 6) menyimpan hasil kompilasi FastRoute + metadata middleware, bukan menyalin logika matcher.

## Konsekuensi

**Positif**

- Matcher teruji luas dan cepat; kita fokus pada API developer yang nyaman.
- Lisensi BSD-3-Clause kompatibel dengan inti MIT.
- `route:list` dan cache route dapat dibangun di atas struktur data kita sendiri.

**Negatif / biaya**

- FastRoute tidak mendukung regex path kompleks di luar `{param:regex}`; kebutuhan lanjutan ditangani di lapisan kita (mis. constraint per-route).
- Menambah satu dependency inti (dari 8 menjadi 8, sudah termasuk dalam daftar disetujui).
- Bila FastRoute berhenti dipelihara, penggantian terisolasi di `Dispatcher` — API publik `Router`/`Route` tidak berubah.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| Router buatan sendiri | Waktu & risiko edge case tinggi tanpa manfaat nyata |
| `symfony/routing` | Fitur berlebih, dependency lebih besar, kurva konfigurasi |
| `league/route` | Terikat pada PSR-7/PSR-15 dengan middleware dispatcher sendiri; duplikasi dengan pipeline kita |

## Rujukan

- `docs/architecture/blueprint.md` §2.2, §6.1, §7
- D6 di `docs/architecture/decisions.md`
