import { defineConfig } from 'vitepress'
import { architectureSidebar, developerSidebar, learningSidebar } from './sidebar'

export default defineConfig({
  lang: 'id-ID',
  title: 'SmileCore',
  description: 'Panduan developer dan kurikulum siswa SmileCore',

  // Aman untuk shared hosting yang belum tentu punya rewrite .html.
  cleanUrls: false,

  // Repositori ini bukan checkout Git; jangan andalkan git log saat build.
  lastUpdated: false,

  // Build harus gagal pada tautan mati; jangan dimatikan untuk “melewati” build.
  ignoreDeadLinks: false,

  // README.md tetap sumbernya di repo; route situs memakai index.
  rewrites: {
    'README.md': 'index.md',
    'learning/README.md': 'learning/index.md',
    'examples/README.md': 'examples/index.md'
  },

  themeConfig: {
    // Selama freeze ADR-0016, navbar hanya menonjolkan framework/API/arsitektur.
    // /learning/ dan /examples/ tetap dapat diakses langsung, tetapi bukan menu utama.
    nav: [
      { text: 'Panduan', link: '/landing-studio.html' },
      { text: 'API', link: '/api.html' },
      { text: 'Arsitektur', link: '/architecture/decisions.html' }
    ],

    sidebar: {
      '/learning/': learningSidebar,
      '/architecture/': architectureSidebar,
      '/': developerSidebar
    },

    search: {
      provider: 'local',
      options: {
        detailedView: true,
        translations: {
          button: {
            buttonText: 'Cari',
            buttonAriaLabel: 'Cari dokumentasi'
          },
          modal: {
            displayDetails: 'Lihat rincian',
            resetButtonTitle: 'Hapus pencarian',
            backButtonTitle: 'Kembali',
            noResultsText: 'Tidak ada hasil untuk',
            footer: {
              selectText: 'pilih',
              selectKeyAriaLabel: 'Enter',
              navigateText: 'pindah',
              navigateUpKeyAriaLabel: 'Panah atas',
              navigateDownKeyAriaLabel: 'Panah bawah',
              closeText: 'tutup',
              closeKeyAriaLabel: 'Escape'
            }
          }
        }
      }
    },

    outline: { level: [2, 3], label: 'Di halaman ini' },
    docFooter: { prev: 'Sebelumnya', next: 'Berikutnya' },
    darkModeSwitchLabel: 'Tema',
    sidebarMenuLabel: 'Menu',
    returnToTopLabel: 'Kembali ke atas'
  }
})
