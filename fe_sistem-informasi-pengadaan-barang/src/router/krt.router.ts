export default [
  {
    path: '/krt',
    component: () => import('../components/Layouts/KRT/KRTLayout.vue'),
    children: [
      {
        path: '',
        redirect: '/krt/laporan-masuk'
      },
      {
        path: 'dashboard',
        redirect: '/krt/laporan-masuk'
      },
      {
        path: 'laporan-masuk',
        name: 'KRTLaporanMasuk',
        component: () => import('../pages/KRT/LaporanMasukPage.vue'),
        meta: { title: 'Utama', subtitle: 'Laporan Masuk', allowedRoles: ['unit_krt'] }
      },
      {
        path: 'riwayat-verifikasi',
        name: 'KRTRiwayatVerifikasi',
        component: () => import('../pages/KRT/RiwayatVerifikasiPage.vue'),
        meta: { title: 'Utama', subtitle: 'Riwayat Verifikasi', allowedRoles: ['unit_krt'] }
      }
    ]
  }
];
