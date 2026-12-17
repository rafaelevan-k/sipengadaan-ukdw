<template>
  <section class="mb-6 border border-gray-200 bg-white">
    <header
      class="flex flex-col gap-4 border-b border-gray-100 px-5 py-4 lg:flex-row lg:items-center lg:justify-between lg:px-6"
    >
      <div>
        <h2 class="app-card-title">
          Monitoring Anggaran per Unit
        </h2>
        <p class="mt-0.5 text-xs text-gray-400">
          Realisasi pengadaan — Tahun Anggaran {{ selectedYear }}
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <label for="budget-year" class="text-xs font-bold uppercase tracking-wider text-gray-500"
          >Tahun</label
        >
        <AppFilterSelect
          id="budget-year"
          v-model.number="selectedYear"
          @change="loadBudgets"
          label="Filter tahun"
          class="w-24"
          :options="[
            ...(yearOptions).map((year) => ({ value: year, label: String(year) })),
          ]"
        />
        <button
          type="button"
          class="bg-[#2F6B3F] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#245230]"
          @click="openCreateModal"
        >
          + Tambah Anggaran
        </button>
      </div>
    </header>

    <div
      v-if="error && !showModal"
      class="flex items-center justify-between gap-4 border-b border-rose-200 bg-rose-50 px-5 py-3 text-sm text-rose-700"
    >
      <span>{{ error }}</span>
      <button type="button" class="shrink-0 font-bold hover:underline" @click="loadBudgets">
        Coba lagi
      </button>
    </div>

    <div v-if="loading && items.length === 0" class="px-6 py-12 text-center text-sm font-semibold text-gray-500">
      Memuat data anggaran...
    </div>

    <div v-else-if="items.length > 0" class="overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead>
          <tr
            class="border-b border-gray-100 bg-gray-50/50 text-[10px] font-bold uppercase tracking-widest text-gray-400"
          >
            <th class="px-4 py-3">Unit</th>
            <th class="whitespace-nowrap px-4 py-3 text-right">Total Dana Anggaran</th>
            <th class="whitespace-nowrap px-4 py-3 text-right">Total Permohonan</th>
            <th class="whitespace-nowrap px-4 py-3 text-right">Total Disetujui</th>
            <th class="whitespace-nowrap px-4 py-3 text-right">Realisasi Pembelian</th>
            <th class="whitespace-nowrap px-4 py-3 text-right">Sisa Anggaran</th>
            <th class="whitespace-nowrap px-4 py-3">% Penggunaan</th>
            <th class="whitespace-nowrap px-4 py-3 text-center">Aksi</th>
          </tr>
        </thead>
        <tbody class="app-stagger-rows divide-y divide-gray-50">
          <tr
            v-for="budget in items"
            :key="budget.anggaran_id"
            class="transition-colors hover:bg-gray-50/70"
          >
            <td class="px-4 py-4 font-semibold text-gray-800">{{ budget.nama_unit }}</td>
            <td class="whitespace-nowrap px-4 py-4 text-right font-semibold text-gray-800">
              {{ formatCurrency(budget.total_anggaran) }}
            </td>
            <td class="whitespace-nowrap px-4 py-4 text-right text-gray-600">
              {{ formatCurrency(budget.total_permohonan) }}
            </td>
            <td class="whitespace-nowrap px-4 py-4 text-right font-semibold text-gray-800">
              {{ formatCurrency(budget.total_disetujui) }}
            </td>
            <td class="whitespace-nowrap px-4 py-4 text-right font-semibold text-gray-800">
              {{ formatCurrency(budget.realisasi_pembelian) }}
            </td>
            <td
              class="whitespace-nowrap px-4 py-4 text-right"
              :class="usageTextClass(budget.persentase_penggunaan)"
            >
              {{ formatCurrency(budget.sisa_anggaran) }}
            </td>
            <td class="min-w-[170px] px-4 py-4">
              <div class="flex items-center gap-2">
                <div class="h-1.5 flex-1 bg-gray-100">
                  <div
                    :style="{ width: `${Math.min(budget.persentase_penggunaan, 100)}%` }"
                    :class="usageBarClass(budget.persentase_penggunaan)"
                    class="app-bar-grow-x h-full transition-all"
                  ></div>
                </div>
                <span
                  :class="usageTextClass(budget.persentase_penggunaan)"
                  class="w-14 shrink-0 text-right text-[11px] font-semibold"
                >
                  {{ formatPercentage(budget.persentase_penggunaan) }}
                </span>
              </div>
            </td>
            <td class="px-4 py-4 text-center">
              <button
                type="button"
                class="border border-gray-300 px-3 py-1 text-[10px] font-bold text-gray-600 transition-colors hover:bg-gray-100"
                @click="openEditModal(budget)"
              >
                Edit
              </button>
            </td>
          </tr>
        </tbody>
        <tfoot>
          <tr class="border-t border-gray-200 bg-gray-50 font-bold text-gray-700">
            <td class="px-4 py-3">TOTAL</td>
            <td class="whitespace-nowrap px-4 py-3 text-right">
              {{ formatCurrency(totals.total_anggaran) }}
            </td>
            <td class="whitespace-nowrap px-4 py-3 text-right">
              {{ formatCurrency(totals.total_permohonan) }}
            </td>
            <td class="whitespace-nowrap px-4 py-3 text-right">
              {{ formatCurrency(totals.total_disetujui) }}
            </td>
            <td class="whitespace-nowrap px-4 py-3 text-right">
              {{ formatCurrency(totals.realisasi_pembelian) }}
            </td>
            <td class="whitespace-nowrap px-4 py-3 text-right">
              {{ formatCurrency(totals.sisa_anggaran) }}
            </td>
            <td class="px-4 py-3">{{ formatPercentage(totals.persentase_penggunaan) }}</td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>

    <div v-else class="px-6 py-12 text-center">
      <p class="text-sm font-semibold text-gray-600">
        Belum ada anggaran untuk tahun {{ selectedYear }}
      </p>
      <p class="mt-1 text-xs text-gray-400">
        Gunakan tombol Tambah Anggaran untuk membuat data pertama.
      </p>
    </div>

    <footer class="flex flex-wrap gap-4 border-t border-gray-100 bg-gray-50/50 px-5 py-3 lg:px-6">
      <div class="flex items-center gap-1.5">
        <span class="h-1.5 w-2.5 bg-[#2F6B3F]"></span
        ><span class="text-[11px] text-gray-500">Aman (&lt;70%)</span>
      </div>
      <div class="flex items-center gap-1.5">
        <span class="h-1.5 w-2.5 bg-amber-400"></span
        ><span class="text-[11px] text-gray-500">Perhatian (70–&lt;90%)</span>
      </div>
      <div class="flex items-center gap-1.5">
        <span class="h-1.5 w-2.5 bg-rose-500"></span
        ><span class="text-[11px] text-gray-500">Kritis (≥90%)</span>
      </div>
    </footer>

    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-gray-900/60 backdrop-blur-sm" @click="closeModal"></div>
      <div
        class="relative z-10 flex max-h-[92vh] w-full max-w-2xl flex-col border border-gray-200 bg-white shadow-xl"
      >
        <div
          class="flex items-center justify-between border-b border-gray-200 bg-gray-50 px-6 py-4"
        >
          <div>
            <h3 class="text-sm font-bold uppercase tracking-widest text-gray-800">
              {{ editingId ? 'Edit Anggaran' : 'Tambah Anggaran' }}
            </h3>
            <p class="mt-1 text-xs text-gray-400">
              Masukkan angka; format Rp dan titik ditambahkan otomatis.
            </p>
          </div>
          <button
            type="button"
            class="text-gray-400 transition-colors hover:text-gray-600"
            @click="closeModal"
          >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M6 18L18 6M6 6l12 12"
              />
            </svg>
          </button>
        </div>

        <form class="overflow-y-auto" @submit.prevent="submitForm">
          <div class="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2">
            <div class="relative z-20 sm:col-span-2">
              <label
                for="budget-unit"
                class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-700"
              >
                Nama Unit / Role Unit
              </label>
              <AppFilterSelect
                id="budget-unit"
                v-model="form.nama_unit"
                label="Pilih role unit"
                class="w-full"
                :disabled="unitsLoading || Boolean(unitsError) || !availableUnitOptions.length"
                :options="[
                  { value: '', label: unitsLoading ? 'Memuat role unit...' : 'Pilih role unit', disabled: true },
                  ...availableUnitOptions.map((unit) => ({ value: unit.name, label: unit.name + ' (' + unit.code + ')' })),
                ]"
              />
              <p
                v-if="!unitsLoading && !unitsError && !availableUnitOptions.length"
                class="mt-1 text-xs text-gray-500"
              >
                {{ unitOptions.length ? 'Semua role unit sudah memiliki anggaran.' : 'Role unit belum tersedia.' }}
              </p>
              <p v-if="unitsError" class="mt-1 text-xs text-rose-600">{{ unitsError }}</p>
              <p v-if="fieldError('nama_unit')" class="mt-1 text-xs text-rose-600">
                {{ fieldError('nama_unit') }}
              </p>
            </div>
            <div class="sm:col-span-2">
              <label class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-700"
                >Tahun Anggaran</label
              >
              <input
                v-model.number="form.tahun_anggaran"
                type="number"
                min="2000"
                max="2100"
                required
                :disabled="Boolean(editingId)"
                class="w-full border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-700 outline-none focus:border-[#2F6B3F] disabled:cursor-not-allowed disabled:text-gray-400"
              />
            </div>

            <div class="sm:col-span-2">
              <label
                for="total-anggaran"
                class="mb-1.5 block text-xs font-bold uppercase tracking-widest text-gray-700"
              >
                Total Dana Anggaran
              </label>
              <CurrencyIntegerInput
                id="total-anggaran"
                v-model="form.total_anggaran"
                required
                class="w-full border border-gray-300 bg-gray-50 px-3 py-2 text-sm text-gray-700 outline-none focus:border-[#2F6B3F]"
              />
              <p v-if="fieldError('total_anggaran')" class="mt-1 text-xs text-rose-600">
                {{ fieldError('total_anggaran') }}
              </p>
            </div>

            <div class="sm:col-span-2 border border-emerald-100 bg-emerald-50/60 p-4">
              <p class="text-[10px] font-bold uppercase tracking-widest text-emerald-700">
                Perhitungan Otomatis
              </p>
              <p class="mt-1 text-xs leading-relaxed text-emerald-900">
                Total permohonan, total disetujui, dan realisasi pembelian akan dihitung otomatis
                dari data pengadaan dan diperbarui setelah proses pengadaan tercatat.
              </p>
            </div>

            <div
              v-if="formError || error"
              class="sm:col-span-2 border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"
            >
              {{ formError || error }}
            </div>
          </div>

          <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4">
            <button
              type="button"
              class="border border-gray-300 px-4 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100"
              @click="closeModal"
            >
              Batal
            </button>
            <button
              type="submit"
              :disabled="saving"
              class="border border-[#2F6B3F] bg-[#2F6B3F] px-4 py-2 text-xs font-bold text-white hover:bg-[#245230] disabled:cursor-wait disabled:opacity-60"
            >
              {{ saving ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <AppAlertModal
      :show="showSuccessModal"
      type="success"
      :title="successTitle"
      :message="successMessage"
      confirm-text="Tutup sekarang"
      confirm-button-class="bg-rose-600 text-white hover:bg-rose-700 focus:ring-rose-600"
      @confirm="closeSuccessModal"
      @close="closeSuccessModal"
    />
  </section>
</template>

<script setup lang="ts">
import AppFilterSelect from '@/components/common/AppFilterSelect.vue'
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { storeToRefs } from 'pinia'
import AppAlertModal from '../AppAlertModal.vue'
import CurrencyIntegerInput from './CurrencyIntegerInput.vue'
import {
  useAnggaranStore,
  type AnggaranUnit,
  type AnggaranUnitPayload,
} from '../../stores/anggaran.store'
import { getJson } from '../../services/api'

const MAX_NOMINAL = 4_294_967_295
type BudgetForm = {
  nama_unit: string
  tahun_anggaran: number
  total_anggaran: number | null
}
type UnitOption = { code: string; name: string }
type UnitOptionsResponse = { data: UnitOption[] }

const store = useAnggaranStore()
const { items, loading, saving, error, validationErrors } = storeToRefs(store)
const currentYear = new Date().getFullYear()
const yearOptions = Array.from(
  { length: Math.max(1, currentYear - 2025 + 1) },
  (_, index) => currentYear - index,
)
const selectedYear = ref(currentYear)
const showModal = ref(false)
const showSuccessModal = ref(false)
const successCountdown = ref(5)
const successAction = ref<'created' | 'updated'>('created')
const editingId = ref<number | null>(null)
const formError = ref<string | null>(null)
const form = reactive<BudgetForm>(emptyForm())
const unitOptions = ref<UnitOption[]>([])
const unitsLoading = ref(true)
const unitsError = ref('')
let successTimer: ReturnType<typeof setInterval> | null = null

const normalizeUnitName = (value: string): string => value.trim().toLocaleLowerCase()

const budgetedUnitNames = computed(
  () => new Set(items.value.map((budget) => normalizeUnitName(budget.nama_unit))),
)

const editingUnitName = computed(() => {
  if (editingId.value === null) return null

  const budget = items.value.find((item) => item.anggaran_id === editingId.value)
  return budget ? normalizeUnitName(budget.nama_unit) : null
})

const availableUnitOptions = computed(() =>
  unitOptions.value.filter((unit) => {
    const normalizedName = normalizeUnitName(unit.name)
    const isEditingUnit = editingUnitName.value === normalizedName

    return isEditingUnit || !budgetedUnitNames.value.has(normalizedName)
  }),
)

const findUnitOption = (value: string): UnitOption | undefined =>
  availableUnitOptions.value.find((unit) => unit.name === value || unit.code === value)

function emptyForm(): BudgetForm {
  return {
    nama_unit: '',
    tahun_anggaran: selectedYear?.value ?? currentYear,
    total_anggaran: null,
  }
}

const percentage = (realized: number, budget: number): number =>
  budget === 0 ? 0 : Math.round((realized / budget) * 10_000) / 100

const successTitle = computed(() =>
  successAction.value === 'created' ? 'Anggaran Berhasil Dibuat' : 'Anggaran Berhasil Diubah',
)

const successMessage = computed(() => {
  const action = successAction.value === 'created' ? 'dibuat' : 'diubah'
  return `Data anggaran berhasil ${action}. Modal akan tertutup otomatis dalam ${successCountdown.value} detik.`
})

const totals = computed(() => {
  const result = items.value.reduce(
    (sum, item) => ({
      total_anggaran: sum.total_anggaran + item.total_anggaran,
      total_permohonan: sum.total_permohonan + item.total_permohonan,
      total_disetujui: sum.total_disetujui + item.total_disetujui,
      realisasi_pembelian: sum.realisasi_pembelian + item.realisasi_pembelian,
      sisa_anggaran: sum.sisa_anggaran + item.sisa_anggaran,
    }),
    {
      total_anggaran: 0,
      total_permohonan: 0,
      total_disetujui: 0,
      realisasi_pembelian: 0,
      sisa_anggaran: 0,
    },
  )

  return {
    ...result,
    persentase_penggunaan: percentage(result.realisasi_pembelian, result.total_anggaran),
  }
})

const formatCurrency = (value: number): string =>
  new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(value)

const formatPercentage = (value: number): string =>
  `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(value)}%`

const usageBarClass = (value: number): string =>
  value >= 90 ? 'bg-rose-500' : value >= 70 ? 'bg-amber-400' : 'bg-[#2F6B3F]'
const usageTextClass = (value: number): string =>
  value >= 90
    ? 'font-bold text-rose-600'
    : value >= 70
      ? 'font-semibold text-amber-600'
      : 'font-semibold text-green-700'
const fieldError = (field: string): string | null => validationErrors.value[field]?.[0] ?? null

const loadUnitOptions = async (): Promise<void> => {
  unitsLoading.value = true
  unitsError.value = ''

  try {
    const response = await getJson<UnitOptionsResponse>('/api/v1/unit-kerja')
    // WR2 also submits procurement requests but is not a unit role, so its
    // budget option is added here. The name must stay "Wakil Rektor 2"
    // (RequestNumberingService::WR2_UNIT_NAME) to be matched to WR2 requests.
    unitOptions.value = [
      ...response.data.filter((unit) => normalizeUnitName(unit.name) !== 'wakil rektor 2'),
      { code: 'WR2', name: 'Wakil Rektor 2' },
    ]
  } catch (cause) {
    unitsError.value = cause instanceof Error ? cause.message : 'Daftar role unit gagal dimuat.'
  } finally {
    unitsLoading.value = false
  }
}

const resetMessages = (): void => {
  formError.value = null
  error.value = null
  validationErrors.value = {}
}

const loadBudgets = async (): Promise<void> => {
  if (!yearOptions.includes(selectedYear.value)) {
    error.value = 'Tahun anggaran yang dipilih tidak tersedia.'
    return
  }
  await store.fetchByYear(selectedYear.value)
}

const assignForm = (values: BudgetForm): void => {
  Object.assign(form, values)
}

const openCreateModal = (): void => {
  resetMessages()
  editingId.value = null
  assignForm({ ...emptyForm(), tahun_anggaran: selectedYear.value })
  showModal.value = true
}

const openEditModal = (budget: AnggaranUnit): void => {
  resetMessages()
  editingId.value = budget.anggaran_id
  const unit = findUnitOption(budget.nama_unit)
  const unitName = unit?.name ?? budget.nama_unit
  assignForm({
    nama_unit: unitName,
    tahun_anggaran: budget.tahun_anggaran,
    total_anggaran: budget.total_anggaran,
  })
  showModal.value = true
}

const closeModal = (): void => {
  showModal.value = false
  editingId.value = null
  resetMessages()
}

const closeSuccessModal = (): void => {
  if (successTimer !== null) {
    clearInterval(successTimer)
    successTimer = null
  }
  showSuccessModal.value = false
}

const openSuccessModal = (action: 'created' | 'updated'): void => {
  closeSuccessModal()
  successAction.value = action
  successCountdown.value = 5
  showSuccessModal.value = true

  successTimer = setInterval(() => {
    successCountdown.value -= 1
    if (successCountdown.value <= 0) closeSuccessModal()
  }, 1000)
}

const validateForm = (): boolean => {
  const selectedUnit = findUnitOption(form.nama_unit.trim())
  if (!selectedUnit || selectedUnit.name !== form.nama_unit.trim()) {
    formError.value = 'Pilih nama unit dari daftar role unit yang tersedia.'
    return false
  }

  const totalBudget = form.total_anggaran
  if (
    totalBudget === null ||
    !Number.isInteger(totalBudget) ||
    totalBudget < 0 ||
    totalBudget > MAX_NOMINAL
  ) {
    formError.value = 'Total dana anggaran wajib berupa integer antara 0 dan Rp 4.294.967.295.'
    return false
  }

  return true
}

const submitForm = async (): Promise<void> => {
  resetMessages()
  if (!validateForm()) return

  const payload: AnggaranUnitPayload = {
    nama_unit: findUnitOption(form.nama_unit.trim())?.name ?? form.nama_unit.trim(),
    tahun_anggaran: form.tahun_anggaran,
    total_anggaran: form.total_anggaran as number,
  }

  const action = editingId.value === null ? 'created' : 'updated'
  if (await store.save(payload, editingId.value ?? undefined)) {
    closeModal()
    openSuccessModal(action)
  }
}

onMounted(() => {
  void loadBudgets()
  void loadUnitOptions()
})
onBeforeUnmount(closeSuccessModal)
</script>
