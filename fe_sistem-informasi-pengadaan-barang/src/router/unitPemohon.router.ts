export default [
  {
    path: '/unit-pemohon',
    component: () => import('../components/Layouts/UnitPemohon/UnitPemohonLayout.vue'),
    children: [
      {
        path: '',
        redirect: '/unit-pemohon/dashboard'
      },
      {
        path: 'dashboard',
        name: 'UnitPemohonDashboard',
        component: () => import('../pages/UnitPemohon/Dashboard.vue'),
        meta: { title: 'Utama', subtitle: 'Dashboard', allowedRoles: ['unit_pemohon'] }
      },
      {
        path: 'ajukan-pengadaan',
        name: 'UnitPemohonAjukanPengadaan',
        component: () => import('../pages/UnitPemohon/AjukanPengadaan.vue'),
        meta: { title: 'Utama', subtitle: 'Ajukan Pengadaan', allowedRoles: ['unit_pemohon'] }
      },
      {
        path: 'status-pengajuan',
        name: 'UnitPemohonStatusPengajuan',
        component: () => import('../pages/UnitPemohon/StatusPengajuan.vue'),
        meta: { title: 'Pengajuan', subtitle: 'Status Pengajuan', allowedRoles: ['unit_pemohon'] }
      },
      {
        path: 'riwayat-pengajuan',
        name: 'UnitPemohonRiwayatPengajuan',
        component: () => import('../pages/UnitPemohon/RiwayatPengajuan.vue'),
        meta: { title: 'Pengajuan', subtitle: 'Riwayat Pengajuan', allowedRoles: ['unit_pemohon'] }
      },
      {
        path: 'status-distribusi',
        name: 'UnitPemohonStatusDistribusi',
        component: () => import('../pages/UnitPemohon/StatusDistribusi.vue'),
        meta: { title: 'Distribusi', subtitle: 'Status Distribusi Barang', allowedRoles: ['unit_pemohon'] }
      }
    ]
  }
];
