import DashboardPage from '../pages/WakilRektor2/DashboardPage.vue'
import ApprovalFinalPage from '../pages/WakilRektor2/ApprovalFinalPage.vue'
import AjukanPengadaanPage from '../pages/WakilRektor2/AjukanPengadaanPage.vue'
import PengajuanSayaPage from '../pages/WakilRektor2/PengajuanSayaPage.vue'
import LaporanPengadaanPage from '../pages/WakilRektor2/LaporanPengadaanPage.vue'
import RiwayatPengadaanPage from '../pages/WakilRektor2/RiwayatPengadaanPage.vue'
import PengaturanPage from '../pages/WakilRektor2/PengaturanPage.vue'
import WR2Layout from '../components/Layouts/WakilRektor2/WR2Layout.vue'

export default [
  {
    path: '/wr2',
    component: WR2Layout,
    children: [
      { path: '', redirect: '/wr2/dashboard' },
      { path: 'dashboard', name: 'WR2Dashboard', component: DashboardPage, meta: { title: 'Utama', subtitle: 'Dashboard', allowedRoles: ['wakil_rektor_2'] } },
      { path: 'approval-final', name: 'WR2ApprovalFinal', component: ApprovalFinalPage, meta: { title: 'Utama', subtitle: 'Approval Final', allowedRoles: ['wakil_rektor_2'] } },
      { path: 'ajukan-pengadaan', name: 'WR2AjukanPengadaan', component: AjukanPengadaanPage, meta: { title: 'Pengajuan', subtitle: 'Ajukan Pengadaan', allowedRoles: ['wakil_rektor_2'] } },
      { path: 'pengajuan-saya', name: 'WR2PengajuanSaya', component: PengajuanSayaPage, meta: { title: 'Pengajuan', subtitle: 'Pengajuan Saya', allowedRoles: ['wakil_rektor_2'] } },
      { path: 'laporan-pengadaan', name: 'WR2LaporanPengadaan', component: LaporanPengadaanPage, meta: { title: 'Monitoring', subtitle: 'Laporan Pengadaan', allowedRoles: ['wakil_rektor_2'] } },
      { path: 'riwayat-pengadaan', name: 'WR2RiwayatPengadaan', component: RiwayatPengadaanPage, meta: { title: 'Monitoring', subtitle: 'Riwayat Pengadaan', allowedRoles: ['wakil_rektor_2'] } },
      { path: 'pengaturan', name: 'WR2Pengaturan', component: PengaturanPage, meta: { title: 'Sistem', subtitle: 'Pengaturan', allowedRoles: ['wakil_rektor_2'] } }
    ]
  }
]
