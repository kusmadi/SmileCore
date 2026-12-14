<?php $this->layout('layouts.app'); ?>

<?php $this->start('title'); ?>Data Siswa<?php $this->stop(); ?>

<div class="sc-page__header">
    <h1 class="sc-page__title">Data Siswa</h1>
    <div class="sc-page__actions">
        <a class="sc-btn sc-btn--primary" href="<?= $this->e($this->route('students.create')) ?>">Tambah Siswa</a>
    </div>
</div>

<form class="sc-card" method="get" action="<?= $this->e($this->route('students.index')) ?>">
    <div class="sc-field">
        <label class="sc-field__label" for="q">Cari NIS</label>
        <input class="sc-input" id="q" type="search" name="q"
               value="<?= $this->e($search) ?>" placeholder="Contoh: 2024001">
    </div>
    <div class="sc-field">
        <label class="sc-field__label" for="gender">Jenis kelamin</label>
        <select class="sc-select" id="gender" name="gender">
            <option value="">Semua</option>
            <option value="L"<?= (string) ($filters['gender'] ?? '') === 'L' ? ' selected' : '' ?>>L</option>
            <option value="P"<?= (string) ($filters['gender'] ?? '') === 'P' ? ' selected' : '' ?>>P</option>
        </select>
    </div>
    <div class="sc-field">
        <label class="sc-field__label" for="status">Status</label>
        <select class="sc-select" id="status" name="status">
            <option value="">Semua</option>
            <option value="active"<?= (string) ($filters['status'] ?? '') === 'active' ? ' selected' : '' ?>>active</option>
            <option value="inactive"<?= (string) ($filters['status'] ?? '') === 'inactive' ? ' selected' : '' ?>>inactive</option>
            <option value="graduated"<?= (string) ($filters['status'] ?? '') === 'graduated' ? ' selected' : '' ?>>graduated</option>
        </select>
    </div>
    <input type="hidden" name="sort" value="<?= $this->e((string) ($filters['sort'] ?? 'id')) ?>">
    <input type="hidden" name="dir" value="<?= $this->e((string) ($filters['dir'] ?? 'desc')) ?>">
    <div>
        <button class="sc-btn sc-btn--primary" type="submit">Terapkan</button>
    </div>
</form>

<?php if ($page->items() === []): ?>
    <div class="sc-empty">
        <p class="sc-empty__title">Belum ada data.</p>
        <p class="sc-empty__description">Tambahkan siswa pertama untuk melihat daftar di sini.</p>
    </div>
<?php else: ?>
    <div class="sc-table-wrap">
        <table class="sc-table sc-table--wide">
            <caption class="sc-visually-hidden">Daftar siswa</caption>
            <thead>
            <tr>
                <th scope="col">ID</th>
                <th scope="col">NIS</th>
                <th scope="col">Nama</th>
                <th scope="col">L/P</th>
                <th scope="col">Kelas</th>
                <th scope="col">Tanggal Lahir</th>
                <th scope="col">Telepon</th>
                <th scope="col" class="sc-table__wrap">Alamat</th>
                <th scope="col">Status</th>
                <th scope="col">Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($page->items() as $item): $row = $item->toArray(); ?>
                <tr>
                    <td><?= $this->e($row['id'] ?? '') ?></td>
                    <td><?= $this->e($row['nis'] ?? '') ?></td>
                    <td><?= $this->e($row['name'] ?? '') ?></td>
                    <td><?= $this->e($row['gender'] ?? '') ?></td>
                    <td><?= $this->e($row['class_room'] ?? '') ?></td>
                    <td><?= $this->e(substr((string) ($row['birth_date'] ?? ''), 0, 10)) ?></td>
                    <td><?= $this->e($row['phone'] ?? '') ?></td>
                    <td class="sc-table__wrap"><?= $this->e($row['address'] ?? '') ?></td>
                    <td><?= $this->e($row['status'] ?? '') ?></td>
                    <td>
                        <div class="sc-table__actions">
                            <a class="sc-btn sc-btn--ghost sc-btn--sm"
                               href="<?= $this->e($this->route('students.show', ['id' => $row['id']])) ?>">Lihat</a>
                            <a class="sc-btn sc-btn--ghost sc-btn--sm"
                               href="<?= $this->e($this->route('students.edit', ['id' => $row['id']])) ?>">Ubah</a>
                            <form method="post"
                                  action="<?= $this->e($this->route('students.destroy', ['id' => $row['id']])) ?>">
                                <?= $this->raw($csrfField) ?>
                                <button class="sc-btn sc-btn--ghost sc-btn--sm" type="submit">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p class="sc-page__subtitle">
        Menampilkan <?= $this->e($page->from()) ?>–<?= $this->e($page->to()) ?>
        dari <?= $this->e($page->total()) ?> baris.
    </p>

    <?php if ($page->hasPages()): $query = $filters; unset($query['page']); ?>
        <nav class="sc-pagination" aria-label="Navigasi halaman">
            <?php if ($page->hasPrevious()): ?>
                <a class="sc-btn sc-btn--outline sc-btn--sm"
                   href="?<?= $this->e(http_build_query($query + ['page' => $page->previousPage()])) ?>">Sebelumnya</a>
            <?php endif; ?>
            <span class="sc-pagination__page" aria-current="page">
                <?= $this->e($page->currentPage()) ?> / <?= $this->e($page->lastPage()) ?>
            </span>
            <?php if ($page->hasNext()): ?>
                <a class="sc-btn sc-btn--outline sc-btn--sm"
                   href="?<?= $this->e(http_build_query($query + ['page' => $page->nextPage()])) ?>">Berikutnya</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
