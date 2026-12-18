<?php $this->layout('auth.layout'); ?>

<?php $this->start('title'); ?>Perangkat yang masuk<?php $this->stop(); ?>
<?php $this->start('subtitle'); ?>Cabut akses perangkat yang tidak Anda kenali.<?php $this->stop(); ?>

<div class="card">
    <?php if (!empty($notice)): ?>
        <div class="notice"><?= $this->e($notice) ?></div>
    <?php endif; ?>

    <?php if ($sessions === []): ?>
        <p>Tidak ada sesi aktif.</p>
    <?php else: ?>
        <ul class="sessions">
            <?php foreach ($sessions as $item): ?>
                <li>
                    <div>
                        <strong><?= $item['current'] ? 'Perangkat ini' : 'Perangkat lain' ?></strong>
                        <?php if (!empty($item['ip'])): ?>
                            — <code><?= $this->e($item['ip']) ?></code>
                        <?php endif; ?>
                        <p class="meta">
                            Masuk <?= $this->e($item['created_at']) ?><?php if (!empty($item['user_agent'])): ?>
                                · <span class="agent" title="<?= $this->e($item['user_agent']) ?>"><?= $this->e($item['user_agent']) ?></span><?php endif; ?>
                        </p>
                    </div>
                    <?php if (!$item['current']): ?>
                        <form method="post" action="<?= $this->e($this->route('sessions.revoke')) ?>">
                            <?= $this->raw($csrfField) ?>
                            <input type="hidden" name="id" value="<?= $this->e((string) $item['id']) ?>">
                            <button type="submit" class="secondary">Keluarkan</button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if (count($sessions) > 1): ?>
            <form method="post" action="<?= $this->e($this->route('sessions.revoke-others')) ?>" class="resend">
                <?= $this->raw($csrfField) ?>
                <button type="submit" class="secondary">Keluarkan semua perangkat lain</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>

    <div class="links">
        <a href="<?= $this->e($this->route('account.profile.show')) ?>">Profil</a>
        <a href="<?= $this->e($this->route('account.password.show')) ?>">Ubah password</a>
        <a href="<?= $this->e($this->route('login-history.index')) ?>">Riwayat login</a>
    </div>
</div>
