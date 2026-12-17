<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import AppPagination from '@/components/common/AppPagination.vue'
import SuperAdminIcon from '@/components/Layouts/SuperAdmin/SuperAdminIcon.vue'
import SuperAdminModal from '@/components/Layouts/SuperAdmin/SuperAdminModal.vue'
import { useAuthStore } from '@/stores/auth.store'
import { superAdminError, useSuperAdminStore } from '@/stores/superAdmin.store'
import type { ManagedAccount, PasswordResetResult, ResetDelivery } from '@/types/superAdmin'

const store = useSuperAdminStore()
const auth = useAuthStore()
const search = ref('')
const roleFilter = ref('')
const unitFilter = ref('')
const resetFilter = ref('')
const page = ref(1)
const pageSize = 8
const selected = ref<ManagedAccount | null>(null)
const delivery = ref<ResetDelivery>('manual')
// Keep the one-time credential only in this dialog, never in Pinia/browser storage.
const result = ref<PasswordResetResult | null>(null)
const modalError = ref('')
const copied = ref(false)
const credential = computed(() => result.value?.temporary_password ?? '')
const credentialAvailable = computed(
  () => result.value?.delivery === 'manual' && credential.value.length === 8,
)
const currentUserId = computed(() => (store.isDemo ? 1 : auth.user?.user_id))
const roleOptions = computed(() =>
  [
    ...new Map(store.accounts.map((account) => [account.role_code, account.role_name])).entries(),
  ].sort((a, b) => a[1].localeCompare(b[1], 'id')),
)
const filtered = computed(() => {
  const query = search.value.trim().toLocaleLowerCase('id')
  return store.accounts.filter((account) => {
    const matchesQuery =
      !query ||
      [account.name, account.email ?? '', store.unitName(account.unit_id), account.role_name].some(
        (value) => value.toLocaleLowerCase('id').includes(query),
      )
    return (
      matchesQuery &&
      (!roleFilter.value || account.role_code === roleFilter.value) &&
      (!unitFilter.value ||
        (unitFilter.value === 'none'
          ? account.unit_id === null
          : String(account.unit_id) === unitFilter.value)) &&
      (!resetFilter.value || account.password_reset_required === (resetFilter.value === 'required'))
    )
  })
})
const lastPage = computed(() => Math.max(1, Math.ceil(filtered.value.length / pageSize)))
const rows = computed(() =>
  filtered.value.slice((page.value - 1) * pageSize, page.value * pageSize),
)
const from = computed(() => (filtered.value.length ? (page.value - 1) * pageSize + 1 : 0))
const to = computed(() => Math.min(page.value * pageSize, filtered.value.length))
const hasFilters = computed(() =>
  Boolean(search.value || roleFilter.value || unitFilter.value || resetFilter.value),
)

watch([search, roleFilter, unitFilter, resetFilter], () => {
  page.value = 1
})
watch(lastPage, (value) => {
  page.value = Math.min(page.value, value)
})

function resetFilters() {
  search.value = ''
  roleFilter.value = ''
  unitFilter.value = ''
  resetFilter.value = ''
}

function date(value: string | null) {
  if (!value) return 'Belum pernah direset'
  const parsed = new Date(value)
  if (Number.isNaN(parsed.getTime())) return 'Tanggal tidak tersedia'
  return (
    new Intl.DateTimeFormat('id-ID', {
      dateStyle: 'medium',
      timeStyle: 'short',
      timeZone: 'Asia/Jakarta',
    }).format(parsed) + ' WIB'
  )
}

function openReset(account: ManagedAccount) {
  if (store.saving || account.user_id === currentUserId.value) return
  selected.value = account
  delivery.value = 'manual'
  result.value = null
  modalError.value = ''
  copied.value = false
}

function clearCredential() {
  if (result.value) result.value.temporary_password = undefined
  result.value = null
  copied.value = false
}

function closeReset() {
  if (store.saving) return
  clearCredential()
  selected.value = null
  modalError.value = ''
}

async function resetPassword() {
  if (!selected.value || result.value || store.saving) return
  if (selected.value.user_id === currentUserId.value) return
  modalError.value = ''
  try {
    result.value = await store.resetPassword(selected.value.user_id, delivery.value)
  } catch (cause) {
    modalError.value = superAdminError(cause)
  }
}

async function copyPassword() {
  if (!credentialAvailable.value) return
  try {
    await navigator.clipboard.writeText(credential.value)
    copied.value = true
    modalError.value = ''
  } catch {
    modalError.value =
      'Browser tidak dapat menyalin otomatis. Pilih kata sandi di atas dan salin secara manual.'
  }
}

