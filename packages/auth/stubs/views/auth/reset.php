<?php $this->layout('auth.layout'); ?>

<?php $this->start('title'); ?>Reset Password<?php $this->stop(); ?>
<?php $this->start('subtitle'); ?>Pilih password baru minimal 10 karakter.<?php $this->stop(); ?>

<div class="card">
    <?php if ($errors !== []): ?>
        <div class="errors">
            <ul>
                <?php foreach ($errors as $message): ?>
                    <li><?= $this->e($message) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= $this->e($this->route('password.update')) ?>">
        <?= $this->raw($csrfField) ?>
        <input type="hidden" name="token" value="<?= $this->e($token) ?>">
        <label>Email
            <input type="email" name="email" value="<?= $this->e($email) ?>" autocomplete="username" required>
        </label>
        <label>Password baru
            <input type="password" name="password" autocomplete="new-password" required>
        </label>
        <label>Ulangi password baru
            <input type="password" name="password_confirmation" autocomplete="new-password" required>
        </label>
        <button type="submit">Simpan password baru</button>
    </form>

    <div class="links">
        <a href="<?= $this->e($this->route('login')) ?>">Kembali ke login</a>
    </div>
</div>
