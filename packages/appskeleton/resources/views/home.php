<?php $this->layout('layouts.app'); ?>

<?php $this->start('title'); ?>Beranda<?php $this->stop(); ?>

<h1>SmileCore <?= $this->e($version) ?> berjalan</h1>

<div class="card">
    <p>
        Aplikasi ini memakai kernel, router, middleware, session, CSRF, dan view engine
        SmileCore — semuanya PHP native, tanpa Node.js dan tanpa build step di server.
    </p>
    <p class="meta">PHP <?= $this->e($php) ?></p>
</div>

<div class="card">
    <h2>Contoh CRUD</h2>
    <p>
        <a href="<?= $this->e($this->route('guestbook.index')) ?>">Buku Tamu</a> —
        daftar, tambah, dan hapus data lewat form HTML biasa dengan proteksi CSRF.
        Data tersimpan di MySQL/MariaDB lewat model <code>GuestbookEntry</code>.
    </p>
</div>

<div class="card">
    <h2>Langkah berikutnya</h2>
    <p class="meta">
        Migration, seeder, Bake, Auth &amp; RBAC, Aurora UI, panel admin, Landing Studio,
        REST API, dan queue tersedia lewat CLI. Mulai dari
        <code>php smile help</code>, lalu baca <code>docs/learning/</code> di repositori.
    </p>
</div>
