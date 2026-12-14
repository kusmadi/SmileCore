# ADR-0005 — Template engine PHP native dengan helper aman

- **Status:** Diterima
- **Tanggal:** 2026-11-28
- **Keputusan terkait:** D5, D4
- **Menggantikan:** —

## Konteks

Aplikasi SmileCore harus jalan di shared hosting tanpa build step: cukup unggah file, dan halaman tampil. Dua pilihan besarnya:

1. Template engine berkompilasi (Blade, Twig) — sintaks nyaman, tetapi menambah compiler, cache direktori, dan permukaan serangan baru (eval/compile), serta membuat debug stack trace berlapis.
2. PHP native dengan helper — nol dependency, nol build, trace langsung ke file view, tetapi rawan XSS bila developer lupa escape.

## Keputusan

1. View adalah file `.php` biasa di `resources/views/`, dirender oleh `SmileCore\View\Engine` dengan output buffering dan isolasi scope (hanya variabel yang diberikan yang tersedia).
2. **Escape adalah default di lapisan helper**: `$this->e($value)` untuk output; seluruh helper yang mencetak data (`$this->attr()`, `$this->json()`, `$this->url()`) meng-escape sesuai konteksnya. Dokumentasi mewajibkan `e()` untuk semua data dinamis.
3. Layout memakai `$this->layout('layout')` + section (`@section`/`@yield` setara) yang diimplementasikan tanpa compiler; komponen view (`$this->component('alert', [...])`) memakai file PHP + slot.
4. Direktif gaya Blade (`@if`, `@foreach`) **tidak** ditiru. Kontrol alur memakai PHP asli agar tidak ada bahasa kedua yang harus dipelajari/di-debug, dan agar tooling (PHPStan, IDE) tetap bekerja pada file view.
5. Sanitasi HTML kaya (dari editor/landing) memakai allowlist tag terpisah di `SmileCore\Security\HtmlSanitizer`, bukan `echo` mentah.
6. Tema (Aurora) menyediakan komponen; view aplikasi meng-import komponen tersebut — tidak ada copy-paste seluruh komponen.

## Konsekuensi

**Positif**

- Tanpa dependency dan tanpa compiler: view langsung jalan di hosting apa pun.
- Stack trace menunjuk baris view yang sebenarnya; PHPStan dapat menganalisis file view.
- Tidak ada direktori cache wajib untuk view (kompatibel dengan filesystem read-only parsial).

**Negatif / biaya**

- Sintaks lebih verbose daripada Blade; diterima demi transparansi.
- Escape bergantung pada kedisiplinan developer memakai helper. Mitigasi: contoh resmi selalu memakai `e()`, dan review checklist XSS wajib; fase 6 menambahkan test yang memindai view contoh untuk `echo $` mentah.
- Tidak ada fitur template inheritance otomatis seperti `@extends`; layout dipanggil eksplisit lewat `$this->layout()`.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| Blade (via `illuminate/view`) | Menarik komponen Laravel + compiler + cache; bertentangan dengan inti kecil |
| Twig | Compiler + cache + bahasa kedua; permukaan serangan sandbox lebih besar |
| `plates` | Bagus, tetapi tetap menambah dependency untuk hal yang bisa kita sediakan ~200 baris |
| Svelte-only di semua halaman | Memaksa build Node untuk halaman sederhana; melanggar target shared hosting |

## Rujukan

- `docs/architecture/blueprint.md` §6.5, §10, §13.1 (XSS)
- D5 di `docs/architecture/decisions.md`