onBeforeUnmount(clearCredential)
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

    <section class="sa-panel" aria-labelledby="account-list-title" :aria-busy="store.loading">
      <div class="sa-panel-header">
        <h2 id="account-list-title">Daftar akun</h2>
        <button
          v-if="hasFilters"
          type="button"
          class="sa-button sa-button-secondary sa-button-small"
          @click="resetFilters"
        >
          Reset filter</button
        ><span v-else>{{ filtered.length }} akun</span>
      </div>
      <div class="sa-filters">
        <label class="sa-field"
          ><span>Cari akun</span>
          <div class="sa-search">
            <SuperAdminIcon name="search" /><input
              v-model="search"
              class="sa-input"
              type="search"
              placeholder="Nama, email, atau unit"
            /></div
        ></label>
        <label class="sa-field"
          ><span>Role</span
          ><select v-model="roleFilter" class="sa-input">
            <option value="">Semua role</option>
            <option v-for="[code, label] in roleOptions" :key="code" :value="code">
              {{ label }}
            </option>
          </select></label
        >
        <label class="sa-field"
          ><span>Unit</span
          ><select v-model="unitFilter" class="sa-input">
            <option value="">Semua unit</option>
            <option value="none">Tanpa unit</option>
            <option
              v-for="unit in store.activeUnits"
              :key="unit.unit_id"
              :value="String(unit.unit_id)"
            >
              {{ unit.name }}
            </option>
          </select></label
        >
        <label class="sa-field"
          ><span>Kata sandi</span
          ><select v-model="resetFilter" class="sa-input">
            <option value="">Semua status</option>
            <option value="ready">Tidak menunggu penggantian</option>
            <option value="required">Wajib ganti saat login</option>
          </select></label
        >
      </div>
      <div v-if="store.loading && rows.length === 0" class="sa-empty" role="status">Memuat data akun...</div>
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
            akun
          </caption>
          <thead>
            <tr>
              <th scope="col">Pengguna</th>
              <th scope="col">Role</th>
              <th scope="col">Unit</th>
              <th scope="col">Status kata sandi</th>
              <th scope="col" class="sa-cell-actions">Aksi</th>
            </tr>
          </thead>
          <tbody class="app-stagger-rows">
            <tr v-for="account in rows" :key="account.user_id">
              <td class="sa-account-identity">
                <strong
                  >{{ account.name }}
                  <span v-if="account.user_id === currentUserId" class="sa-badge sa-badge-neutral"
                    >Anda</span
                  ></strong
                ><small>{{ account.email || 'Belum memiliki email' }}</small>
              </td>
              <td>
                <span
                  class="sa-badge"
                  :class="account.role_code === 'super_admin' ? '' : 'sa-badge-neutral'"
                  >{{ account.role_name }}</span
                >
              </td>
              <td class="sa-unit-name">{{ store.unitName(account.unit_id) }}</td>
              <td>
                <span v-if="account.password_reset_required" class="sa-badge sa-badge-warning"
                  >Wajib ganti saat login</span
                ><span v-else class="sa-badge sa-badge-neutral">Tidak menunggu penggantian</span
                ><small>{{ date(account.password_reset_at) }}</small>
              </td>
              <td class="sa-cell-actions">
                <button
                  type="button"
                  class="sa-button sa-button-secondary sa-button-small"
                  :disabled="store.saving || !store.loaded || account.user_id === currentUserId"
                  :aria-label="`Reset kata sandi ${account.name}`"
                  :title="
                    account.user_id === currentUserId
                      ? 'Reset akun sendiri tidak tersedia di kontrol akun'
                      : 'Buat kata sandi sementara baru'
                  "
                  @click="openReset(account)"
                >
                  <SuperAdminIcon name="key" />Reset kata sandi
                </button>
              </td>
            </tr>
            <tr v-if="!rows.length">
              <td colspan="5" class="sa-empty">
                <strong>{{ hasFilters ? 'Akun tidak ditemukan' : 'Belum ada data akun' }}</strong>
                <p>
                  {{
                    hasFilters
                      ? 'Coba kata kunci lain atau hapus filter yang digunakan.'
                      : 'Data akun akan muncul setelah layanan Super Admin tersedia.'
                  }}
                </p>
                <button
                  v-if="hasFilters"
                  type="button"
                  class="sa-button sa-button-secondary"
                  @click="resetFilters"
                >
                  Reset filter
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
        label="akun"
        :disabled="store.loading"
        @change="page = $event"
      />
    </section>
    <p class="sa-help">
      Kata sandi sementara terdiri dari 8 karakter acak. Pemilik akun harus menggantinya setelah
      satu kali masuk. Reset ulang akan membatalkan kata sandi sementara sebelumnya.
    </p>

    <SuperAdminModal
      :open="selected !== null"
      :title="result ? 'Kata sandi berhasil direset' : 'Reset kata sandi'"
      :busy="store.saving"
      @close="closeReset"
    >
      <template v-if="selected">
        <div class="sa-detail-card">
          <strong>{{ selected.name }}</strong
          ><span>{{ selected.email || 'Belum memiliki email' }}</span
          ><span>{{ selected.role_name }} · {{ store.unitName(selected.unit_id) }}</span>
        </div>
        <template v-if="!result">
          <div class="sa-notice">
            <SuperAdminIcon name="key" />
            <p>
              Reset akan membuat kata sandi sementara
              <strong>8 karakter acak, satu kali pakai</strong>. Kata sandi saat ini diganti dan
              pengguna wajib membuat kata sandi baru saat login berikutnya.
            </p>
          </div>
          <form id="super-admin-reset-form" @submit.prevent="resetPassword">
            <fieldset class="sa-delivery-options" :disabled="store.saving">
              <legend>Cara menyerahkan kata sandi sementara</legend>
              <label class="sa-radio-card"
                ><input v-model="delivery" type="radio" value="manual" name="delivery" /><span
                  ><strong>Tampilkan sekali, serahkan manual</strong
                  ><small
                    >Untuk akun dengan email contoh. Kata sandi hanya muncul di dialog ini setelah
                    reset.</small
                  ></span
                ></label
              >
              <label class="sa-radio-card"
                ><input
                  v-model="delivery"
                  type="radio"
                  value="email"
                  name="delivery"
                  :disabled="!selected.email"
                /><span
                  ><strong>Kirim ke email pemilik akun</strong
                  ><small>{{
                    selected.email
                      ? `Dikirim ke ${selected.email}. Kata sandi tidak ditampilkan ke Super Admin.`
                      : 'Akun ini belum memiliki email. Gunakan penyerahan manual.'
                  }}</small></span
                ></label
              >
            </fieldset>
          </form>
          <div v-if="selected.password_reset_required" class="sa-notice sa-notice-warning">
            <p>
              Akun ini sudah menunggu penggantian kata sandi. Reset ulang akan mengganti kata sandi
              sementara yang sebelumnya diberikan.
            </p>
          </div>
          <p class="sa-help">Kata sandi lama pengguna tidak dapat dilihat atau dipulihkan.</p>
        </template>
        <template v-else>
          <div v-if="store.isDemo" class="sa-notice sa-notice-warning">
            <p>
              <strong>Hasil simulasi.</strong> Akun asli tidak diubah. Kata sandi contoh ini tidak
              dapat digunakan untuk login dan tidak ada email yang dikirim.
            </p>
          </div>
          <template v-if="result.delivery === 'manual'">
            <div v-if="credentialAvailable" class="sa-credential">
              <label for="temporary-password">Kata sandi sementara · 8 karakter</label
              ><input
                id="temporary-password"
                :value="credential"
                readonly
                autocomplete="off"
                spellcheck="false"
                aria-label="Kata sandi sementara"
                @focus="($event.target as HTMLInputElement).select()"
              /><button type="button" class="sa-button sa-button-secondary" @click="copyPassword">
                <SuperAdminIcon :name="copied ? 'check' : 'copy'" />{{
                  copied ? 'Tersalin' : 'Salin kata sandi'
                }}
              </button>
            </div>
            <p v-else class="sa-inline-error" role="alert">
              Reset diterima, tetapi kata sandi sementara 8 karakter tidak tersedia dari layanan.
              Hubungi pengelola layanan sebelum mencoba reset ulang.
            </p>
            <p class="sa-help">
              Serahkan kata sandi ini kepada pemilik akun sebelum menutup dialog. Setelah ditutup,
              kata sandi tidak dapat dilihat kembali. Pemilik akun wajib menggantinya saat login.
            </p>
          </template>
          <div v-else class="sa-notice" style="margin-top: 20px">
            <SuperAdminIcon name="mail" />
            <p>
              {{ store.isDemo ? 'Simulasi pengiriman' : 'Permintaan pengiriman' }} kata sandi
              sementara ke <strong>{{ selected.email }}</strong>
              {{ store.isDemo ? 'selesai' : 'diterima' }}. Pemilik akun wajib menggantinya saat
              login. Kata sandi tidak ditampilkan di sini.
            </p>
          </div>
        </template>
        <p v-if="modalError" class="sa-inline-error" role="alert">{{ modalError }}</p>
      </template>
      <template #footer>
        <template v-if="!result"
          ><button
            type="button"
            class="sa-button sa-button-secondary"
            :disabled="store.saving"
            @click="closeReset"
          >
            Batalkan</button
          ><button
            type="submit"
            form="super-admin-reset-form"
            class="sa-button sa-button-primary"
            :disabled="store.saving"
          >
            <SuperAdminIcon name="key" />{{ store.saving ? 'Mereset...' : 'Reset kata sandi' }}
          </button></template
        >
        <button v-else type="button" class="sa-button sa-button-primary" @click="closeReset">
          {{ result.delivery === 'manual' ? 'Selesai, tutup dialog' : 'Selesai' }}
        </button>
      </template>
    </SuperAdminModal>
  </div>
</template>
