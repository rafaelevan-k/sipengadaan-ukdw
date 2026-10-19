import DashboardPage from '../pages/Biro2/DashboardPage.vue'
import Biro2KasirBeranda from '../pages/Biro2/Dashboards/Biro2KasirBeranda.vue'
import Biro2KasirRiwayatPembayaranPage from '../pages/Biro2/Biro2KasirRiwayatPembayaranPage.vue'
import PengajuanMasukPage from '../pages/Biro2/PengajuanMasukPage.vue'
import MonitoringAnggaranPage from '../pages/Biro2/MonitoringAnggaranPage.vue'
import PembelianSupplierPage from '../pages/Biro2/PembelianSupplierPage.vue'
import DataSupplierPage from '../pages/Biro2/DataSupplierPage.vue'
import InvoicePembayaranPage from '../pages/Biro2/InvoicePembayaranPage.vue'
import DistribusiBarangPage from '../pages/Biro2/DistribusiBarangPage.vue'
import LaporanKerusakanPage from '../pages/Biro2/LaporanKerusakanPage.vue'
import AuditAktivitasPage from '../pages/Biro2/AuditAktivitasPage.vue'
import LaporanPengadaanPage from '../pages/Biro2/LaporanPengadaanPage.vue'
import RekapitulasiPage from '../pages/Biro2/RekapitulasiPage.vue'
import RiwayatPengadaanPage from '../pages/Biro2/RiwayatPengadaanPage.vue'
import PengaturanPage from '../pages/Biro2/PengaturanPage.vue'
import PengaturanUnitPage from '../pages/Biro2/PengaturanUnitPage.vue'
import AccessDeniedPage from '../pages/Biro2/AccessDeniedPage.vue'

// Role definitions
const ROLE_KEPALA = 'kepala_biro_2'
const ROLE_LOGISTIK = 'unit_logistik_inventaris'
const ROLE_KASIR = 'unit_kasir'

