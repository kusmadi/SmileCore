export const learningSidebar = [
  { text: 'Mulai di sini', link: '/learning/' },
  {
    text: 'Dasar (minggu 1)',
    items: [
      { text: '01 — Dasar framework', link: '/learning/01-dasar-framework.html' },
      { text: '02 — Instalasi & struktur', link: '/learning/02-instalasi-dan-struktur.html' },
      { text: '03 — Routing & controller', link: '/learning/03-routing-dan-controller.html' }
    ]
  },
  {
    text: 'Data & keamanan (minggu 2–3)',
    items: [
      { text: '04 — Database, model, migration', link: '/learning/04-database-model-migration.html' },
      { text: '05 — Relasi & Bake', link: '/learning/05-relasi-dan-crud-bake.html' },
      { text: '06 — Autentikasi & otorisasi', link: '/learning/06-autentikasi-dan-otorisasi.html' },
      { text: '07 — REST API', link: '/learning/07-rest-api.html' }
    ]
  },
  {
    text: 'Tampilan & publikasi (minggu 4)',
    items: [
      { text: '08 — Svelte & Aurora', link: '/learning/08-frontend-svelte-aurora.html' },
      { text: '09 — Dashboard admin', link: '/learning/09-dashboard-admin.html' },
      { text: '10 — Landing page', link: '/learning/10-landing-page.html' },
      { text: '11 — Keamanan database', link: '/learning/11-keamanan-database.html' },
      { text: '12 — Deployment', link: '/learning/12-deployment.html' }
    ]
  },
  {
    text: 'Tutorial',
    items: [
      { text: 'Buku Tamu', link: '/learning/tutorials/buku-tamu.html' },
      { text: 'Data Siswa', link: '/learning/tutorials/data-siswa.html' },
      { text: 'Company Profile', link: '/learning/tutorials/company-profile.html' }
    ]
  },
  { text: 'Latihan & rubrik', link: '/learning/exercises.html' }
]

export const architectureSidebar = [
  { text: 'Blueprint', link: '/architecture/blueprint.html' },
  { text: 'Keputusan', link: '/architecture/decisions.html' },
  { text: 'ADR', link: '/architecture/adr/' }
]

export const developerSidebar = [
  {
    text: 'Panduan developer',
    items: [
      { text: 'CLI (`smile`)', link: '/cli.html' },
      { text: 'Bake', link: '/bake.html' },
      { text: 'Auth & RBAC', link: '/auth.html' },
      { text: 'Landing Studio', link: '/landing-studio.html' },
      { text: 'REST API', link: '/api.html' },
      { text: 'API PHP publik', link: '/api-php.html' },
      { text: 'Frontend Aurora', link: '/frontend.html' },
      { text: 'Theme Aurora (paket)', link: '/theme-aurora.html' },
      { text: 'UI generator', link: '/ui-generator.html' },
      { text: 'Event, Queue, Notifikasi', link: '/integration.html' },
      { text: 'Security & Performance', link: '/security.html' },
      { text: 'Testing', link: '/testing.html' },
      { text: 'Deployment', link: '/deployment.html' },
      { text: 'Uji shared hosting', link: '/shared-hosting-test.html' },
      { text: 'Uji VPS (Nginx + PHP-FPM)', link: '/vps-test.html' },
      { text: 'Rilis & publikasi', link: '/release.html' }
    ]
  }
]
