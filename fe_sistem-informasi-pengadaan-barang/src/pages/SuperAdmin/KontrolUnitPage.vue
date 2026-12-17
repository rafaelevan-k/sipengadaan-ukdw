<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import AppPagination from '@/components/common/AppPagination.vue'
import SuperAdminIcon from '@/components/Layouts/SuperAdmin/SuperAdminIcon.vue'
import SuperAdminModal from '@/components/Layouts/SuperAdmin/SuperAdminModal.vue'
import { superAdminError, useSuperAdminStore } from '@/stores/superAdmin.store'
import type { ManagedUnit } from '@/types/superAdmin'

const store = useSuperAdminStore()
const search = ref('')
const statusFilter = ref('active')
const page = ref(1)
const pageSize = 8
const success = ref('')
const formOpen = ref(false)
const editing = ref<ManagedUnit | null>(null)
const form = reactive({ code: '', name: '' })
const formError = ref('')
const mergeOpen = ref(false)
const mergeStage = ref<'select' | 'confirm'>('select')
const sourceIds = ref<number[]>([])
const targetId = ref<number | null>(null)
const sourceSearch = ref('')
const mergeError = ref('')
const mergeAcknowledged = ref(false)
const hasFilters = computed(() => Boolean(search.value || statusFilter.value !== 'active'))
const filtered = computed(() => {
  const query = search.value.trim().toLocaleLowerCase('id')
  return store.units.filter(
    (unit) =>
      (!statusFilter.value || unit.status === statusFilter.value) &&
      (!query ||
        [unit.code, unit.name].some((value) => value.toLocaleLowerCase('id').includes(query))),
  )
})
const lastPage = computed(() => Math.max(1, Math.ceil(filtered.value.length / pageSize)))
const rows = computed(() =>
  filtered.value.slice((page.value - 1) * pageSize, page.value * pageSize),
)
const from = computed(() => (filtered.value.length ? (page.value - 1) * pageSize + 1 : 0))
const to = computed(() => Math.min(page.value * pageSize, filtered.value.length))
const target = computed(() => store.activeUnits.find((unit) => unit.unit_id === targetId.value))
const sources = computed(() =>
  store.activeUnits.filter((unit) => sourceIds.value.includes(unit.unit_id)),
)
const availableSources = computed(() => {
  const query = sourceSearch.value.trim().toLocaleLowerCase('id')
  return store.activeUnits.filter(
    (unit) =>
      unit.unit_id !== targetId.value &&
      (!query || `${unit.code} ${unit.name}`.toLocaleLowerCase('id').includes(query)),
  )
})
const availableTargets = computed(() =>
  store.activeUnits.filter((unit) => !sourceIds.value.includes(unit.unit_id)),
)
const affectedCount = computed(() =>
  sources.value.reduce((total, unit) => total + store.accountCount(unit.unit_id), 0),
)
const targetCount = computed(() => (target.value ? store.accountCount(target.value.unit_id) : 0))
const canPreview = computed(
  () =>
    sources.value.length > 0 &&
    Boolean(target.value) &&
    !sourceIds.value.includes(targetId.value ?? -1),
)

watch([search, statusFilter], () => {
  page.value = 1
})
watch(lastPage, (value) => {
  page.value = Math.min(page.value, value)
})
watch(targetId, (value) => {
  sourceIds.value = sourceIds.value.filter((id) => id !== value)
})

function resetFilters() {
  search.value = ''
  statusFilter.value = 'active'
}

function openForm(unit?: ManagedUnit) {
  if (store.saving || !store.loaded) return
  editing.value = unit ?? null
  form.code = unit?.code ?? ''
  form.name = unit?.name ?? ''
  formError.value = ''
  formOpen.value = true
}

function closeForm() {
  if (store.saving) return
  formOpen.value = false
  editing.value = null
  formError.value = ''
}