export default [
  // Redirect sementara selama autentikasi belum tersedia.
  { path: '/biro2', redirect: { name: 'KepalaDashboard' } },
  { path: '/biro2/dashboard', redirect: { name: 'KepalaDashboard' } },
  { path: '/biro2/kepala', redirect: { name: 'KepalaDashboard' } },

  // ==========================================
  // ROUTE KEPALA BIRO 2
  // ==========================================
  {
    path: '/biro2/kepala/dashboard',
    name: 'KepalaDashboard',
    component: DashboardPage,
    meta: { allowedRoles: [ROLE_KEPALA], title: 'Utama', subtitle: 'Dashboard' },
  },
  {
    path: '/biro2/kepala/pengajuan-masuk',
    name: 'KepalaPengajuanMasuk',
    component: PengajuanMasukPage,
    meta: { allowedRoles: [ROLE_KEPALA], title: 'Utama', subtitle: 'Pengajuan Masuk' },
  },
  {
    path: '/biro2/kepala/monitoring-anggaran',
    name: 'KepalaMonitoringAnggaran',
    component: MonitoringAnggaranPage,
    meta: { allowedRoles: [ROLE_KEPALA], title: 'Utama', subtitle: 'Monitoring Anggaran' },
  },
  {
    path: '/biro2/kepala/pembelian-supplier',
    name: 'KepalaPembelianSupplier',
    redirect: { name: 'Biro2AccessDenied' },
  },
  {
    path: '/biro2/kepala/data-supplier',
    name: 'KepalaDataSupplier',
    component: DataSupplierPage,
    meta: { allowedRoles: [ROLE_KEPALA], title: 'Utama', subtitle: 'Data Supplier' },
  },
  {
    path: '/biro2/kepala/invoice-pembayaran',
    name: 'KepalaInvoicePembayaran',
    component: InvoicePembayaranPage,
    meta: { allowedRoles: [ROLE_KEPALA], title: 'Keuangan', subtitle: 'Invoice & Pembayaran' },
  },
  {
    path: '/biro2/kepala/distribusi-barang',
    name: 'KepalaDistribusiBarang',
    component: DistribusiBarangPage,
    meta: { allowedRoles: [ROLE_KEPALA], title: 'Pengadaan', subtitle: 'Distribusi Barang' },
  },
  {
    path: '/biro2/kepala/laporan-kerusakan',
    name: 'KepalaLaporanKerusakan',
    component: LaporanKerusakanPage,
    meta: { allowedRoles: [ROLE_KEPALA], title: 'Verifikasi', subtitle: 'Laporan Kerusakan' },
  },
  {
    path: '/biro2/kepala/log-aktivitas',
    name: 'KepalaLogAktivitas',
    component: AuditAktivitasPage,
    meta: { allowedRoles: [ROLE_KEPALA], title: 'Verifikasi', subtitle: 'Log Aktivitas' },
  },
  {
    path: '/biro2/kepala/pengaturan',
    name: 'KepalaPengaturan',
    component: PengaturanPage,
    meta: { allowedRoles: [ROLE_KEPALA], title: 'Sistem', subtitle: 'Pengaturan' },
  },
  {
    path: '/biro2/kepala/laporan-pengadaan',
    name: 'KepalaLaporanPengadaan',
    component: LaporanPengadaanPage,
    meta: { allowedRoles: [ROLE_KEPALA], title: 'Pelaporan', subtitle: 'Arsip Pengadaan' },
  },
  {
    path: '/biro2/kepala/rekapitulasi',
    name: 'KepalaRekapitulasi',
    component: RekapitulasiPage,
    meta: { allowedRoles: [ROLE_KEPALA], title: 'Pelaporan', subtitle: 'Rekapitulasi' },
  },
  {
    path: '/biro2/kepala/riwayat-pengadaan',
    redirect: { name: 'KepalaLaporanPengadaan' },
  },

  // ==========================================
  // ROUTE UNIT LOGISTIK & INVENTARIS
  // ==========================================
  {
    path: '/biro2/logistik/pengajuan-masuk',
    name: 'LogistikPengajuanMasuk',
    component: PengajuanMasukPage,
    meta: {
      allowedRoles: [ROLE_LOGISTIK, ROLE_KEPALA],
      title: 'Utama',
      subtitle: 'Pengajuan Masuk',
    },
  },
  {
    path: '/biro2/logistik/dashboard',
    redirect: { name: 'LogistikPengajuanMasuk' },
  },
  {
    path: '/biro2/logistik/proses-pengadaan',
    redirect: { name: 'LogistikPengajuanMasuk' },
  },
  {
    path: '/biro2/logistik/pembelian-supplier',
    name: 'LogistikPembelianSupplier',
    component: PembelianSupplierPage,
    meta: { allowedRoles: [ROLE_LOGISTIK], title: 'Pengadaan', subtitle: 'Pembelian' },
  },
  {
    path: '/biro2/logistik/data-supplier',
    name: 'LogistikDataSupplier',
    component: DataSupplierPage,
    meta: {
      allowedRoles: [ROLE_LOGISTIK, ROLE_KEPALA],
      title: 'Pengadaan',
      subtitle: 'Data Supplier',
    },
  },
  {
    path: '/biro2/logistik/distribusi-barang',
    name: 'LogistikDistribusiBarang',
    component: DistribusiBarangPage,
    meta: {
      allowedRoles: [ROLE_LOGISTIK, ROLE_KEPALA],
      title: 'Pengadaan',
      subtitle: 'Distribusi Barang',
    },
  },
  {
    path: '/biro2/logistik/laporan-kerusakan',
    name: 'LogistikLaporanKerusakan',
    component: LaporanKerusakanPage,
    meta: {
      allowedRoles: [ROLE_LOGISTIK, ROLE_KEPALA],
      title: 'Verifikasi',
      subtitle: 'Laporan Kerusakan',
    },
  },
  {
    path: '/biro2/logistik/riwayat-pengadaan',
    name: 'LogistikRiwayatPengadaan',
    component: RiwayatPengadaanPage,
    meta: {
      allowedRoles: [ROLE_LOGISTIK],
      title: 'Pelaporan',
      subtitle: 'Riwayat Pengadaan',
    },
  },
  {
    path: '/biro2/logistik/pengaturan',
    name: 'LogistikPengaturan',
    component: PengaturanUnitPage,
    meta: {
      allowedRoles: [ROLE_LOGISTIK],
      title: 'Sistem',
      subtitle: 'Pengaturan',
    },
  },

  // ==========================================
  // ROUTE UNIT KASIR
  // ==========================================
  {
    path: '/biro2/kasir/beranda',
    name: 'KasirBeranda',
    component: Biro2KasirBeranda,
    meta: { allowedRoles: [ROLE_KASIR, ROLE_KEPALA], title: 'Utama', subtitle: 'Beranda' },
  },
  {
    path: '/biro2/kasir/dashboard',
    redirect: { name: 'KasirBeranda' },
  },
  {
    path: '/biro2/kasir/invoice-pembayaran',
    name: 'KasirInvoicePembayaran',
    component: InvoicePembayaranPage,
    meta: {
      allowedRoles: [ROLE_KASIR, ROLE_KEPALA],
      title: 'Keuangan',
      subtitle: 'Invoice & Pembayaran',
    },
  },
  {
    path: '/biro2/kasir/riwayat-pembayaran',
    name: 'KasirRiwayatPembayaran',
    component: Biro2KasirRiwayatPembayaranPage,
    meta: {
      allowedRoles: [ROLE_KASIR, ROLE_KEPALA],
      title: 'Keuangan',
      subtitle: 'Riwayat Pembayaran',
    },
  },
  {
    path: '/biro2/kasir/pengaturan',
    name: 'KasirPengaturan',
    component: PengaturanUnitPage,
    meta: {
      allowedRoles: [ROLE_KASIR],
      title: 'Sistem',
      subtitle: 'Pengaturan',
    },
  },

  // ==========================================
  // ACCESS DENIED PAGE
  // ==========================================
  {
    path: '/biro2/access-denied',
    name: 'Biro2AccessDenied',
    component: AccessDeniedPage,
    meta: { title: 'Sistem', subtitle: 'Akses Ditolak' },
  },
]
