<?php

declare(strict_types=1);

/**
 * Tabel data Aurora untuk aplikasi server-rendered.
 *
 * Variabel yang dipakai:
 * - $caption  (string)  keterangan tabel, dibaca pembaca layar
 * - $columns  (list<string>) judul kolom
 * - $rows     (list<list<string>>) isi baris, urutannya sama dengan $columns
 * - $empty    (string)  pesan saat tidak ada baris
 *
 * Semua nilai di-escape; jangan kirim HTML mentah lewat template ini.
 */
$esc = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$caption = (string) ($caption ?? '');
$columns = array_values(is_array($columns ?? null) ? $columns : []);
$rows = is_array($rows ?? null) ? $rows : [];
$empty = (string) ($empty ?? 'Belum ada data.');
?>
<?php if ($rows === []): ?>
    <div class="sc-empty">
        <p class="sc-empty__title"><?= $esc($empty) ?></p>
    </div>
<?php else: ?>
    <div class="sc-table-wrap">
        <table class="sc-table">
            <?php if ($caption !== ''): ?>
                <caption><?= $esc($caption) ?></caption>
            <?php endif; ?>
            <thead>
            <tr>
                <?php foreach ($columns as $column): ?>
                    <th scope="col"><?= $esc($column) ?></th>
                <?php endforeach; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <?php $cells = array_values(is_array($row) ? $row : []); ?>
                <tr>
                    <?php foreach (array_keys($columns) as $index): ?>
                        <td><?= $esc($cells[$index] ?? '') ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