async function saveUnit() {
  if (store.saving) return
  const code = form.code.trim()
  const name = form.name.trim().replace(/\s+/g, ' ')
  formError.value = ''
  if (!code || !name) {
    formError.value = 'Kode dan nama unit wajib diisi.'
    return
  }
  if (code.length > 40 || name.length > 150) {
    formError.value = 'Kode maksimal 40 karakter dan nama maksimal 150 karakter.'
    return
  }
  if (!editing.value && !/^[A-Za-z0-9][A-Za-z0-9_-]*$/.test(code)) {
    formError.value =
      'Kode unit menggunakan huruf, angka, tanda hubung, atau garis bawah, tanpa spasi.'
    return
  }
  if (
    store.units.some(
      (unit) =>
        unit.unit_id !== editing.value?.unit_id &&
        (unit.code.toLocaleLowerCase('id') === code.toLocaleLowerCase('id') ||
          unit.name.trim().replace(/\s+/g, ' ').toLocaleLowerCase('id') ===
            name.toLocaleLowerCase('id')),
    )
  ) {
    formError.value = 'Kode atau nama unit sudah digunakan, termasuk oleh unit yang digabung.'
    return
  }
  const wasEditing = Boolean(editing.value)
  try {
    if (editing.value) await store.renameUnit(editing.value.unit_id, name)
    else await store.createUnit({ code, name })
    success.value = `Unit ${name} berhasil ${wasEditing ? 'diubah namanya' : 'ditambahkan'}.`
    closeForm()
  } catch (cause) {
    formError.value = superAdminError(cause)
  }
}

function openMerge(unit?: ManagedUnit) {
  if (store.saving || !store.loaded || store.activeUnits.length < 2) return
  sourceIds.value = unit ? [unit.unit_id] : []
  targetId.value = null
  sourceSearch.value = ''
  mergeStage.value = 'select'
  mergeError.value = ''
  mergeAcknowledged.value = false
  mergeOpen.value = true
}

function closeMerge() {
  if (store.saving) return
  mergeOpen.value = false
  sourceIds.value = []
  targetId.value = null
  mergeError.value = ''
  mergeAcknowledged.value = false
}

function previewMerge() {
  if (!canPreview.value) {
    mergeError.value = 'Pilih sedikitnya satu unit sumber dan satu unit tujuan yang berbeda.'
    return
  }
  mergeError.value = ''
  mergeAcknowledged.value = false
  mergeStage.value = 'confirm'
}

function backToSelection() {
  mergeStage.value = 'select'
  mergeError.value = ''
}

async function mergeUnits() {
  if (!canPreview.value || !mergeAcknowledged.value || !target.value || store.saving) return
  const destinationName = target.value.name
  const count = sources.value.length
  const accounts = affectedCount.value
  mergeError.value = ''
  try {
    await store.mergeUnits({
      source_unit_ids: [...sourceIds.value],
      target_unit_id: target.value.unit_id,
    })
    success.value = `${count} unit berhasil digabung ke ${destinationName}. ${accounts} akun dipindahkan ke unit tujuan.`
    closeMerge()
  } catch (cause) {
    mergeError.value = superAdminError(cause)
  }
}
</script>

