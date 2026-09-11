<template>
  <Biro2Layout>
    <div class="bg-gray-50 min-h-full">
      <!-- Page Header -->
      <div class="bg-white border-b border-gray-200 px-8 py-4">
        <div class="flex justify-between items-center">
          <div>
            <h1 class="text-2xl font-light tracking-tight text-gray-900">Pengajuan Masuk</h1>
            <p class="text-sm text-gray-400 mt-1 uppercase tracking-widest font-medium">
              Kelola Permohonan & Approval Pengadaan
            </p>
          </div>
          <div class="flex items-center gap-3">
            <button
              :disabled="loading"
              class="text-sm font-bold text-white bg-[#2F6B3F] hover:bg-[#245230] px-4 py-2 transition-colors flex items-center gap-2"
              @click="refreshData"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                />
              </svg>
              Refresh Data
            </button>
          </div>
        </div>
      </div>

      <div class="px-8 py-6 max-w-[1400px] mx-auto space-y-5">
        <!-- TOP SUMMARY SECTION -->
        <div class="grid grid-cols-4 gap-4">
          <div
            v-for="kpi in kpiCards"
            :key="kpi.key"
            class="bg-white border border-gray-200 p-5 hover:border-gray-300 transition-colors cursor-pointer group flex flex-col h-full"
          >
            <div class="flex items-start justify-between mb-4">
              <div>
                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest leading-tight">
                  {{ kpi.label }}
                </p>
                <p class="text-xs text-gray-400 mt-0.5">{{ kpi.sublabel }}</p>
              </div>
              <div :class="kpi.iconBg" class="w-7 h-7 flex items-center justify-center shrink-0">
                <svg
                  class="w-3.5 h-3.5"
                  :class="kpi.iconColor"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    :d="kpi.iconPath"
                  />
                </svg>
              </div>
            </div>
            <div class="flex items-end justify-between">
              <div>
                <span class="text-4xl font-extralight tracking-tight text-gray-900">{{
                  kpi.value
                }}</span>
                <p class="text-sm text-gray-400 mt-1.5 tracking-tight">{{ kpi.desc }}</p>
              </div>
            </div>
            <div class="mt-auto pt-4 w-full">
              <div class="h-0.5 w-full bg-gray-100">
                <div
                  :class="kpi.barColor"
                  :style="{ width: kpi.barPct + '%' }"
                  class="h-full"
                ></div>
              </div>
            </div>
          </div>
        </div>

        <!-- URGENT HORIZONTAL SUMMARY -->
        <section class="bg-white border border-gray-200 shadow-sm overflow-hidden">
          <div
            class="px-5 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
          >
            <div class="flex items-center gap-3 min-w-0">
              <div class="w-9 h-9 bg-rose-50 text-rose-500 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                  />
                </svg>
              </div>
              <div class="min-w-0">
                <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest">
                  Permohonan Mendesak
                </h2>
                <p class="text-[11px] text-gray-400 mt-1">
                  {{ urgentItems.length }} permohonan perlu perhatian
                </p>
              </div>
            </div>
            <a
              href="#"
              class="text-[10px] font-bold text-[#2F6B3F] hover:underline uppercase tracking-widest whitespace-nowrap self-start sm:self-auto"
              >Lihat Semua</a
            >
          </div>

          <div
            v-if="urgentItems.length"
            class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-5 gap-px bg-gray-100"
          >
            <div
              v-for="urgent in urgentItems"
              :key="urgent.id"
              class="bg-white p-4 min-w-0 min-h-[126px] hover:bg-gray-50/50 transition-colors"
            >
              <p
                class="font-bold text-sm text-gray-800 leading-snug min-h-[2.5rem]"
                :title="urgent.barang"
              >
                {{ urgent.barang }}
              </p>
              <p class="text-xs text-gray-500 mt-1 min-h-4" :title="urgent.unit">
                {{ urgent.unit }}
              </p>
              <div class="mt-3 flex flex-wrap items-center gap-2">
                <span
                  class="text-[10px] font-bold text-rose-700 bg-rose-50 border border-rose-200 px-2 py-0.5 shrink-0"
                  >{{ urgent.sla }}</span
                >
                <span
                  class="text-[10px] text-gray-400 font-bold uppercase leading-tight break-words"
                  :title="urgent.stage"
                  >{{ urgent.stage }}</span
                >
              </div>
            </div>
          </div>
          <div v-else class="px-5 py-4 flex items-center text-xs text-gray-400">
            Tidak ada permohonan yang mendekati deadline.
          </div>
        </section>

        <!-- FILTER & MAIN TABLE -->
        <div class="space-y-5">
            <!-- FILTER SECTION -->
            <div class="bg-white border border-gray-200 p-4">
              <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 gap-3">
                <div class="md:col-span-2 relative">
                  <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Cari ID Pengajuan atau Barang..."
                    class="w-full pl-9 pr-3 py-2 bg-gray-50 border border-gray-300 text-sm focus:ring-1 focus:ring-[#2F6B3F] outline-none text-gray-700 placeholder-gray-400"
                  />
                  <svg
                    class="w-4 h-4 text-gray-400 absolute left-3 top-2.5"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                    />
                  </svg>
                </div>
                <div>
                  <select
                    v-model="filterStatus"
                    class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm text-gray-700 focus:ring-1 focus:ring-[#2F6B3F] outline-none"
                  >
                    <option value="">Status (Semua)</option>
                    <option>Menunggu Verifikasi</option>
                    <option>Pending Kepala Biro</option>
                    <option>Pending WR2</option>
                  </select>
                </div>
                <div>
                  <select
                    v-model="filterUnit"
                    class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm text-gray-700 focus:ring-1 focus:ring-[#2F6B3F] outline-none"
                  >
                    <option value="">Unit Pemohon</option>
                    <option>FTI</option>
                    <option>BAA</option>
                  </select>
                </div>
                <div>
                  <select
                    v-model="filterPriority"
                    class="w-full px-3 py-2 bg-gray-50 border border-gray-300 text-sm text-gray-700 focus:ring-1 focus:ring-[#2F6B3F] outline-none"
                  >
                    <option value="">Prioritas</option>
                    <option>Tinggi</option>
                    <option>Sedang</option>
                    <option>Rendah</option>
                  </select>
                </div>
                <div>
                  <button
                    class="w-full px-4 py-2 bg-gray-100 hover:bg-gray-200 border border-gray-300 text-gray-600 text-sm font-bold transition-colors"
                    @click="resetFilters"
                  >
                    Reset Filter
                  </button>
                </div>
              </div>
            </div>

            <!-- MAIN TABLE -->
            <div class="bg-white border border-gray-200 overflow-hidden">
              <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                  <thead>
                    <tr
                      class="text-xs font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50"
                    >
                      <th class="px-5 py-4">ID & Unit</th>
                      <th class="px-5 py-4">Barang Utama</th>
                      <th class="px-5 py-4">Est. Anggaran</th>
                      <th class="px-5 py-4">Prioritas</th>
                      <th class="px-5 py-4">Status & SLA</th>
                      <th class="px-5 py-4 text-center">Aksi</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-gray-50">
                    <tr
                      v-for="req in incomingRequests"
                      :key="req.id"
                      class="hover:bg-gray-50/50 transition-colors"
                    >
                      <td class="px-5 py-4">
                        <p class="font-mono text-gray-500 text-xs">{{ req.id }}</p>
                        <p class="font-bold text-gray-800 text-xs mt-1">{{ req.unit }}</p>
                        <p class="text-xs text-gray-400 mt-0.5">{{ req.tanggal }}</p>
                      </td>
                      <td class="px-5 py-4">
                        <p class="font-bold text-gray-800">{{ req.barang }}</p>
                        <p
                          class="text-xs text-gray-500 mt-1 max-w-[200px] truncate"
                          :title="req.alasan"
                        >
                          {{ req.alasan }}
                        </p>
                      </td>
                      <td class="px-5 py-4 font-bold text-gray-700">{{ req.anggaran }}</td>
                      <td class="px-5 py-4">
                        <span
                          :class="priorityClass(req.prioritas)"
                          class="px-2 py-1 text-[10px] font-bold uppercase tracking-widest border"
                          >{{ req.prioritas }}</span
                        >
                      </td>
                      <td class="px-5 py-4">
                        <p>
                          <span
                            :class="statusClass(req.status)"
                            class="text-[10px] font-bold px-2 py-1 border uppercase tracking-wider inline-block"
                            >{{ req.status }}</span
                          >
                        </p>
                        <p class="text-xs text-gray-500 mt-1">Pending: {{ req.pendingDi }}</p>
                        <p
                          :class="
                            req.slaOverdue
                              ? 'text-rose-600 font-bold'
                              : 'text-amber-600 font-medium'
                          "
                          class="text-xs mt-1"
                        >
                          {{ req.sla }}
                        </p>
                      </td>
                      <td class="px-5 py-4">
                        <div class="flex items-center justify-center gap-2">
                          <button
                            class="text-xs font-bold text-gray-600 border border-gray-300 px-3 py-1.5 hover:bg-gray-100 transition-colors"
                            @click="handleAction('Detail', req)"
                          >
                            Detail
                          </button>

                          <div
                            class="relative group flex gap-2"
                            v-if="req.can_decide"
                          >
                            <button
                              class="text-xs font-bold text-white bg-[#2F6B3F] border border-[#2F6B3F] px-3 py-1.5 hover:bg-[#245230] transition-colors"
                              @click="handleAction('Approve', req)"
                            >
                              Approve
                            </button>
                            <button
                              class="text-xs font-bold text-white bg-rose-700 border border-rose-700 px-3 py-1.5 hover:bg-rose-800 transition-colors"
                              @click="handleAction('Tolak', req)"
                            >
                              Tolak
                            </button>
                          </div>
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

        </div>
      </div>
  </Biro2Layout>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import { useAlert } from '../../composables/useAlert'
import { useIncomingRequestStore } from '../../stores/incoming-request.store'

const store = useIncomingRequestStore()
const { items, meta, loading, error } = storeToRefs(store)
const { showConfirm, showConfirmInput, showSuccess, showError, showInfo } = useAlert()
const searchQuery = ref('')
const filterStatus = ref('')
const filterUnit = ref('')
const filterPriority = ref('')
let filterTimer = null

const currentFilters = () => ({
  q: searchQuery.value.trim(),
  status: filterStatus.value,
  unit: filterUnit.value,
  prioritas: filterPriority.value,
})

const fetchData = async (showFailure = false) => {
  const loaded = await store.fetchAll(currentFilters())
  if (!loaded && showFailure) {
    await showError('Data Gagal Dimuat', error.value || 'Data pengajuan masuk gagal dimuat.')
  }
}

const refreshData = () => fetchData(true)
const resetFilters = () => {
  searchQuery.value = ''
  filterStatus.value = ''
  filterUnit.value = ''
  filterPriority.value = ''
}

const handleAction = async (action, req) => {
  if (action === 'Detail') {
    const detail = await store.fetchDetail(req.permohonan_id)
    if (!detail) {
      await showError('Detail Gagal Dimuat', error.value || 'Detail pengajuan gagal dimuat.')
      return
    }

    const rejectionNotes = detail.approval
      .filter(
        (approval) =>
          approval.status.toLowerCase() === 'ditolak' && approval.catatan?.trim(),
      )
      .map((approval) => `${approval.level_label}: ${approval.catatan.trim()}`)

    const detailMessage = [
      `${detail.barang} (${detail.qty}) dari ${detail.unit}. ${detail.alasan} Estimasi anggaran ${detail.anggaran}.`,
      rejectionNotes.length ? `Alasan penolakan: ${rejectionNotes.join(' | ')}` : '',
    ]
      .filter(Boolean)
      .join(' ')

    await showInfo(`Detail ${detail.id}`, detailMessage, {
      actionText: detail.surat_permintaan_pembelian_url ? 'Lihat Surat' : '',
      actionUrl: detail.surat_permintaan_pembelian_url || '',
    })
    return
  }

  const decision = action === 'Approve' ? 'approve' : 'tolak'
  const isApproval = decision === 'approve'
  let rejectionReason = ''

  if (isApproval) {
    const confirmed = await showConfirm({
      title: 'Approve Pengajuan?',
      message: `Apakah Anda yakin ingin menyetujui pengajuan ${req.id} untuk ${req.barang}? Tindakan ini akan diproses dan tidak dapat dibatalkan dari halaman ini.`,
      confirmText: 'Ya, Approve',
      cancelText: 'Batal',
      type: 'confirm',
      confirmButtonClass: 'bg-[#2F6B3F] text-white hover:bg-[#245230] focus:ring-[#2F6B3F]',
    })

    if (!confirmed) return
  } else {
    const rejection = await showConfirmInput({
      title: 'Tolak Pengajuan?',
      message: `Pengajuan ${req.id} untuk ${req.barang} akan ditolak. Masukkan alasan penolakan agar dapat dibaca Unit Pemohon dan tercatat di riwayat pengajuan.`,
      confirmText: 'Ya, Tolak',
      cancelText: 'Batal',
      type: 'confirm',
      confirmButtonClass: 'bg-rose-600 text-white hover:bg-rose-700 focus:ring-rose-600',
      inputLabel: 'Alasan penolakan',
      inputPlaceholder: 'Tuliskan alasan penolakan secara jelas...',
      inputRequired: true,
    })

    if (!rejection.confirmed) return

    rejectionReason = rejection.value
  }

  const decided = await store.decide(req.permohonan_id, decision, rejectionReason)
  if (!decided) {
    await showError('Aksi Gagal', error.value || `${action} gagal diproses untuk ${req.id}.`)
    return
  }

  await store.fetchAll(currentFilters())
  await showSuccess('Aksi Berhasil', `${action} berhasil diproses untuk ${req.id}`)
}

const kpiCards = ref([
  {
    key: 'baru',
    label: 'Permohonan Baru',
    sublabel: 'Masuk Hari Ini',
    value: 0,
    desc: 'Belum disentuh',
    iconBg: 'bg-blue-50',
    iconColor: 'text-blue-600',
    barColor: 'bg-blue-400',
    barPct: 20,
    iconPath: 'M12 6v6m0 0v6m0-6h6m-6 0H6',
  },
  {
    key: 'verifikasi',
    label: 'Menunggu Verifikasi',
    sublabel: 'Tugas Biro 2',
    value: 0,
    desc: 'Perlu pemeriksaan dokumen',
    iconBg: 'bg-amber-50',
    iconColor: 'text-amber-600',
    barColor: 'bg-amber-400',
    barPct: 60,
    iconPath:
      'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
  },
  {
    key: 'approval',
    label: 'Menunggu Approval',
    sublabel: 'Kepala Biro 2',
    value: 0,
    desc: 'Sudah diverifikasi',
    iconBg: 'bg-purple-50',
    iconColor: 'text-purple-600',
    barColor: 'bg-purple-400',
    barPct: 35,
    iconPath:
      'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
  },
  {
    key: 'sla',
    label: 'SLA Mendekati Deadline',
    sublabel: 'Kurang dari 24 Jam',
    value: 0,
    desc: 'Aksi segera diperlukan',
    iconBg: 'bg-rose-50',
    iconColor: 'text-rose-600',
    barColor: 'bg-rose-400',
    barPct: 100,
    iconPath: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
  },
])

const incomingRequests = computed(() => items.value)
const urgentItems = computed(() => meta.value?.urgent_items ?? [])

watch(
  meta,
  (responseMeta) => {
    if (!responseMeta) return

    const values = {
      baru: responseMeta.summary.permohonan_baru,
      verifikasi: responseMeta.summary.menunggu_verifikasi,
      approval: responseMeta.summary.menunggu_approval,
      sla: responseMeta.summary.sla_mendekati_deadline,
    }

    kpiCards.value.forEach((card) => {
      card.value = values[card.key] ?? 0
    })
  },
  { immediate: true },
)

watch(
  [searchQuery, filterStatus, filterUnit, filterPriority],
  () => {
    if (filterTimer !== null) clearTimeout(filterTimer)
    filterTimer = setTimeout(() => fetchData(), 300)
  },
  { immediate: true },
)

onBeforeUnmount(() => {
  if (filterTimer !== null) clearTimeout(filterTimer)
})

const statusClass = (s) =>
  ({
    'Menunggu Verifikasi': 'bg-amber-50 text-amber-800 border-amber-200',
    'Pending Kepala Biro': 'bg-orange-50 text-orange-800 border-orange-200',
    'Pending WR2': 'bg-purple-50 text-purple-800 border-purple-200',
    'Revisi Unit Pemohon': 'bg-yellow-50 text-yellow-800 border-yellow-200',
    Disetujui: 'bg-emerald-50 text-emerald-800 border-emerald-200',
    Ditolak: 'bg-rose-50 text-rose-800 border-rose-200',
  })[s] || 'bg-gray-50 text-gray-600 border-gray-200'

const priorityClass = (p) =>
  ({
    Tinggi: 'bg-rose-50 text-rose-700 border-rose-200',
    Sedang: 'bg-amber-50 text-amber-700 border-amber-200',
    Rendah: 'bg-emerald-50 text-emerald-700 border-emerald-200',
  })[p] || 'bg-gray-50 text-gray-500 border-gray-200'
</script>
