<?php $this->layout('layouts.app'); ?>

<?php $this->start('title'); ?>Detail Siswa<?php $this->stop(); ?>

<div class="sc-page__header">
    <h1 class="sc-page__title">Detail Siswa</h1>
    <div class="sc-page__actions">
        <a class="sc-btn sc-btn--primary" href="<?= $this->e($this->route('students.edit', ['id' => $row['id']])) ?>">Ubah</a>
        <a class="sc-btn sc-btn--ghost" href="<?= $this->e($this->route('students.index')) ?>">Kembali ke daftar</a>
    </div>
</div>

<div class="sc-table-wrap">
    <table class="sc-table">
        <tbody>
            <tr><th scope="row">ID</th><td><?= $this->e($row['id'] ?? '') ?></td></tr>
            <tr><th scope="row">NIS</th><td><?= $this->e($row['nis'] ?? '') ?></td></tr>
            <tr><th scope="row">Nama</th><td><?= $this->e($row['name'] ?? '') ?></td></tr>
            <tr><th scope="row">Jenis Kelamin</th><td><?= $this->e($row['gender'] ?? '') ?></td></tr>
            <tr><th scope="row">Kelas</th><td><?= $this->e($row['class_room'] ?? '') ?></td></tr>
            <tr><th scope="row">Tanggal Lahir</th><td><?= $this->e(substr((string) ($row['birth_date'] ?? ''), 0, 10)) ?></td></tr>
            <tr><th scope="row">Telepon</th><td><?= $this->e($row['phone'] ?? '') ?></td></tr>
            <tr><th scope="row">Alamat</th><td><?= $this->e($row['address'] ?? '') ?></td></tr>
            <tr><th scope="row">Status</th><td><?= $this->e($row['status'] ?? '') ?></td></tr>
        </tbody>
    </table>
</div>

<form method="post" action="<?= $this->e($this->route('students.destroy', ['id' => $row['id']])) ?>">
    <?= $this->raw($csrfField) ?>
    <button class="sc-btn sc-btn--danger sc-btn--sm" type="submit">Hapus Siswa</button>
</form>