<template>
  <div>
    <div v-if="store.error" class="sa-notice sa-notice-error sa-error-banner" role="alert">
      <span>{{ store.error }}</span
      ><button
        type="button"
        class="sa-button sa-button-secondary"
        @click="store.initialize(store.isDemo)"
      >
        Coba lagi
      </button>
    </div>
    <div v-if="success" class="sa-notice sa-success" role="status">
      <span>{{ success }}</span
      ><button
        type="button"
        class="sa-icon-button"
        aria-label="Tutup pesan berhasil"
        @click="success = ''"
      >
        <SuperAdminIcon name="close" />
      </button>
    </div>
    <section class="sa-panel" aria-labelledby="unit-list-title" :aria-busy="store.loading">
      <div class="sa-panel-header">
        <h2 id="unit-list-title">Daftar unit kerja</h2>
        <div class="sa-panel-actions">
          <button
            v-if="hasFilters"
            type="button"
            class="sa-button sa-button-secondary sa-button-small"
            @click="resetFilters"
          >
            Reset filter</button
          ><span v-else>{{ filtered.length }} unit</span>
          <button
            type="button"
            class="sa-button sa-button-secondary sa-button-small"
            :disabled="store.loading || store.saving || store.activeUnits.length < 2"
            @click="openMerge()"
          >
            <SuperAdminIcon name="merge" />Merger unit
          </button>
          <button
            type="button"
            class="sa-button sa-button-primary sa-button-small"
            :disabled="store.loading || store.saving || !store.loaded"
            @click="openForm()"
          >
            <SuperAdminIcon name="plus" />Tambah unit
          </button>
        </div>
      </div>
      <div class="sa-filters sa-unit-filters">
        <label class="sa-field"
          ><span>Cari unit</span>
          <div class="sa-search">
            <SuperAdminIcon name="search" /><input
              v-model="search"
              type="search"
              class="sa-input"
              placeholder="Kode atau nama unit"
            /></div
        ></label>
        <label class="sa-field"
          ><span>Status unit</span
          ><select v-model="statusFilter" class="sa-input">
            <option value="active">Unit aktif</option>
            <option value="merged">Unit digabung</option>
            <option value="">Semua unit</option>
          </select></label
        >
      </div>
      <div v-if="store.loading && rows.length === 0" class="sa-empty" role="status">Memuat data unit...</div>
      <div v-else class="sa-table-scroll">
        <table class="sa-table">
          <caption v-if="filtered.length">
            Menampilkan
            {{
              from
            }}–{{
              to
            }}
            dari
            {{
              filtered.length
            }}
            unit
          </caption>
          <thead>
            <tr>
              <th scope="col">Kode unit</th>
              <th scope="col">Nama unit</th>
              <th scope="col">Akun</th>
              <th scope="col">Status</th>
              <th scope="col" class="sa-cell-actions">Aksi</th>
            </tr>
          </thead>
          <tbody class="app-stagger-rows">
            <tr v-for="unit in rows" :key="unit.unit_id">
              <td class="sa-code">{{ unit.code }}</td>
              <td class="sa-unit-name">
                <strong>{{ unit.name }}</strong
                ><small v-if="unit.status === 'merged'"
                  >Digabung ke {{ store.unitName(unit.merged_into_id) }}</small
                >
              </td>
              <td>{{ store.accountCount(unit.unit_id) }} akun</td>
              <td>
                <span class="sa-badge" :class="unit.status === 'merged' ? 'sa-badge-warning' : ''"
                  ><SuperAdminIcon v-if="unit.status === 'merged'" name="merge" />{{
                    unit.status === 'active' ? 'Aktif' : 'Digabung'
                  }}</span
                >
              </td>
              <td class="sa-cell-actions">
                <template v-if="unit.status === 'active'"
                  ><button
                    type="button"
                    class="sa-button sa-button-secondary sa-button-small"
                    :disabled="store.saving || !store.loaded"
                    :aria-label="`Ubah nama ${unit.name}`"
                    @click="openForm(unit)"
                  >
                    <SuperAdminIcon name="edit" />Ubah nama
                  </button>
                  <button
                    type="button"
                    class="sa-button sa-button-secondary sa-button-small"
                    :disabled="store.saving || !store.loaded || store.activeUnits.length < 2"
                    :aria-label="`Gabungkan ${unit.name}`"
                    @click="openMerge(unit)"
                  >
                    <SuperAdminIcon name="merge" />Merger
                  </button></template
                ><span v-else class="sa-help">Lihat unit tujuan</span>
              </td>
            </tr>
            <tr v-if="!rows.length">
              <td colspan="5" class="sa-empty">
                <strong>{{
                  hasFilters || search ? 'Tidak ada unit yang sesuai' : 'Belum ada unit aktif'
                }}</strong>
                <p>
                  {{
                    hasFilters || search
                      ? 'Coba kata kunci atau status unit yang lain.'
                      : 'Tambahkan unit baru untuk mulai mengelola struktur organisasi.'
                  }}
                </p>
                <button
                  v-if="hasFilters || search"
                  type="button"
                  class="sa-button sa-button-secondary"
                  @click="resetFilters"
                >
                  Tampilkan unit aktif</button
                ><button
                  v-else-if="store.loaded"
                  type="button"
                  class="sa-button sa-button-primary"
                  @click="openForm()"
                >
                  Tambah unit
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <AppPagination
        :current-page="page"
        :last-page="lastPage"
        :total="filtered.length"
        :from="from"
        :to="to"
        label="unit"
        :disabled="store.loading"
        @change="page = $event"
      />
    </section>
    <p class="sa-help">
      Kode unit merupakan identitas tetap. Unit yang digabung tetap tercatat, tetapi tidak dapat
      dipilih sebagai unit aktif. Merger tidak mengubah role akun.
    </p>

    <SuperAdminModal
      :open="formOpen"
      :title="editing ? 'Ubah nama unit' : 'Tambah unit baru'"
      :busy="store.saving"
      @close="closeForm"
    >
      <form id="super-admin-unit-form" class="sa-form-stack" @submit.prevent="saveUnit">
        <label class="sa-field"
          ><span>Kode unit</span
          ><input
            v-model="form.code"
            class="sa-input sa-code"
            :readonly="Boolean(editing)"
            :disabled="store.saving"
            required
            maxlength="40"
            placeholder="Contoh: UNIT_MARKETING"
            :autofocus="!editing"
          /><small class="sa-help" style="margin-top: 0">{{
            editing
              ? 'Kode unit tetap dipertahankan saat nama diubah.'
              : 'Gunakan kode unik tanpa spasi. Kode tidak dapat diubah setelah disimpan.'
          }}</small></label
        >
        <label class="sa-field"
          ><span>Nama unit</span
          ><input
            v-model="form.name"
            class="sa-input"
            :disabled="store.saving"
            required
            maxlength="150"
            placeholder="Contoh: Unit Marketing"
            :autofocus="Boolean(editing)"
        /></label>
        <div v-if="editing" class="sa-notice">
          <SuperAdminIcon name="accounts" />
          <p>
            {{ store.accountCount(editing.unit_id) }} akun yang terhubung akan menggunakan nama unit
            yang baru.
          </p>
        </div>
        <p v-if="formError" class="sa-inline-error" role="alert">{{ formError }}</p>
      </form>
      <template #footer
        ><button
          type="button"
          class="sa-button sa-button-secondary"
          :disabled="store.saving"
          @click="closeForm"
        >
          Batalkan</button
        ><button
          type="submit"
          form="super-admin-unit-form"
          class="sa-button sa-button-primary"
          :disabled="store.saving"
        >
          {{ store.saving ? 'Menyimpan...' : editing ? 'Simpan nama unit' : 'Tambah unit' }}
        </button></template
      >
    </SuperAdminModal>

    <SuperAdminModal
      :open="mergeOpen"
      :title="mergeStage === 'select' ? 'Merger unit' : 'Konfirmasi merger unit'"
      :busy="store.saving"
      wide
      @close="closeMerge"
    >
      <template v-if="mergeStage === 'select'">
        <p class="sa-help" style="margin: 0 0 20px">
          Pilih unit yang akan digabung, lalu tentukan unit tujuan. Anda dapat memilih lebih dari
          satu unit sumber.
        </p>
        <div class="sa-merge-columns">
          <section class="sa-merge-block">
            <h3>Unit sumber</h3>
            <p>Unit ini akan ditandai sebagai digabung.</p>
            <label class="sa-field"
              ><span>Cari unit sumber</span>
              <div class="sa-search">
                <SuperAdminIcon name="search" /><input
                  v-model="sourceSearch"
                  type="search"
                  class="sa-input"
                  placeholder="Kode atau nama unit"
                /></div
            ></label>
            <div class="sa-source-list">
              <label v-for="unit in availableSources" :key="unit.unit_id" class="sa-source-option"
                ><input v-model="sourceIds" type="checkbox" :value="unit.unit_id" /><span
                  ><strong>{{ unit.name }}</strong
                  ><small
                    >{{ unit.code }} · {{ store.accountCount(unit.unit_id) }} akun</small
                  ></span
                ></label
              >
              <p v-if="!availableSources.length" class="sa-help">
                Tidak ada unit yang sesuai pencarian.
              </p>
            </div>
          </section>
          <SuperAdminIcon name="arrow" />
          <section class="sa-merge-block sa-merge-target">
            <h3>Unit tujuan</h3>
            <p>Unit ini tetap aktif dan menerima akun sumber.</p>
            <label class="sa-field"
              ><span>Gabungkan ke</span
              ><select v-model="targetId" class="sa-input">
                <option :value="null" disabled>Pilih unit tujuan</option>
                <option v-for="unit in availableTargets" :key="unit.unit_id" :value="unit.unit_id">
                  {{ unit.name }}
                </option>
              </select></label
            >
            <p v-if="target" class="sa-help" style="margin-top: 15px">
              <span class="sa-code">{{ target.code }}</span
              ><br />{{ targetCount }} akun saat ini<br /><strong
                >{{ targetCount + affectedCount }} akun setelah merger</strong
              >
            </p>
            <p v-else class="sa-help" style="margin-top: 15px">
              Unit yang dipilih sebagai sumber tidak dapat menjadi unit tujuan.
            </p>
          </section>
        </div>
        <div class="sa-merge-impact" aria-live="polite">
          <strong>{{ sources.length }} unit sumber</strong> dipilih ·
          <strong>{{ affectedCount }} akun</strong> akan dipindahkan<span v-if="sources.length"
            ><br />{{ sources.map((unit) => unit.code).join(', ') }}</span
          >
        </div>
      </template>
      <template v-else>
        <div class="sa-notice sa-notice-warning">
          <SuperAdminIcon name="merge" />
          <p>
            Periksa tujuan merger. Unit sumber tidak lagi tersedia untuk dipilih sebagai unit aktif
            setelah digabung. Merger tidak dapat dibatalkan dari halaman ini.
          </p>
        </div>
        <div class="sa-merge-summary">
          <section class="sa-merge-block">
            <h3>{{ sources.length }} unit sumber</h3>
            <ul>
              <li v-for="unit in sources" :key="unit.unit_id">
                {{ unit.name }} <span class="sa-code">({{ unit.code }})</span>
              </li>
            </ul>
          </section>
          <SuperAdminIcon name="arrow" />
          <section class="sa-merge-block sa-merge-target">
            <h3>Unit tujuan</h3>
            <strong>{{ target?.name }}</strong>
            <p class="sa-help">
              {{ target?.code }} · {{ targetCount + affectedCount }} akun setelah merger
            </p>
          </section>
        </div>
        <div class="sa-merge-impact">
          <strong>{{ affectedCount }} akun</strong> dipindahkan ke {{ target?.name }}. Role akun
          tetap dipertahankan dan unit sumber tetap tercatat dengan status digabung.
          Akun Unit Pemohon di unit tujuan dapat melihat pengadaan dan distribusi dari seluruh
          unit yang digabung, dengan identitas unit asal tetap tercatat pada data lama.
        </div>
        <label class="sa-confirm-check"
          ><input v-model="mergeAcknowledged" type="checkbox" :disabled="store.saving" /><span
            >Saya sudah memeriksa unit sumber dan tujuan, serta memahami dampak merger ini.</span
          ></label
        >
      </template>
      <p v-if="mergeError" class="sa-inline-error" role="alert">{{ mergeError }}</p>
      <template #footer>
        <template v-if="mergeStage === 'select'"
          ><button type="button" class="sa-button sa-button-secondary" @click="closeMerge">
            Batalkan</button
          ><button
            type="button"
            class="sa-button sa-button-primary"
            :disabled="!canPreview"
            @click="previewMerge"
          >
            Tinjau merger<SuperAdminIcon name="arrow" /></button
        ></template>
        <template v-else
          ><button
            type="button"
            class="sa-button sa-button-secondary"
            :disabled="store.saving"
            @click="backToSelection"
          >
            Kembali</button
          ><button
            type="button"
            class="sa-button sa-button-warning"
            :disabled="store.saving || !mergeAcknowledged || !canPreview"
            @click="mergeUnits"
          >
            <SuperAdminIcon name="merge" />{{
              store.saving ? 'Menggabungkan...' : 'Gabungkan unit'
            }}
          </button></template
        >
      </template>
    </SuperAdminModal>
  </div>
</template>
