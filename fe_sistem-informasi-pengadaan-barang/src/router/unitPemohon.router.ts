export default [
  {
    path: '/unit-pemohon',
    component: () => import('../components/Layouts/UnitPemohon/UnitPemohonLayout.vue'),
    children: [
      {
        path: '',
        redirect: { name: 'UnitPemohonAjukanPengadaan' }
      },
      {
        path: 'dashboard',
        redirect: { name: 'UnitPemohonAjukanPengadaan' }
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
      },
      {
        path: 'pengaturan',
        name: 'UnitPemohonPengaturan',
        component: () => import('../pages/UnitPemohon/PengaturanPage.vue'),
        meta: { title: 'Sistem', subtitle: 'Pengaturan', allowedRoles: ['unit_pemohon'] }
      }
    ]
  }
];
