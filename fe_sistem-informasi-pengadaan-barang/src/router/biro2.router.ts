import DashboardPage from '../pages/Biro2/DashboardPage.vue'
import PengajuanMasukPage from '../pages/Biro2/PengajuanMasukPage.vue'
import MonitoringAnggaranPage from '../pages/Biro2/MonitoringAnggaranPage.vue'
import ProsePengadaanPage from '../pages/Biro2/ProsePengadaanPage.vue'
import PembelianSupplierPage from '../pages/Biro2/PembelianSupplierPage.vue'
import InvoicePembayaranPage from '../pages/Biro2/InvoicePembayaranPage.vue'
import DistribusiBarangPage from '../pages/Biro2/DistribusiBarangPage.vue'
import LaporanKerusakanPage from '../pages/Biro2/LaporanKerusakanPage.vue'
import AuditAktivitasPage from '../pages/Biro2/AuditAktivitasPage.vue'
import LaporanPengadaanPage from '../pages/Biro2/LaporanPengadaanPage.vue'
import RiwayatPengadaanPage from '../pages/Biro2/RiwayatPengadaanPage.vue'
export default [
  { path: '/biro2/dashboard', name: 'Biro2Dashboard', component: DashboardPage, meta: { title: 'Utama', subtitle: 'Dashboard' } },
  { path: '/biro2/pengajuan-masuk', name: 'Biro2PengajuanMasuk', component: PengajuanMasukPage, meta: { title: 'Utama', subtitle: 'Pengajuan Masuk' } },
  { path: '/biro2/monitoring-anggaran', name: 'Biro2MonitoringAnggaran', component: MonitoringAnggaranPage, meta: { title: 'Operasional', subtitle: 'Monitoring Anggaran' } },
  { path: '/biro2/proses-pengadaan', name: 'Biro2ProsePengadaan', component: ProsePengadaanPage, meta: { title: 'Operasional', subtitle: 'Proses Pengadaan' } },
  { path: '/biro2/pembelian-supplier', name: 'Biro2PembelianSupplier', component: PembelianSupplierPage, meta: { title: 'Operasional', subtitle: 'Pembelian & Supplier' } },
  { path: '/biro2/invoice-pembayaran', name: 'Biro2InvoicePembayaran', component: InvoicePembayaranPage, meta: { title: 'Operasional', subtitle: 'Invoice & Pembayaran' } },
  { path: '/biro2/distribusi-barang', name: 'Biro2DistribusiBarang', component: DistribusiBarangPage, meta: { title: 'Operasional', subtitle: 'Distribusi Barang' } },
  { path: '/biro2/laporan-kerusakan', name: 'Biro2LaporanKerusakan', component: LaporanKerusakanPage, meta: { title: 'Verifikasi', subtitle: 'Laporan Kerusakan' } },
  { path: '/biro2/audit-aktivitas', name: 'Biro2AuditAktivitas', component: AuditAktivitasPage, meta: { title: 'Verifikasi', subtitle: 'Log Aktivitas' } },
  { path: '/biro2/laporan-pengadaan', name: 'Biro2LaporanPengadaan', component: LaporanPengadaanPage, meta: { title: 'Pelaporan', subtitle: 'Laporan Pengadaan' } },
  { path: '/biro2/riwayat-pengadaan', name: 'Biro2RiwayatPengadaan', component: RiwayatPengadaanPage, meta: { title: 'Pelaporan', subtitle: 'Riwayat Pengadaan' } },
]
