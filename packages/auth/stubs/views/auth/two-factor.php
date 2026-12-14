<?php $this->layout('auth.layout'); ?>

<?php $this->start('title'); ?>Verifikasi dua langkah<?php $this->stop(); ?>
<?php $this->start('subtitle'); ?>Lindungi akun dengan kode dari aplikasi autentikator.<?php $this->stop(); ?>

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
    <?php endif; ?>

    <?php if (!empty($enabled)): ?>
        <p class="ok">2FA aktif untuk akun ini.</p>
        <p>Sisa kode pemulihan: <?= $this->e((string) ($remainingRecoveryCodes ?? 0)) ?>.</p>

        <form method="post" action="<?= $this->e($this->route('two-factor.recovery-codes')) ?>">
            <?= $this->raw($csrfField) ?>
            <label>Kode 6 digit untuk membuat kode pemulihan baru
                <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6">
            </label>
            <button type="submit" class="secondary">Buat kode pemulihan baru</button>
        </form>

        <form method="post" action="<?= $this->e($this->route('two-factor.disable')) ?>" class="resend">
            <?= $this->raw($csrfField) ?>
            <label>Password untuk mematikan 2FA
                <input type="password" name="password" autocomplete="current-password">
            </label>
            <button type="submit" class="secondary">Matikan 2FA</button>
        </form>
    <?php elseif (!empty($secret)): ?>
        <p>Masukkan secret ini di aplikasi autentikator (mode masukkan kunci secara manual), atau salin alamat otpauth di bawah:</p>
        <p><code class="secret"><?= $this->e($secret) ?></code></p>
        <p class="meta">Alamat otpauth: <code><?= $this->e($uri ?? '') ?></code></p>

        <form method="post" action="<?= $this->e($this->route('two-factor.confirm')) ?>">
            <?= $this->raw($csrfField) ?>
            <label>Kode 6 digit dari aplikasi
                <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6">
            </label>
            <button type="submit">Aktifkan 2FA</button>
        </form>
    <?php else: ?>
        <p>2FA belum aktif. Aktifkan untuk meminta kode tambahan saat masuk.</p>
        <form method="post" action="<?= $this->e($this->route('two-factor.enable')) ?>">
            <?= $this->raw($csrfField) ?>
            <button type="submit">Aktifkan 2FA</button>
        </form>
    <?php endif; ?>
</div>
