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
        meta: { title: 'Utama', subtitle: 'Dashboard', allowedRoles: ['unit_krt'] }
      },
      {
        path: 'laporan-masuk',
        name: 'KRTLaporanMasuk',
        component: () => import('../pages/KRT/LaporanMasukPage.vue'),
        meta: { title: 'Verifikasi Kerusakan', subtitle: 'Laporan Masuk', allowedRoles: ['unit_krt'] }
      },
      {
        path: 'riwayat-verifikasi',
        name: 'KRTRiwayatVerifikasi',
        component: () => import('../pages/KRT/RiwayatVerifikasiPage.vue'),
        meta: { title: 'Verifikasi Kerusakan', subtitle: 'Riwayat Verifikasi', allowedRoles: ['unit_krt'] }
      }
    ]
  }
];
