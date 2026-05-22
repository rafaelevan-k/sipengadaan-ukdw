export default [
  {
    path: '/krt',
    component: () => import('../components/Layouts/KRT/KRTLayout.vue'),
    children: [
      {
        path: '',
        redirect: '/krt/dashboard'
      },
      {
        path: 'dashboard',
        name: 'KRTDashboard',
        component: () => import('../pages/KRT/DashboardPage.vue'),
        meta: { title: 'Utama', subtitle: 'Dashboard' }
      },
      {
        path: 'laporan-masuk',
        name: 'KRTLaporanMasuk',
        component: () => import('../pages/KRT/LaporanMasukPage.vue'),
        meta: { title: 'Verifikasi Kerusakan', subtitle: 'Laporan Masuk' }
      },
      {
        path: 'riwayat-verifikasi',
        name: 'KRTRiwayatVerifikasi',
        component: () => import('../pages/KRT/RiwayatVerifikasiPage.vue'),
        meta: { title: 'Verifikasi Kerusakan', subtitle: 'Riwayat Verifikasi' }
      }
    ]
  }
];
