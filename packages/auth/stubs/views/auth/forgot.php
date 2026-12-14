<?php $this->layout('auth.layout'); ?>

<?php $this->start('title'); ?>Lupa Password<?php $this->stop(); ?>
<?php $this->start('subtitle'); ?>Masukkan email akun Anda.<?php $this->stop(); ?>

<div class="card">
    <?php if ($sent): ?>
        <p class="ok">Jika email terdaftar, tautan reset sudah dibuat. Periksa kotak masuk Anda.</p>
    <?php else: ?>
        <form method="post" action="<?= $this->e($this->route('password.email')) ?>">
            <?= $this->raw($csrfField) ?>
            <label>Email
                <input type="email" name="email" value="<?= $this->e($email) ?>" autocomplete="username" required autofocus>
            </label>
            <button type="submit">Kirim tautan reset</button>
        </form>
    <?php endif; ?>

    <div class="links">
        <a href="<?= $this->e($this->route('login')) ?>">Kembali ke login</a>
    </div>
</div>
