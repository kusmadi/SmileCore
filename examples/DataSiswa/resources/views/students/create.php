<?php $this->layout('layouts.app'); ?>

<?php $this->start('title'); ?>Tambah Siswa<?php $this->stop(); ?>

<div class="sc-page__header">
    <h1 class="sc-page__title">Tambah Siswa</h1>
</div>

<?= $this->raw($this->component('students._form', [
    'row' => [],
    'errors' => $errors ?? [],
    'action' => $action,
    'csrfField' => $csrfField,
    'submitLabel' => $submitLabel ?? 'Simpan',
])) ?>

<p>
    <a class="sc-btn sc-btn--ghost sc-btn--sm" href="<?= $this->e($this->route('students.index')) ?>">Kembali ke daftar</a>
</p>
