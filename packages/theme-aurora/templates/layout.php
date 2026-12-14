<?php

declare(strict_types=1);

/**
 * Aurora shell untuk aplikasi server-rendered (tanpa Node).
 *
 * Variabel yang dipakai:
 * - $title   (string)  judul halaman; dipakai di <title> dan topbar
 * - $brand   (string)  nama aplikasi di sidebar
 * - $nav     (list<array{label: string, href: string, active?: bool}>)
 * - $content (string)  HTML konten yang sudah dirender
 * - $user    (?array{name?: string})  opsional, tampil di topbar
 * - $assetBase (string) path aset Aurora, default /assets/aurora
 * - $footer  (?string) teks footer, opsional
 * - $lang    (string)  kode bahasa <html>, default "id"
 *
 * Di bawah 64rem sidebar disembunyikan; tombol menu di topbar membukanya sebagai
 * drawer. Skrip kecil di akhir halaman memakai nonce CSP karena itu inline.
 *
 * Semua nilai di-escape di sini; $content dianggap HTML yang sudah aman.
 */
$esc = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$assetBase = rtrim((string) ($assetBase ?? '/assets/aurora'), '/');
$brand = (string) ($brand ?? 'SmileCore');
$title = (string) ($title ?? $brand);
$nav = is_array($nav ?? null) ? $nav : [];
$user = is_array($user ?? null) ? $user : null;
$content = (string) ($content ?? '');
$footer = (string) ($footer ?? '');
$lang = (string) ($lang ?? 'id');

if (preg_match('/^[a-z]{2,3}(?:-[A-Za-z0-9]{2,8})*$/', $lang) !== 1) {
    $lang = 'id';
}

$nonce = function_exists('csp_nonce') ? (string) csp_nonce() : '';
?>

<!doctype html>
<html lang="<?= $esc($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $esc($title) ?> — <?= $esc($brand) ?></title>
    <link rel="stylesheet" href="<?= $esc($assetBase) ?>/aurora.css">
</head>
<body class="sc-app">
<div class="sc-shell" data-sc-nav>
    <aside class="sc-sidebar" id="sc-sidebar">
        <a class="sc-sidebar__brand" href="/">
            <span class="sc-sidebar__logo" aria-hidden="true"><?= $esc(mb_substr($brand, 0, 1)) ?></span>
            <span><?= $esc($brand) ?></span>
        </a>
        <button type="button" class="sc-sidebar__close" data-sc-nav-dismiss
                aria-label="Tutup menu navigasi">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M18 6 6 18M6 6l12 12"/>
            </svg>
        </button>
        <nav class="sc-sidebar__nav" aria-label="Navigasi utama">
            <?php foreach ($nav as $item): ?>
                <?php
                if (!is_array($item)) {
                    continue;
                }

                $active = (bool) ($item['active'] ?? false);
                ?>
                <a class="sc-nav-link<?= $active ? ' sc-nav-link--active' : '' ?>"
                   href="<?= $esc($item['href'] ?? '/') ?>"
                   <?= $active ? 'aria-current="page"' : '' ?>><?= $esc($item['label'] ?? '') ?></a>
            <?php endforeach; ?>
        </nav>
    </aside>
    <div class="sc-shell__content">
        <header class="sc-topbar">
            <div class="sc-topbar__left">
                <button type="button" class="sc-topbar__icon-btn sc-topbar__menu"
                        data-sc-nav-open aria-controls="sc-sidebar" aria-expanded="false"
                        aria-label="Buka menu navigasi">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <line x1="3" y1="12" x2="21" y2="12"/>
                        <line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
                <span class="sc-topbar__title"><?= $esc($title) ?></span>
            </div>
            <div class="sc-topbar__right">
                <?php if ($user !== null): ?>
                    <span class="sc-badge"><?= $esc($user['name'] ?? 'Pengguna') ?></span>
                <?php endif; ?>
            </div>
        </header>
        <main class="sc-main" id="konten">
            <div class="sc-page"><?= $content ?></div>
        </main>
    </div>
    <button type="button" class="sc-shell__backdrop" data-sc-nav-close
            aria-label="Tutup menu navigasi"></button>
</div>
<?php if ($footer !== ''): ?>
    <footer class="sc-footer"><?= $esc($footer) ?></footer>
<?php endif; ?>
<script<?= $nonce !== '' ? ' nonce="' . $esc($nonce) . '"' : '' ?>>
(() => {
    const shell = document.querySelector('[data-sc-nav]');
    const button = shell && shell.querySelector('[data-sc-nav-open]');
    const backdrop = shell && shell.querySelector('[data-sc-nav-close]');
    const dismiss = shell && shell.querySelector('[data-sc-nav-dismiss]');

    if (!shell || !button) {
        return;
    }

    const setOpen = (open) => {
        shell.classList.toggle('sc-shell--nav-open', open);
        backdrop && backdrop.classList.toggle('sc-shell__backdrop--open', open);
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    button.addEventListener('click', () => setOpen(!shell.classList.contains('sc-shell--nav-open')));
    backdrop && backdrop.addEventListener('click', () => setOpen(false));
    dismiss && dismiss.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });
})();
</script>
</body>
</html>
