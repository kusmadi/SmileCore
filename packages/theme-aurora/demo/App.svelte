<script lang="ts">
  import AppShell from '../src/lib/shell/AppShell.svelte';
  import Alert from '../src/lib/components/Alert.svelte';
  import Badge from '../src/lib/components/Badge.svelte';
  import Button from '../src/lib/components/Button.svelte';
  import Card from '../src/lib/components/Card.svelte';
  import Checkbox from '../src/lib/components/Checkbox.svelte';
  import DataTable from '../src/lib/components/DataTable.svelte';
  import type { Column, Row } from '../src/lib/components/DataTable.svelte';
  import Dialog from '../src/lib/components/Dialog.svelte';
  import FileUpload from '../src/lib/components/FileUpload.svelte';
  import FormField from '../src/lib/components/FormField.svelte';
  import Icon from '../src/lib/components/Icon.svelte';
  import Input from '../src/lib/components/Input.svelte';
  import LineChart from '../src/lib/components/charts/LineChart.svelte';
  import BarChart from '../src/lib/components/charts/BarChart.svelte';
  import DonutChart from '../src/lib/components/charts/DonutChart.svelte';
  import Progress from '../src/lib/components/Progress.svelte';
  import Radio from '../src/lib/components/Radio.svelte';
  import Select from '../src/lib/components/Select.svelte';
  import StatCard from '../src/lib/components/StatCard.svelte';
  import Switch from '../src/lib/components/Switch.svelte';
  import Tabs from '../src/lib/components/Tabs.svelte';
  import Textarea from '../src/lib/components/Textarea.svelte';
  import Timeline from '../src/lib/components/Timeline.svelte';
  import Tooltip from '../src/lib/components/Tooltip.svelte';
  import EmptyState from '../src/lib/components/EmptyState.svelte';
  import { notifications, toasts } from '../src/lib/notifications.svelte';
  import type { CommandItem } from '../src/lib/components/CommandPalette.svelte';
  import type { NavGroup } from '../src/lib/nav';
  import type { ShellUser } from '../src/lib/nav';

  const user: ShellUser = { name: 'Rani Kusuma', email: 'rani@smile.sch.id', role: 'Administrator' };

  const nav: NavGroup[] = [
    {
      label: 'Utama',
      items: [
        { label: 'Dasbor', href: '/', icon: 'dashboard', active: true },
        { label: 'Siswa', href: '/siswa', icon: 'users', badge: 5, children: [
          { label: 'Daftar siswa', href: '/siswa' },
          { label: 'Pendaftaran', href: '/siswa/pendaftaran' },
        ] },
        { label: 'Kelas', href: '/kelas', icon: 'graduation' },
      ],
    },
    {
      label: 'Akademik',
      items: [
        { label: 'Nilai', href: '/nilai', icon: 'bar-chart' },
        { label: 'Laporan', href: '/laporan', icon: 'file-text', permission: 'reports.view' },
      ],
    },
    {
      label: 'Sistem',
      items: [
        { label: 'Pengaturan', href: '/pengaturan', icon: 'settings' },
        { label: 'Audit log', href: '/audit', icon: 'shield', permission: 'audit.view' },
        { label: 'Panduan', href: '/panduan', icon: 'book' },
      ],
    },
  ];

  const commands: CommandItem[] = [
    { id: 'go-dashboard', label: 'Buka dasbor', group: 'Navigasi', icon: 'dashboard', onSelect: () => toasts.info('Navigasi', 'Dasbor sudah terbuka.') },
    { id: 'go-students', label: 'Buka daftar siswa', group: 'Navigasi', icon: 'users', hint: '/siswa', onSelect: () => toasts.info('Navigasi', 'Demo tidak memuat halaman terpisah.') },
    { id: 'add-student', label: 'Tambah siswa baru', group: 'Aksi', icon: 'plus', onSelect: () => (dialogOpen = true) },
    { id: 'theme', label: 'Ganti tema terang/gelap', group: 'Preferensi', icon: 'sun', onSelect: () => toasts.info('Tema', 'Gunakan tombol tema di navbar.') },
    { id: 'toast', label: 'Tampilkan contoh notifikasi', group: 'Aksi', icon: 'bell', onSelect: () => toasts.success('Data tersimpan', 'Perubahan dikirim ke server.') },
  ];

  const chartData = [
    { label: 'Jul', pendaftar: 42, kehadiran: 88 },
    { label: 'Agu', pendaftar: 58, kehadiran: 91 },
    { label: 'Sep', pendaftar: 74, kehadiran: 89 },
    { label: 'Okt', pendaftar: 66, kehadiran: 93 },
    { label: 'Nov', pendaftar: 91, kehadiran: 92 },
    { label: 'Des', pendaftar: 104, kehadiran: 95 },
  ];

  const classData = [
    { label: 'X IPA 1', laki: 14, perempuan: 17 },
    { label: 'X IPA 2', laki: 15, perempuan: 16 },
    { label: 'XI IPA 1', laki: 12, perempuan: 19 },
    { label: 'XII IPS 1', laki: 18, perempuan: 13 },
  ];

  const donut = [
    { label: 'Hadir', value: 812 },
    { label: 'Izin', value: 48 },
    { label: 'Sakit', value: 31 },
    { label: 'Alpa', value: 17 },
  ];

  const timeline = [
    { title: 'Nilai semester genap dipublikasikan', time: 'Hari ini', meta: 'oleh Rani Kusuma', tone: 'success' as const },
    { title: '5 pendaftar baru menunggu verifikasi', time: '2 jam lalu', meta: 'Pendaftaran 2026/2027', tone: 'warning' as const },
    { title: 'Backup database selesai', time: 'Kemarin', meta: 'Otomatis 02.00', tone: 'accent' as const },
  ];

  let students = $state<Row[]>([
    { id: 1, nama: 'Aditya Pratama', kelas: 'X IPA 1', nis: '24001', status: 'Aktif', nilai: 88 },
    { id: 2, nama: 'Bella Safira', kelas: 'X IPA 2', nis: '24002', status: 'Aktif', nilai: 92 },
    { id: 3, nama: 'Citra Lestari', kelas: 'XI IPA 1', nis: '23014', status: 'Aktif', nilai: 79 },
    { id: 4, nama: 'Dimas Saputra', kelas: 'XII IPS 1', nis: '22007', status: 'Cuti', nilai: 74 },
    { id: 5, nama: 'Eka Wulandari', kelas: 'X IPA 1', nis: '24003', status: 'Aktif', nilai: 95 },
    { id: 6, nama: 'Farhan Maulana', kelas: 'XI IPA 1', nis: '23018', status: 'Tidak aktif', nilai: 61 },
    { id: 7, nama: 'Gita Permata', kelas: 'X IPA 2', nis: '24004', status: 'Aktif', nilai: 86 },
    { id: 8, nama: 'Hendra Wijaya', kelas: 'XII IPS 1', nis: '22011', status: 'Aktif', nilai: 83 },
    { id: 9, nama: 'Indah Ayu', kelas: 'X IPA 1', nis: '24005', status: 'Aktif', nilai: 90 },
    { id: 10, nama: 'Joko Susilo', kelas: 'XI IPA 1', nis: '23022', status: 'Aktif', nilai: 77 },
  ]);

  const columns: Column[] = [
    { key: 'nama', header: 'Nama siswa', sortable: true },
    { key: 'nis', header: 'NIS', sortable: true, width: '6rem' },
    { key: 'kelas', header: 'Kelas', sortable: true },
    {
      key: 'status',
      header: 'Status',
      sortable: true,
      visible: true,
      badge: (row) => (row.status === 'Aktif' ? 'success' : row.status === 'Cuti' ? 'warning' : 'danger'),
    },
    { key: 'nilai', header: 'Rata-rata', sortable: true, align: 'right', format: (row) => Number(row.nilai).toFixed(1) },
  ];

  let dialogOpen = $state(false);
  let confirmOpen = $state(false);
  let tab = $state('pendaftaran');
  let form = $state({ nama: '', email: '', kelas: 'X IPA 1', catatan: '', aktif: true, jenis: 'reguler' });
  let errors = $state<{ nama?: string; email?: string }>({});
  let saving = $state(false);

  $effect(() => {
    notifications.set([
      { id: 'n1', title: 'Pendaftaran baru masuk', body: '3 pendaftar menunggu verifikasi', time: new Date(Date.now() - 1000 * 60 * 12).toISOString(), tone: 'info' },
      { id: 'n2', title: 'Sinkronisasi nilai selesai', body: '1.204 nilai diperbarui', time: new Date(Date.now() - 1000 * 60 * 60 * 5).toISOString(), tone: 'success' },
      { id: 'n3', title: 'Percobaan login gagal', body: 'IP 103.20.11.7 · 3 kali', time: new Date(Date.now() - 1000 * 60 * 60 * 26).toISOString(), tone: 'danger', read: true },
    ]);
  });

  function submit(): void {
    const next: typeof errors = {};

    if (form.nama.trim().length < 3) {
      next.nama = 'Nama minimal 3 karakter.';
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)) {
      next.email = 'Format email tidak valid.';
    }

    errors = next;
    if (Object.keys(next).length > 0) {
      toasts.error('Periksa formulir', 'Ada isian yang belum benar.');
      return;
    }

    saving = true;
    setTimeout(() => {
      students = [
        ...students,
        { id: students.length + 1, nama: form.nama, kelas: form.kelas, nis: String(25000 + students.length), status: 'Aktif', nilai: 0 },
      ];
      saving = false;
      form = { nama: '', email: '', kelas: 'X IPA 1', catatan: '', aktif: true, jenis: 'reguler' };
      toasts.success('Siswa ditambahkan', `${form.nama || 'Data baru'} masuk ke daftar.`);
    }, 500);
  }
