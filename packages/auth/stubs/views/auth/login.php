<?php $this->layout('auth.layout'); ?>

<?php $this->start('title'); ?>Masuk<?php $this->stop(); ?>
<?php $this->start('subtitle'); ?>Gunakan akun yang sudah terdaftar.<?php $this->stop(); ?>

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

    <form method="post" action="<?= $this->e($this->route('login')) ?>">
        <?= $this->raw($csrfField) ?>
        <label>Email
            <input type="email" name="email" value="<?= $this->e($email) ?>" autocomplete="username" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <?php if (!empty($rememberEnabled)): ?>
            <label class="checkbox">
                <input type="checkbox" name="remember" value="1">
                Ingat saya di perangkat ini
            </label>
        <?php endif; ?>
        <button type="submit">Masuk</button>
    </form>

    <?php if (!empty($verificationEnabled)): ?>
        <form method="post" action="<?= $this->e($this->route('verification.send')) ?>" class="resend">
            <?= $this->raw($csrfField) ?>
            <input type="hidden" name="email" value="<?= $this->e($email) ?>">
            <button type="submit" class="secondary">Kirim ulang email verifikasi</button>
        </form>
    <?php endif; ?>

    <div class="links">
        <a href="<?= $this->e($this->route('password.request')) ?>">Lupa password?</a>
        <a href="<?= $this->e($this->route('register')) ?>">Daftar</a>
    </div>
</div>
