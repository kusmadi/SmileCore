<?php if ($errors !== []): ?>
    <div class="sc-alert sc-alert--danger" role="alert">
        <div>
            <p class="sc-alert__title">Periksa isian</p>
            <ul class="sc-alert__body">
                <?php foreach ($errors as $message): ?>
                    <li><?= $this->e($message) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<form class="sc-card sc-form" method="post" action="<?= $this->e($action) ?>">
    <?= $this->raw($csrfField) ?>

    <div class="sc-field">
        <label class="sc-field__label" for="nis">NIS</label>
        <input class="sc-input" id="nis" type="text" name="nis" maxlength="20" required
               value="<?= $this->e((string) ($row['nis'] ?? '')) ?>">
    </div>

    <div class="sc-field">
        <label class="sc-field__label" for="name">Nama</label>
        <input class="sc-input" id="name" type="text" name="name" maxlength="120" required
               value="<?= $this->e((string) ($row['name'] ?? '')) ?>">
    </div>

    <div class="sc-field">
        <label class="sc-field__label" for="gender">Jenis Kelamin</label>
        <select class="sc-select" id="gender" name="gender">
            <option value="">—</option>
            <option value="L"<?= (string) ($row['gender'] ?? '') === 'L' ? ' selected' : '' ?>>L</option>
            <option value="P"<?= (string) ($row['gender'] ?? '') === 'P' ? ' selected' : '' ?>>P</option>
        </select>
    </div>

    <div class="sc-field">
        <label class="sc-field__label" for="class_room">Kelas</label>
        <input class="sc-input" id="class_room" type="text" name="class_room" maxlength="20" required
               value="<?= $this->e((string) ($row['class_room'] ?? '')) ?>">
    </div>

    <div class="sc-field">
        <label class="sc-field__label" for="birth_date">Tanggal Lahir</label>
        <input class="sc-input" id="birth_date" type="date" name="birth_date"
               value="<?= $this->e(substr((string) ($row['birth_date'] ?? ''), 0, 10)) ?>">
    </div>

    <div class="sc-field">
        <label class="sc-field__label" for="phone">Telepon</label>
        <input class="sc-input" id="phone" type="text" name="phone" maxlength="30"
               value="<?= $this->e((string) ($row['phone'] ?? '')) ?>">
    </div>

    <div class="sc-field">
        <label class="sc-field__label" for="address">Alamat</label>
        <textarea class="sc-textarea" id="address" name="address"><?= $this->e((string) ($row['address'] ?? '')) ?></textarea>
    </div>

    <div class="sc-field">
        <label class="sc-field__label" for="status">Status</label>
        <select class="sc-select" id="status" name="status">
            <option value="">—</option>
            <option value="active"<?= (string) ($row['status'] ?? '') === 'active' ? ' selected' : '' ?>>active</option>
            <option value="inactive"<?= (string) ($row['status'] ?? '') === 'inactive' ? ' selected' : '' ?>>inactive</option>
            <option value="graduated"<?= (string) ($row['status'] ?? '') === 'graduated' ? ' selected' : '' ?>>graduated</option>
        </select>
    </div>

    <div>
        <button class="sc-btn sc-btn--primary" type="submit"><?= $this->e($submitLabel) ?></button>
    </div>
</form>
