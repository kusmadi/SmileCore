<?php $this->layout('auth.layout'); ?>

<?php $this->start('title'); ?>Profil saya<?php $this->stop(); ?>
<?php $this->start('subtitle'); ?>Ubah nama dan alamat email akun Anda.<?php $this->stop(); ?>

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

    <form method="post" action="<?= $this->e($this->route('account.profile.update')) ?>">
        <?= $this->raw($csrfField) ?>
        <label>Nama
            <input type="text" name="name" value="<?= $this->e($name) ?>" maxlength="120" autocomplete="name" required>
        </label>
        <label>Email
            <input type="email" name="email" value="<?= $this->e($email) ?>" maxlength="190" autocomplete="email" required>
        </label>
        <button type="submit">Simpan profil</button>
    </form>

    <div class="links">
        <a href="<?= $this->e($this->route('account.password.show')) ?>">Ubah password</a>
        <a href="<?= $this->e($this->route('sessions.index')) ?>">Perangkat</a>
        <a href="<?= $this->e($this->route('login-history.index')) ?>">Riwayat login</a>
    </div>
</div>
