<?php $this->layout('auth.layout'); ?>

<?php $this->start('title'); ?>Riwayat login<?php $this->stop(); ?>
<?php $this->start('subtitle'); ?>Percobaan login terbaru untuk akun ini (maksimal 50).<?php $this->stop(); ?>

<div class="card">
    <?php if ($history === []): ?>
        <p>Belum ada riwayat login.</p>
    <?php else: ?>
        <ul class="sessions">
            <?php foreach ($history as $entry): ?>
                <li>
                    <strong class="<?= $entry['success'] ? 'ok' : '' ?>"><?= $entry['success'] ? 'Berhasil' : 'Gagal' ?></strong>
                    — <?= $this->e($entry['created_at']) ?> UTC
                    <?php if (!empty($entry['ip'])): ?>
                        · <code><?= $this->e($entry['ip']) ?></code>
                    <?php endif; ?>
                    <?php if (!empty($entry['user_agent'])): ?>
                        <p class="meta"><span class="agent" title="<?= $this->e($entry['user_agent']) ?>"><?= $this->e($entry['user_agent']) ?></span></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <div class="links">
        <a href="<?= $this->e($this->route('account.profile.show')) ?>">Profil</a>
        <a href="<?= $this->e($this->route('account.password.show')) ?>">Ubah password</a>
        <a href="<?= $this->e($this->route('sessions.index')) ?>">Perangkat</a>
    </div>
</div>
