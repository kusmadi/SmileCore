<?php $this->layout('auth.layout'); ?>

<?php $this->start('title'); ?>Verifikasi dua langkah<?php $this->stop(); ?>
<?php $this->start('subtitle'); ?>Masukkan kode dari aplikasi autentikator Anda.<?php $this->stop(); ?>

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

    <form method="post" action="<?= $this->e($this->route('two-factor.challenge.store')) ?>">
        <?= $this->raw($csrfField) ?>
        <label>Kode 6 digit
            <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" autofocus>
        </label>
        <button type="submit">Verifikasi</button>
    </form>

    <form method="post" action="<?= $this->e($this->route('two-factor.challenge.store')) ?>" class="resend">
        <?= $this->raw($csrfField) ?>
        <label>Atau kode pemulihan
            <input type="text" name="recovery_code" autocomplete="off" spellcheck="false" placeholder="XXXXX-XXXXX">
        </label>
        <button type="submit" class="secondary">Pakai kode pemulihan</button>
    </form>

    <div class="links">
        <a href="<?= $this->e($this->route('login')) ?>">Kembali ke halaman masuk</a>
    </div>
</div>
