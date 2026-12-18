<?php $this->layout('auth.layout'); ?>

<?php $this->start('title'); ?>Ubah password<?php $this->stop(); ?>
<?php $this->start('subtitle'); ?>Masukkan password saat ini, lalu password baru.<?php $this->stop(); ?>

<div class="card">
    <?php if (!empty($notice)): ?>
        <div class="notice"><?= $this->e($notice) ?></div>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div class="errors">
            <ul>
                <?php foreach ($errors as $message): ?>
                    <li><?= $this->e($message) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= $this->e($this->route('account.password.update')) ?>">
        <?= $this->raw($csrfField) ?>
        <label>Password saat ini
            <input type="password" name="current_password" autocomplete="current-password" required>
        </label>
        <label>Password baru
            <input type="password" name="password" autocomplete="new-password" required>
        </label>
        <label>Konfirmasi password baru
            <input type="password" name="password_confirmation" autocomplete="new-password" required>
        </label>
        <button type="submit">Simpan password</button>
    </form>

    <div class="links">
        <a href="<?= $this->e($this->route('account.profile.show')) ?>">Profil</a>
        <a href="<?= $this->e($this->route('sessions.index')) ?>">Perangkat</a>
        <a href="<?= $this->e($this->route('login-history.index')) ?>">Riwayat login</a>
    </div>
</div>
