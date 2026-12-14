<?php $this->layout('layouts.app'); ?>

<?php $this->start('title'); ?>Beranda<?php $this->stop(); ?>

<h1 class="sc-page__title">Data Siswa</h1>
<p class="sc-page__subtitle">
    Contoh aplikasi CRUD SmileCore dengan tema Aurora: daftar yang bisa dicari, difilter, dan
    dipaginasi, plus REST API — semuanya dari satu definisi schema.
</p>

<?php if (is_array($stats ?? null)): ?>
    <div class="sc-stat-grid">
        <div class="sc-card">
            <div class="sc-stat">
                <span class="sc-stat__label">Total siswa</span>
                <span class="sc-stat__value"><?= $this->e($stats['total']) ?></span>
                <span class="sc-stat__meta">seluruh data</span>
            </div>
        </div>
        <div class="sc-card">
            <div class="sc-stat">
                <span class="sc-stat__label">Aktif</span>
                <span class="sc-stat__value"><?= $this->e($stats['active']) ?></span>
                <span class="sc-stat__meta">status active</span>
            </div>
        </div>
        <div class="sc-card">
            <div class="sc-stat">
                <span class="sc-stat__label">Lulus</span>
                <span class="sc-stat__value"><?= $this->e($stats['graduated']) ?></span>
                <span class="sc-stat__meta">status graduated</span>
            </div>
        </div>
        <div class="sc-card">
            <div class="sc-stat">
                <span class="sc-stat__label">Kelas</span>
                <span class="sc-stat__value"><?= $this->e($stats['classes']) ?></span>
                <span class="sc-stat__meta">kelas berbeda</span>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="sc-alert sc-alert--warning" role="alert">
        <div>
            <p class="sc-alert__title">Database belum siap</p>
            <p class="sc-alert__body">Jalankan <code>php smile migrate</code> lalu <code>php smile db:seed</code>.</p>
        </div>
    </div>
<?php endif; ?>

<div class="sc-page__actions">
    <a class="sc-btn sc-btn--primary" href="<?= $this->e($this->route('students.index')) ?>">Buka Data Siswa</a>
    <a class="sc-btn sc-btn--ghost" href="/api/v1/students">JSON API</a>
</div>

<div class="sc-card">
    <h2 class="sc-card__title">Dibuat dengan generator</h2>
    <p class="sc-card__description">
        Model, migration, service, controller, view, dan API di aplikasi ini dihasilkan
        <code>php smile bake crud Student --api</code> dari schema
        <code>database/schema/students.php</code>. Field cukup didefinisikan sekali.
    </p>
    <p class="sc-card__description">SmileCore <?= $this->e($version) ?> · PHP <?= $this->e($php) ?></p>
</div>
