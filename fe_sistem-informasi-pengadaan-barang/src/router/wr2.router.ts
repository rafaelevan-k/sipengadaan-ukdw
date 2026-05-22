import DashboardPage from '../pages/WakilRektor2/DashboardPage.vue'
import ApprovalFinalPage from '../pages/WakilRektor2/ApprovalFinalPage.vue'
import AjukanPengadaanPage from '../pages/WakilRektor2/AjukanPengadaanPage.vue'
import PengajuanSayaPage from '../pages/WakilRektor2/PengajuanSayaPage.vue'
import LaporanPengadaanPage from '../pages/WakilRektor2/LaporanPengadaanPage.vue'
import RiwayatPengadaanPage from '../pages/WakilRektor2/RiwayatPengadaanPage.vue'
import WR2Layout from '../components/Layouts/WakilRektor2/WR2Layout.vue'

export default [
  {
    path: '/wr2',
    component: WR2Layout,
    children: [
      { path: '', redirect: '/wr2/dashboard' },
      { path: 'dashboard', name: 'WR2Dashboard', component: DashboardPage, meta: { title: 'Utama', subtitle: 'Dashboard' } },
      { path: 'approval-final', name: 'WR2ApprovalFinal', component: ApprovalFinalPage, meta: { title: 'Utama', subtitle: 'Approval Final' } },
      { path: 'ajukan-pengadaan', name: 'WR2AjukanPengadaan', component: AjukanPengadaanPage, meta: { title: 'Pengajuan', subtitle: 'Ajukan Pengadaan' } },
      { path: 'pengajuan-saya', name: 'WR2PengajuanSaya', component: PengajuanSayaPage, meta: { title: 'Pengajuan', subtitle: 'Pengajuan Saya' } },
      { path: 'laporan-pengadaan', name: 'WR2LaporanPengadaan', component: LaporanPengadaanPage, meta: { title: 'Monitoring', subtitle: 'Laporan Pengadaan' } },
      { path: 'riwayat-pengadaan', name: 'WR2RiwayatPengadaan', component: RiwayatPengadaanPage, meta: { title: 'Monitoring', subtitle: 'Riwayat Pengadaan' } }
    ]
  }
]
