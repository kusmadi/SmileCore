import { expect, test, type Page } from '@playwright/test';

const EMAIL = 'e2e@example.test';
const PASSWORD = 'e2e-password-123';

/**
 * Every test creates its own rows and deletes them, so repeated runs against the same
 * disposable database stay independent.
 */
function uniqueName(prefix: string): string {
  return `${prefix} ${Date.now()}-${Math.floor(Math.random() * 10_000)}`;
}

async function login(page: Page): Promise<void> {
  await page.goto('/admin');
  await expect(page).toHaveURL(/\/login$/);
  await expect(page.getByRole('heading', { name: 'Masuk' })).toBeVisible();

  await page.getByLabel('Email').fill(EMAIL);
  await page.getByLabel('Password').fill(PASSWORD);
  await page.getByRole('button', { name: 'Masuk' }).click();

  // Authenticate menyimpan /admin sebagai intended URL, jadi tujuan setelah login bisa /admin.
  await page.waitForURL((url) => !url.pathname.startsWith('/login'));
  await page.goto('/admin');

  await expect(page.locator('#smile-admin')).toBeVisible();
  await expect(page.getByRole('link', { name: 'Students', exact: true })).toBeVisible();
}

async function readCsrf(page: Page): Promise<string> {
  const token = await page.evaluate(() => {
    const element = document.querySelector<HTMLElement>('#smile-admin');
    const raw = element?.dataset.bootstrap;

    if (!raw) {
      throw new Error('bootstrap admin tidak ditemukan');
    }

    return (JSON.parse(raw) as { csrf: string }).csrf;
  });

  expect(token).toMatch(/^[a-f0-9]+$/);

  return token;
}

test('tamu diarahkan ke login, lalu navigasi hash tidak memuat ulang halaman', async ({ page }) => {
  await page.goto('/admin');
  await expect(page).toHaveURL(/\/login$/);

  await login(page);

  await expect(page.getByText('Dasbor', { exact: true }).first()).toBeVisible();

  // Marker on window: a full page load would drop it.
  await page.evaluate(() => {
    (window as unknown as { __e2eMarker?: string }).__e2eMarker = 'alive';
  });

  await page.getByRole('link', { name: 'Students', exact: true }).click();

  await expect(page).toHaveURL(/#\/students$/);
  await expect(page.getByText('Cari, urutkan, dan kelola data Student.')).toBeVisible();

  const marker = await page.evaluate(
    () => (window as unknown as { __e2eMarker?: string }).__e2eMarker,
  );

  expect(marker).toBe('alive');
});

test('CRUD dari panel: validasi 422, buat, ubah, dan hapus', async ({ page }) => {
  await login(page);

  const name = uniqueName('Siswa E2E');
  const renamed = `${name} (ubah)`;

  await page.goto('/admin#/students');
  await expect(page.getByRole('button', { name: 'Tambah' })).toBeVisible();

  await page.getByRole('button', { name: 'Tambah' }).click();
  await expect(page).toHaveURL(/#\/students\/create$/);
  await expect(page.getByRole('heading', { name: 'Tambah Student' })).toBeVisible();

  // Validasi otoritatif server: nama kosong ditolak, tetap di form.
  await page.getByRole('button', { name: 'Simpan' }).click();
  await expect(page.getByText('name wajib diisi.')).toBeVisible();
  await expect(page).toHaveURL(/#\/students\/create$/);

  await page.getByLabel('Name').fill(name);
  await page.getByLabel('Status').selectOption('active');
  await page.getByRole('button', { name: 'Simpan' }).click();

  await expect(page).toHaveURL(/#\/students\/\d+$/);
  await expect(page.getByRole('heading', { name: 'Detail Student' })).toBeVisible();
  await expect(page.getByText(name, { exact: true })).toBeVisible();

  await page.getByRole('button', { name: 'Kembali' }).click();
  await expect(page).toHaveURL(/#\/students$/);

  const row = page.getByRole('row').filter({ hasText: name });
  await expect(row).toBeVisible();

  // Ubah lewat dialog edit.
  await row.getByRole('button', { name: 'Ubah data' }).click();
  await expect(page).toHaveURL(/#\/students\/\d+\/edit$/);
  await expect(page.getByRole('heading', { name: 'Ubah Student' })).toBeVisible();

  await page.getByLabel('Name').fill(renamed);
  await page.getByRole('button', { name: 'Simpan' }).click();

  await expect(page).toHaveURL(/#\/students\/\d+$/);
  await expect(page.getByText(renamed, { exact: true })).toBeVisible();

  // Hapus lewat dialog konfirmasi.
  await page.goto('/admin#/students');
  const editedRow = page.getByRole('row').filter({ hasText: renamed });
  await expect(editedRow).toBeVisible();

  await editedRow.getByRole('button', { name: 'Hapus data' }).click();
  const dialog = page.getByRole('dialog', { name: 'Hapus Student?' });
  await expect(dialog).toBeVisible();
  await dialog.getByRole('button', { name: 'Hapus', exact: true }).click();

  await expect(page.getByRole('cell', { name: renamed })).toHaveCount(0);
});

test('API admin menolak tamu dan mendukung daftar, validasi 422, buat, dan hapus', async ({
  page,
  request,
}) => {
  // Tanpa sesi: permintaan JSON ditolak 401 oleh Authenticate.
  const anonymous = await request.get('/admin/api/students', {
    headers: { Accept: 'application/json' },
  });
  expect(anonymous.status()).toBe(401);

  await login(page);

  const csrf = await readCsrf(page);
  const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': csrf };

  const listed = await page.request.get('/admin/api/students', { headers });
  expect(listed.status()).toBe(200);
  const listPayload = (await listed.json()) as { data: unknown[] };
  expect(Array.isArray(listPayload.data)).toBe(true);

  // 422: envelope validasi dengan error per kolom.
  const invalid = await page.request.post('/admin/api/students', {
    headers,
    data: { name: '', status: 'active' },
  });
  expect(invalid.status()).toBe(422);
  const invalidPayload = (await invalid.json()) as { errors?: Record<string, string[]> };
  expect(invalidPayload.errors?.name?.[0]).toContain('wajib diisi');

  const name = uniqueName('API E2E');
  const created = await page.request.post('/admin/api/students', {
    headers,
    data: { name, status: 'active' },
  });
  expect(created.status()).toBe(201);

  const createdPayload = (await created.json()) as { data: { id: number; name: string } };
  expect(createdPayload.data.name).toBe(name);

  const id = createdPayload.data.id;
  const shown = await page.request.get(`/admin/api/students/${id}`, { headers });
  expect(shown.status()).toBe(200);

  const removed = await page.request.delete(`/admin/api/students/${id}`, { headers });
  expect(removed.status()).toBe(204);

  const missing = await page.request.get(`/admin/api/students/${id}`, { headers });
  expect(missing.status()).toBe(404);

  // API publik hasil bake tetap tersedia tanpa sesi.
  const publicApi = await request.get('/api/v1/students', {
    headers: { Accept: 'application/json' },
  });
  expect(publicApi.status()).toBe(200);
  const publicPayload = (await publicApi.json()) as { data: unknown[]; meta: { total: number } };
  expect(Array.isArray(publicPayload.data)).toBe(true);
  expect(publicPayload.meta.total).toBeGreaterThanOrEqual(0);
});
