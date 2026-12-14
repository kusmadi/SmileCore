<?php

declare(strict_types=1);

/**
 * Halaman masuk (login) dengan Aurora, untuk aplikasi server-rendered.
 *
 * Variabel yang dipakai:
 * - $title     (string)  judul halaman, default "Masuk"
 * - $action    (string)  URL form
 * - $email     (string)  nilai awal email
 * - $csrf      (?string) token CSRF; bila null tidak ada field tersembunyi
 * - $errors    (list<string>) pesan galat
 * - $assetBase (string)  path aset Aurora
 */
$esc = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$assetBase = rtrim((string) ($assetBase ?? '/assets/aurora'), '/');
$title = (string) ($title ?? 'Masuk');
$action = (string) ($action ?? '/login');
$email = (string) ($email ?? '');
$csrf = $csrf ?? null;
$errors = is_array($errors ?? null) ? $errors : [];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $esc($title) ?></title>
    <link rel="stylesheet" href="<?= $esc($assetBase) ?>/aurora.css">
</head>
<body class="sc-app">
<main class="sc-page" id="konten" style="max-width: 24rem; margin: 4rem auto;">
    <h1 class="sc-page__title" style="margin-bottom: 1.5rem;"><?= $esc($title) ?></h1>

    <?php if ($errors !== []): ?>
        <div class="sc-alert sc-alert--danger" role="alert" style="margin-bottom: 1rem;">
            <div>
                <p class="sc-alert__title">Tidak dapat masuk</p>
                <ul class="sc-alert__body">
                    <?php foreach ($errors as $error): ?>
                        <li><?= $esc($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <form class="sc-card" method="post" action="<?= $esc($action) ?>">
        <?php if (is_string($csrf) && $csrf !== ''): ?>
            <input type="hidden" name="_token" value="<?= $esc($csrf) ?>">
        <?php endif; ?>

        <div class="sc-field">
            <label class="sc-field__label" for="email">Email</label>
            <input class="sc-input" id="email" type="email" name="email" value="<?= $esc($email) ?>"
                   autocomplete="username" required
                   <?= $errors !== [] ? 'aria-invalid="true"' : '' ?>>
        </div>

        <div class="sc-field">
            <label class="sc-field__label" for="password">Password</label>
            <input class="sc-input" id="password" type="password" name="password"
                   autocomplete="current-password" required>
        </div>

        <button class="sc-btn sc-btn--primary" type="submit">Masuk</button>
    </form>
</main>
</body>
</html>
