<?php $this->layout('layouts.app'); ?>

<?php $this->start('title'); ?>Buku Tamu<?php $this->stop(); ?>

<h1>Buku Tamu</h1>

<?php if ($errors !== []): ?>
    <div class="card">
        <ul class="errors">
            <?php foreach ($errors as $message): ?>
                <li><?= $this->e($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form class="card" method="post" action="<?= $this->e($this->route('guestbook.store')) ?>">
    <?= $this->raw($csrfField) ?>
    <label>
        Nama
        <input type="text" name="name" value="<?= $this->e($old['name'] ?? '') ?>" maxlength="80" required>
    </label>
    <label>
        Pesan
        <textarea name="message" maxlength="500" required><?= $this->e($old['message'] ?? '') ?></textarea>
    </label>
    <button type="submit">Kirim</button>
</form>

<div class="card">
    <h2>Entri (<?= $this->e(count($entries)) ?>)</h2>

    <?php if ($entries === []): ?>
        <p class="meta">Belum ada entri. Jadilah yang pertama.</p>
    <?php else: ?>
        <ul class="entries">
            <?php foreach ($entries as $entry): ?>
                <li>
                    <strong><?= $this->e($entry['name']) ?></strong>
                    <span class="meta">· <?= $this->e($entry['created_at']) ?></span>
                    <p><?= $this->e($entry['message']) ?></p>
                    <form class="inline" method="post" action="<?= $this->e($this->route('guestbook.destroy', ['id' => $entry['id']])) ?>">
                        <?= $this->raw($csrfField) ?>
                        <button class="link-button" type="submit">Hapus</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<p class="meta">Session: <?= $this->e($sessionId) ?></p>