</script>

<AppShell
  {nav}
  {user}
  {commands}
  pageTitle="Dasbor"
  pageSubtitle="Ringkasan operasional sekolah · semester genap 2026/2027"
  breadcrumbs={[{ label: 'Beranda', href: '/' }, { label: 'Dasbor' }]}
  footerText="SmileCore Aurora UI 1.0.0-rc2 · demo komponen"
  can={(permission) => permission !== 'audit.view'}
  searchPlaceholder="Cari siswa, kelas, laporan…"
>
  {#snippet pageActions()}
    <Button variant="secondary" size="sm" onclick={() => toasts.info('Menyegarkan', 'Data demo dimuat ulang.')}>
      <Icon name="refresh" size={14} /> Segarkan
    </Button>
    <Button size="sm" onclick={() => (dialogOpen = true)}>
      <Icon name="plus" size={14} /> Tambah siswa
    </Button>
  {/snippet}

  <div style="display:flex;flex-direction:column;gap:1.25rem">
    <div class="sc-stat-grid">
      <StatCard label="Siswa aktif" value={1248} delta={4.2} icon="users" deltaLabel="dibanding semester lalu" />
      <StatCard label="Kehadiran bulan ini" value="94,2%" delta={1.8} icon="activity" deltaLabel="vs bulan lalu" />
      <StatCard label="Pendaftar baru" value={104} delta={-2.4} icon="trending-up" deltaLabel="vs November" />
      <StatCard label="Kelas aktif" value={32} icon="graduation" />
    </div>

    <div class="demo-split">
      <Card title="Tren pendaftaran & kehadiran" description="Enam bulan terakhir">
        {#snippet actions()}<Badge tone="accent">Live demo</Badge>{/snippet}
        <Tabs bind:value={tab} tabs={[{ id: 'pendaftaran', label: 'Pendaftaran' }, { id: 'kehadiran', label: 'Kehadiran', badge: '94%' }]}>
          {#snippet children(active)}
            {#if active === 'kehadiran'}
              <BarChart
                data={chartData}
                series={[{ key: 'kehadiran', label: 'Kehadiran (%)', color: 'var(--sc-color-cyan)' }]}
                title="Kehadiran per bulan"
                formatValue={(value) => `${Math.round(value)}%`}
              />
            {:else}
              <LineChart
                data={chartData}
                series={[{ key: 'pendaftar', label: 'Pendaftar' }]}
                title="Pendaftar per bulan"
              />
            {/if}
          {/snippet}
        </Tabs>
      </Card>

      <Card title="Komposisi kehadiran" description="Semester berjalan">
        <DonutChart data={donut} title="Rekap kehadiran" />
        <div style="display:flex;flex-direction:column;gap:.5rem">
          <Progress value={812} max={908} label="Tingkat kehadiran" tone="success" />
          <p class="sc-field__hint">89,4% dari 908 catatan absensi.</p>
        </div>
      </Card>
    </div>

    <div class="demo-split">
      <Card title="Siswa terdaftar" description="Cari, urutkan, pilih baris, lalu jalankan aksi massal.">
        {#snippet actions()}
          <Tooltip text="Ekspor mengikuti hasil filter">
            <Badge variant="outline">10 data</Badge>
          </Tooltip>
        {/snippet}

        <DataTable
          {columns}
          rows={students}
          label="Daftar siswa"
          caption="Data contoh — bukan data nyata."
          selectable
          exportFilename="siswa"
          searchPlaceholder="Cari nama, NIS, kelas…"
          pageSize={6}
        >
          {#snippet bulkActions(rows)}
            <Button variant="danger" size="sm" onclick={() => { toasts.warning('Aksi massal', `${rows.length} baris akan dihapus (demo).`); confirmOpen = true; }}>
              <Icon name="trash" size={14} /> Hapus ({rows.length})
            </Button>
          {/snippet}
          {#snippet toolbar()}
            <Button variant="secondary" size="sm" onclick={() => toasts.info('Filter', 'Panel filter belum termasuk demo ini.')}>
              <Icon name="filter" size={14} /> Filter
            </Button>
          {/snippet}
        </DataTable>
      </Card>

      <div style="display:flex;flex-direction:column;gap:1.25rem">
        <Card title="Aktivitas terbaru">
          <Timeline items={timeline} />
        </Card>

        <Card title="Kelas & komposisi" description="Jumlah siswa per kelas">
          <BarChart
            data={classData}
            series={[
              { key: 'laki', label: 'Laki-laki' },
              { key: 'perempuan', label: 'Perempuan', color: 'var(--sc-color-violet)' },
            ]}
            title="Komposisi kelas"
            height={190}
          />
        </Card>
      </div>
    </div>

    <div class="demo-split">
      <Card class="sc-form" title="Formulir siswa baru" description="Validasi tampil di bawah setiap isian.">
        <form
          onsubmit={(event) => { event.preventDefault(); submit(); }}
          style="display:flex;flex-direction:column;gap:1rem"
        >
          <div class="demo-grid" style="grid-template-columns:repeat(auto-fit,minmax(14rem,1fr))">
            <FormField label="Nama lengkap" forId="nama" required error={errors.nama} hint="Sesuai akta kelahiran.">
              <Input id="nama" bind:value={form.nama} placeholder="Nama siswa" invalid={Boolean(errors.nama)} describedBy={errors.nama ? 'nama-error' : undefined} />
            </FormField>

            <FormField label="Email orang tua" forId="email" required error={errors.email}>
              <Input id="email" type="email" bind:value={form.email} placeholder="wali@contoh.id" invalid={Boolean(errors.email)} />
            </FormField>

            <FormField label="Kelas" forId="kelas">
              <Select
                id="kelas"
                bind:value={form.kelas}
                options={[
                  { value: 'X IPA 1', label: 'X IPA 1' },
                  { value: 'X IPA 2', label: 'X IPA 2' },
                  { value: 'XI IPA 1', label: 'XI IPA 1' },
                  { value: 'XII IPS 1', label: 'XII IPS 1' },
                ]}
              />
            </FormField>
          </div>

          <FormField label="Jenis pendaftaran" forId="jenis">
            <Radio
              id="jenis"
              name="jenis"
              bind:value={form.jenis}
              inline
              options={[
                { value: 'reguler', label: 'Reguler' },
                { value: 'prestasi', label: 'Jalur prestasi' },
                { value: 'transfer', label: 'Transfer' },
              ]}
            />
          </FormField>

          <FormField label="Catatan" forId="catatan" hint="Opsional, maksimal 200 karakter.">
            <Textarea id="catatan" bind:value={form.catatan} maxlength={200} placeholder="Catatan tambahan untuk wali kelas…" />
          </FormField>

          <FileUpload
            label="Berkas pendukung"
            accept="image/png,image/jpeg,application/pdf"
            maxSize={2 * 1024 * 1024}
            hint="PNG, JPG, atau PDF maksimal 2 MB."
            onchange={(files) => toasts.info('Berkas dipilih', files.map((file) => file.name).join(', ') || 'Tidak ada berkas.')}
          />

          <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1rem">
            <Checkbox bind:checked={form.aktif} label="Langsung aktifkan akun siswa" description="Email undangan dikirim otomatis (demo)." />
            <div style="display:flex;gap:.5rem">
              <Button variant="secondary" type="reset">Reset</Button>
              <Button type="submit" loading={saving}>Simpan siswa</Button>
            </div>
          </div>
        </form>
      </Card>

      <div style="display:flex;flex-direction:column;gap:1.25rem">
        <Card title="Contoh komponen">
          <div style="display:flex;flex-wrap:wrap;gap:.5rem">
            <Button size="sm">Primary</Button>
            <Button size="sm" variant="secondary">Secondary</Button>
            <Button size="sm" variant="outline">Outline</Button>
            <Button size="sm" variant="ghost">Ghost</Button>
            <Button size="sm" variant="danger">Danger</Button>
            <Button size="sm" variant="secondary" iconOnly ariaLabel="Pengaturan"><Icon name="settings" size={14} /></Button>
          </div>
          <div style="display:flex;flex-wrap:wrap;gap:.5rem">
            <Badge>Netral</Badge>
            <Badge tone="accent">Baru</Badge>
            <Badge tone="success">Aktif</Badge>
            <Badge tone="warning">Cuti</Badge>
            <Badge tone="danger">Alpa</Badge>
          </div>
          <div style="display:flex;flex-direction:column;gap:.75rem">
            <Switch label="Notifikasi email" description="Kirim ringkasan harian." checked={form.aktif} />
            <Switch label="Mode ketat" checked={false} />
          </div>
          <Alert tone="warning" title="Tahun ajaran baru" dismissible={false}>
            Verifikasi 5 pendaftar sebelum 12 Desember agar kuota kelas tetap akurat.
          </Alert>
          <Alert tone="success" title="Sinkronisasi selesai">
            Semua nilai sudah masuk ke rapor digital.
          </Alert>
        </Card>

        <Card title="Notifikasi & dialog">
          <div style="display:flex;flex-wrap:wrap;gap:.5rem">
            <Button size="sm" variant="secondary" onclick={() => toasts.success('Tersimpan', 'Perubahan berhasil disimpan.')}>Toast sukses</Button>
            <Button size="sm" variant="secondary" onclick={() => toasts.warning('Perhatian', 'Kuota kelas hampir penuh.')}>Toast peringatan</Button>
            <Button size="sm" variant="secondary" onclick={() => toasts.error('Gagal', 'Koneksi database terputus.')}>Toast error</Button>
            <Button size="sm" variant="outline" onclick={() => (confirmOpen = true)}>Dialog konfirmasi</Button>
          </div>
          <div style="padding:1rem;border:1px dashed var(--sc-color-border-strong);border-radius:var(--sc-radius-md)">
            <EmptyState
              title="Belum ada pengumuman"
              description="Empty state dipakai saat daftar kosong, bukan tabel kosong tanpa penjelasan."
              icon="bell"
            />
          </div>
        </Card>
      </div>
    </div>
  </div>
</AppShell>

<Dialog bind:open={dialogOpen} title="Tambah siswa" description="Formulir singkat; validasi lengkap ada di kartu formulir.">
  <div style="display:flex;flex-direction:column;gap:1rem">
    <Alert tone="info" title="Mode demo">Data hanya tersimpan di memori browser.</Alert>
    <FormField label="Nama siswa" forId="dialog-nama">
      <Input id="dialog-nama" bind:value={form.nama} placeholder="Nama lengkap" />
    </FormField>
    <FormField label="Kelas" forId="dialog-kelas">
      <Select id="dialog-kelas" bind:value={form.kelas} options={[{ value: 'X IPA 1', label: 'X IPA 1' }, { value: 'X IPA 2', label: 'X IPA 2' }]} />
    </FormField>
  </div>
  {#snippet footer()}
    <Button variant="secondary" onclick={() => (dialogOpen = false)}>Batal</Button>
    <Button onclick={() => { dialogOpen = false; toasts.success('Siswa ditambahkan', form.nama || 'Siswa baru'); }}>Simpan</Button>
  {/snippet}
</Dialog>

<Dialog bind:open={confirmOpen} title="Hapus data terpilih?" description="Tindakan ini tidak dapat dibatalkan pada aplikasi nyata." size="sm">
  <Alert tone="danger" title="Perhatian">Penghapusan massal akan dicatat ke audit log.</Alert>
  {#snippet footer()}
    <Button variant="secondary" onclick={() => (confirmOpen = false)}>Batal</Button>
    <Button variant="danger" onclick={() => { confirmOpen = false; toasts.success('Dihapus', 'Data demo dihapus dari tampilan.'); }}>Hapus</Button>
  {/snippet}
</Dialog>
