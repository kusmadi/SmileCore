<?php $this->layout('auth.layout'); ?>

<?php $this->start('title'); ?>Daftar<?php $this->stop(); ?>
<?php $this->start('subtitle'); ?>Buat akun baru.<?php $this->stop(); ?>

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

    <form method="post" action="<?= $this->e($this->route('register.store')) ?>">
        <?= $this->raw($csrfField) ?>
        <label>Nama
            <input type="text" name="name" value="<?= $this->e((string) ($values['name'] ?? '')) ?>" maxlength="120" required>
        </label>
        <label>Email
            <input type="email" name="email" value="<?= $this->e((string) ($values['email'] ?? '')) ?>" autocomplete="username" required>
        </label>
        <label>Password
            <input type="password" name="password" autocomplete="new-password" required>
        </label>
        <label>Ulangi password
            <input type="password" name="password_confirmation" autocomplete="new-password" required>
        </label>
        <button type="submit">Daftar</button>
    </form>

    <div class="links">
        <a href="<?= $this->e($this->route('login')) ?>">Sudah punya akun? Masuk</a>
    </div>
</div>
