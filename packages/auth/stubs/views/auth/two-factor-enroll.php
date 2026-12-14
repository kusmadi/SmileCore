<?php $this->layout('auth.layout'); ?>

<?php $this->start('title'); ?>Verifikasi dua langkah<?php $this->stop(); ?>
<?php $this->start('subtitle'); ?>Akun Anda memakai role sistem, jadi verifikasi dua langkah wajib dipakai.<?php $this->stop(); ?>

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

    <?php if (!empty($recoveryCodes)): ?>
        <p>Kode pemulihan (masing-masing hanya bisa dipakai sekali):</p>
        <ul class="recovery-codes">
            <?php foreach ($recoveryCodes as $recoveryCode): ?>
                <li><code><?= $this->e($recoveryCode) ?></code></li>
            <?php endforeach; ?>
        </ul>
        <p>Simpan kode ini di tempat aman. Setelah meninggalkan halaman ini, kode tidak ditampilkan lagi.</p>
        <div class="links">
            <a href="/">Lanjut ke aplikasi</a>
        </div>
    <?php elseif (!empty($secret)): ?>
        <p>Masukkan secret ini di aplikasi autentikator (mode masukkan kunci secara manual), atau salin alamat otpauth di bawah:</p>
        <p><code class="secret"><?= $this->e($secret) ?></code></p>
        <p class="meta">Alamat otpauth: <code><?= $this->e($uri ?? '') ?></code></p>

        <form method="post" action="<?= $this->e($this->route('two-factor.enroll.store')) ?>">
            <?= $this->raw($csrfField) ?>
            <label>Kode 6 digit dari aplikasi
                <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" autofocus>
            </label>
            <button type="submit">Aktifkan 2FA</button>
        </form>
    <?php else: ?>
        <div class="links">
            <a href="<?= $this->e($this->route('login')) ?>">Kembali ke halaman masuk</a>
        </div>
    <?php endif; ?>
</div>
