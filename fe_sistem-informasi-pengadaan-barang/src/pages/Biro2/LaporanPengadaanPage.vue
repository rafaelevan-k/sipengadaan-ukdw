<template>
  <component :is="props.embedded ? 'div' : Biro2Layout">
    <div :class="props.embedded ? '' : 'bg-gray-50 min-h-full'">
      <!-- Page Header -->
      <div v-if="props.showPageHeader" class="bg-white border-b border-gray-200 px-8 py-4">
        <div>
          <div>
            <p class="text-xs font-medium uppercase tracking-widest text-gray-400 sm:text-sm">
              Arsip Komprehensif dan Analitik Pengadaan UKDW
            </p>
          </div>
        </div>
      </div>

      <div
        :class="[
          'max-w-[1400px] mx-auto space-y-6',
          props.embedded ? '' : 'px-8 py-6',
        ]"
      >
        <!-- EXPORT ARCHIVE -->
        <section
          v-if="props.showExport"
          aria-labelledby="archive-export-title"
          class="overflow-hidden border border-gray-200 bg-white shadow-sm"
        >
          <div
            class="flex flex-col gap-4 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
          >
            <div>
              <h2
                id="archive-export-title"
                class="text-xs font-bold uppercase tracking-widest text-gray-800"
              >
                Export Laporan
              </h2>
            </div>
            <p class="mt-0.5 text-[10px] text-gray-400 sm:text-right">Format file: CSV</p>
          </div>

          <div class="p-5">
            <div>
              <p class="text-[10px] font-bold uppercase tracking-widest text-gray-400">
                Filter ekspor
              </p>
              <div
                class="mt-2 flex flex-wrap gap-2"
                role="group"
                aria-label="Pilih cakupan arsip ekspor"
              >
                <button
                  type="button"
                  :aria-pressed="isAllArchives"
                  :class="[
                    'px-3 py-1.5 text-[11px] font-bold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2F6B3F] focus-visible:ring-offset-1',
                    isAllArchives
                      ? 'border border-[#2F6B3F] bg-[#2F6B3F] text-white'
                      : 'border border-gray-200 bg-white text-gray-600 hover:border-[#8BBC97] hover:text-[#2F6B3F]',
                  ]"
                  @click="clearExportFilters"
                >
                  Semua Arsip
                </button>
                <button
                  type="button"
                  :aria-pressed="useUnitFilter"
                  :class="[
                    'px-3 py-1.5 text-[11px] font-bold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2F6B3F] focus-visible:ring-offset-1',
                    useUnitFilter
                      ? 'border border-[#2F6B3F] bg-[#EAF5EC] text-[#20512E]'
                      : 'border border-gray-200 bg-white text-gray-600 hover:border-[#8BBC97] hover:text-[#2F6B3F]',
                  ]"
                  @click="toggleUnitFilter"
                >
                  Berdasarkan Unit
                </button>
                <button
                  type="button"
                  :aria-pressed="useCategoryFilter"
                  :class="[
                    'px-3 py-1.5 text-[11px] font-bold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2F6B3F] focus-visible:ring-offset-1',
                    useCategoryFilter
                      ? 'border border-[#2F6B3F] bg-[#EAF5EC] text-[#20512E]'
                      : 'border border-gray-200 bg-white text-gray-600 hover:border-[#8BBC97] hover:text-[#2F6B3F]',
                  ]"
                  @click="toggleCategoryFilter"
                >
                  Kategori Barang
                </button>
                <button
                  type="button"
                  aria-pressed="true"
                  class="border border-[#8BBC97] bg-[#EAF5EC] px-3 py-1.5 text-[11px] font-bold text-[#20512E] transition-colors hover:bg-[#DDEEE1] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2F6B3F] focus-visible:ring-offset-1"
                  @click="focusPeriodFilter"
                >
                  Periode
                </button>
              </div>
            </div>

            <div class="mt-5 flex flex-col gap-4 lg:flex-row lg:items-end">
              <div class="w-full sm:w-52">
                <label
                  for="archive-export-year"
                  class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-gray-500"
                >
                  Periode tahun <span class="text-[#2F6B3F]">(wajib)</span>
                </label>
                <select
                  id="archive-export-year"
                  ref="periodSelect"
                  v-model.number="selectedYear"
                  class="w-full border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 outline-none transition-colors focus:border-[#2F6B3F] focus:ring-1 focus:ring-[#2F6B3F]"
                  @change="applyFilters"
                >
                  <option v-for="year in yearOptions" :key="year" :value="year">
                    Tahun {{ year }}
                  </option>
                </select>
              </div>

              <div v-if="useUnitFilter" class="w-full sm:w-64">
                <label
                  for="archive-export-unit"
                  class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-gray-500"
                >
                  Unit pemohon
                </label>
                <select
                  id="archive-export-unit"
                  v-model="exportUnit"
                  class="w-full border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 outline-none transition-colors focus:border-[#2F6B3F] focus:ring-1 focus:ring-[#2F6B3F]"
                >
                  <option value="">Semua Unit</option>
                  <option v-for="unit in exportUnitOptions" :key="unit.value" :value="unit.value">
                    {{ unit.label }}
                  </option>
                </select>
              </div>

              <div v-if="useCategoryFilter" class="w-full sm:w-56">
                <label
                  for="archive-export-category"
                  class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-gray-500"
                >
                  Kategori barang
                </label>
                <select
                  id="archive-export-category"
                  v-model="exportCategory"
                  class="w-full border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 outline-none transition-colors focus:border-[#2F6B3F] focus:ring-1 focus:ring-[#2F6B3F]"
                >
                  <option value="">Semua Barang</option>
                  <option
                    v-for="category in exportCategoryOptions"
                    :key="category.value"
                    :value="category.value"
                  >
                    {{ category.label }}
                  </option>
                </select>
              </div>

              <div class="lg:ml-auto">
                <button
                  type="button"
                  :disabled="!canExport || archiveStore.exporting"
                  class="inline-flex w-full items-center justify-center gap-2 bg-[#2F6B3F] px-4 py-2 text-xs font-bold text-white transition-colors hover:bg-[#245332] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2F6B3F] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-gray-300 sm:w-auto"
                  @click="handleExport"
                >
                  <svg
                    class="h-4 w-4"
                    :class="archiveStore.exporting ? 'animate-pulse' : ''"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"
                    />
                  </svg>
                  {{ archiveStore.exporting ? 'Menyiapkan file...' : 'Export Laporan' }}
                </button>
              </div>
            </div>

            <div
              class="mt-4 flex flex-col gap-1 border-t border-gray-100 pt-3 text-xs sm:flex-row sm:items-center sm:justify-between"
            >
              <p class="text-gray-500">
                <span class="font-bold text-gray-700">Cakupan ekspor:</span>
                {{ exportScopeSummary }}
              </p>
              <p v-if="exportError" class="font-medium text-rose-600">{{ exportError }}</p>
              <p v-else-if="exportFeedback" class="font-medium text-emerald-700">
                {{ exportFeedback }}
              </p>
              <p v-else class="text-gray-400">
                File mencakup semua data dalam cakupan filter, tanpa batas halaman tabel.
              </p>
            </div>
          </div>
        </section>

        <!-- CHARTS SECTION -->
        <section v-if="props.showAnalytics" class="bg-white border border-gray-200 shadow-sm">
          <div
            class="px-5 py-4 border-b border-gray-100 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
          >
            <div>
              <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest">
                {{ activeChartMeta.title }}
              </h2>
              <p class="text-[10px] text-gray-400 mt-0.5">{{ activeChartMeta.description }}</p>
            </div>

            <div
              class="inline-flex w-full sm:w-auto gap-1 p-1 bg-gray-50 border border-gray-200"
              role="tablist"
              aria-label="Pilih tampilan grafik pengadaan"
            >
              <button
                v-for="tab in chartTabs"
                :key="tab.key"
                type="button"
                role="tab"
                :aria-selected="activeChart === tab.key"
                :class="[
                  'flex-1 sm:flex-none px-3 py-1.5 text-[11px] font-bold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2F6B3F] focus-visible:ring-offset-1',
                  activeChart === tab.key
                    ? 'bg-[#2F6B3F] text-white shadow-sm'
                    : 'text-gray-500 hover:bg-white hover:text-[#2F6B3F]',
                ]"
                @click="activeChart = tab.key"
              >
                {{ tab.label }}
              </button>
            </div>
          </div>

          <div id="analytics-chart-panel" role="tabpanel" class="min-h-[220px]">
            <!-- Pengadaan per Unit (Horizontal Bar) -->
            <div v-if="activeChart === 'unit'" class="p-5">
              <div
                v-if="units.length"
                class="unit-chart-scroll max-h-[360px] divide-y divide-gray-100 overflow-y-auto overscroll-contain pr-3"
                tabindex="0"
                aria-label="Daftar nilai pengadaan seluruh unit dengan PO pembelian"
              >
                <div v-for="unit in units" :key="unit.name" class="py-3.5 first:pt-0 last:pb-0">
                  <div
                    class="flex flex-col gap-0.5 text-[11px] font-semibold text-gray-600 sm:flex-row sm:justify-between sm:gap-4 mb-1.5"
                  >
                    <span>{{ unit.name }}</span>
                    <span class="text-gray-900 whitespace-nowrap">
                      {{ unit.amount }} <span class="text-gray-400">/</span>
                      <span class="text-gray-500">{{ unit.budget }}</span>
                    </span>
                  </div>
                  <div class="h-2.5 w-full bg-gray-100 rounded-full overflow-hidden">
                    <div
                      class="h-full bg-[#2F6B3F] transition-[width] duration-300"
                      :style="{ width: unit.pct + '%' }"
                    ></div>
                  </div>
                </div>
              </div>
              <p v-else class="py-10 text-center text-sm text-gray-500">
                Belum ada pengadaan dengan PO untuk tahun ini.
              </p>
              <div
                v-if="units.length"
                class="mt-4 flex flex-col gap-2 border-t border-gray-100 pt-3 text-[10px] font-bold uppercase tracking-widest text-gray-400 sm:flex-row sm:items-center sm:justify-between"
              >
                <p>{{ units.length }} unit &middot; Gulir untuk melihat seluruh unit</p>
                <p class="flex items-baseline gap-2">
                  <span>Total</span>
                  <span class="normal-case">
                    {{ formatCurrency(unitTotalValue) }}
                  </span>
                </p>
              </div>
            </div>

            <!-- Kategori Barang (Donut Chart Mockup) -->
            <div
              v-else-if="activeChart === 'kategori'"
              class="p-6 min-h-[300px] flex flex-col sm:flex-row items-center justify-center gap-8 sm:gap-10"
            >
              <div
                class="relative w-48 h-48 rounded-full flex items-center justify-center shrink-0"
                :style="{ background: donutGradient }"
              >
                <div
                  class="w-32 h-32 bg-white rounded-full flex items-center justify-center flex-col"
                >
                  <span class="text-sm font-bold text-gray-400 uppercase tracking-wide">Total</span>
                  <span class="text-xl font-bold text-gray-800">{{ categoryTotalItems }} Item</span>
                </div>
              </div>
              <div class="w-full max-w-lg space-y-4">
                <div
                  v-for="category in categories"
                  :key="category.value"
                  class="flex items-center gap-3 text-base"
                >
                  <span class="w-4 h-4 rounded-sm" :class="category.colorClass"></span>
                  <span class="text-slate-800 font-semibold tracking-tight flex-1">
                    {{ category.label }}
                  </span>
                  <div
                    class="grid grid-cols-[4.75rem_5.5rem] items-baseline gap-2 shrink-0 tabular-nums"
                  >
                    <span class="font-extrabold text-xl leading-none text-right text-[#1C4A2A]">
                      {{ category.percentage }}%
                    </span>
                    <span class="font-semibold text-sm text-left text-slate-600">
                      &middot; {{ formatItemCount(category.item_count) }}
                    </span>
                  </div>
                </div>
                <p
                  class="border-t border-gray-100 pt-4 text-xs font-bold uppercase tracking-wide text-gray-400"
                >
                  Persentase berdasarkan jumlah item pengadaan
                </p>
              </div>
            </div>

            <!-- Tren Nilai Pengadaan per Periode -->
            <div v-else class="p-5">
              <div
                v-if="trendData.length"
                class="mx-auto flex h-[220px] max-w-3xl items-end justify-center gap-3 pt-10"
              >
                <div
                  v-for="period in trendData"
                  :key="period.year"
                  class="group flex w-full max-w-28 flex-1 cursor-pointer flex-col items-center gap-2"
                >
                  <div
                    class="relative w-full bg-blue-50 rounded-t-sm"
                    :style="{ height: period.height + 'px' }"
                  >
                    <div
                      class="absolute inset-x-0 bottom-0 bg-blue-400 rounded-t-sm group-hover:bg-blue-500 transition-colors"
                      :style="{ height: period.height + 'px' }"
                    ></div>
                    <div
                      class="absolute -top-7 left-1/2 -translate-x-1/2 bg-gray-800 text-white text-[10px] px-2 py-1 rounded opacity-0 group-hover:opacity-100 whitespace-nowrap transition-opacity pointer-events-none"
                    >
                      {{ period.tooltip }}
                    </div>
                  </div>
                  <span class="text-[10px] font-bold text-gray-400">{{ period.label }}</span>
                </div>
              </div>
              <div v-else class="py-12 text-center">
                <p class="text-sm font-semibold text-gray-600">Belum ada periode anggaran.</p>
                <p class="mt-1 text-xs text-gray-400">
                  Tambahkan anggaran di Monitoring Anggaran agar periode muncul di grafik ini.
                </p>
              </div>
            </div>
          </div>
        </section>

        <!-- REPORT TABLE -->
        <div v-if="props.showDetailedTable" class="bg-white border border-gray-200">
          <div class="px-5 py-4 border-b border-gray-100">
            <h2 class="text-xs font-bold text-gray-800 uppercase tracking-widest">
              Daftar Laporan Terperinci
            </h2>

            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              <div>
                <label
                  for="report-table-unit"
                  class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-gray-500"
                >
                  Unit
                </label>
                <select
                  id="report-table-unit"
                  v-model="tableUnit"
                  class="w-full border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 outline-none transition-colors focus:border-[#2F6B3F] focus:ring-1 focus:ring-[#2F6B3F]"
                  @change="applyTableFilters"
                >
                  <option value="">Semua Unit</option>
                  <option v-for="unit in tableUnitOptions" :key="unit.value" :value="unit.value">
                    {{ unit.label }}
                  </option>
                </select>
              </div>

              <div>
                <label
                  for="report-table-category"
                  class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-gray-500"
                >
                  Kategori barang
                </label>
                <select
                  id="report-table-category"
                  v-model="tableCategory"
                  class="w-full border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 outline-none transition-colors focus:border-[#2F6B3F] focus:ring-1 focus:ring-[#2F6B3F]"
                  @change="applyTableFilters"
                >
                  <option value="">Semua Barang</option>
                  <option
                    v-for="category in tableCategoryOptions"
                    :key="category.value"
                    :value="category.value"
                  >
                    {{ category.label }}
                  </option>
                </select>
              </div>

              <div>
                <label
                  for="report-table-supplier"
                  class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-gray-500"
                >
                  Supplier
                </label>
                <select
                  id="report-table-supplier"
                  v-model="tableSupplierId"
                  class="w-full border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 outline-none transition-colors focus:border-[#2F6B3F] focus:ring-1 focus:ring-[#2F6B3F]"
                  @change="applyTableFilters"
                >
                  <option :value="null">Semua Supplier</option>
                  <option
                    v-for="supplier in tableSupplierOptions"
                    :key="supplier.value"
                    :value="supplier.value"
                  >
                    {{ supplier.label }}
                  </option>
                </select>
              </div>

              <div>
                <label
                  for="report-table-status"
                  class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-gray-500"
                >
                  Status
                </label>
                <select
                  id="report-table-status"
                  v-model="tableStatus"
                  class="w-full border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 outline-none transition-colors focus:border-[#2F6B3F] focus:ring-1 focus:ring-[#2F6B3F]"
                  @change="applyTableFilters"
                >
                  <option value="">Semua Status</option>
                  <option v-for="status in tableStatusOptions" :key="status.value" :value="status.value">
                    {{ status.label }}
                  </option>
                </select>
              </div>
            </div>

            <div class="mt-3 flex justify-end">
              <button
                type="button"
                :disabled="!hasTableFilters || archiveStore.loading"
                class="border border-gray-300 bg-white px-3 py-1.5 text-[11px] font-bold text-gray-600 transition-colors hover:border-[#8BBC97] hover:text-[#2F6B3F] disabled:cursor-not-allowed disabled:border-gray-200 disabled:text-gray-300"
                @click="resetTableFilters"
              >
                Reset filter
              </button>
            </div>
          </div>
          <div class="overflow-hidden">
            <table class="hidden w-full table-fixed text-left md:table">
              <colgroup>
                <col class="w-[34%]" />
                <col class="w-[18%]" />
                <col class="w-[23%]" />
                <col class="w-[15%]" />
                <col class="w-[10%]" />
              </colgroup>
              <thead>
                <tr
                  class="text-[11px] font-bold text-gray-400 uppercase tracking-widest border-b border-gray-100 bg-gray-50"
                >
                  <th class="px-4 py-3">Pengadaan</th>
                  <th class="px-4 py-3">Harga</th>
                  <th class="px-4 py-3">Supplier</th>
                  <th class="px-4 py-3">Status</th>
                  <th class="px-4 py-3 text-center">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-50">
                <tr
                  v-for="row in reportRows"
                  :key="row.id"
                  class="hover:bg-gray-50 transition-colors"
                >
                  <td class="px-4 py-3 align-top">
                    <p class="font-mono text-[10px] text-gray-500">{{ row.id }}</p>
                    <p class="mt-1 break-words text-[13px] font-bold leading-5 text-gray-800">
                      {{ row.barang }}
                    </p>
                    <p class="mt-0.5 break-words text-[11px] leading-4 text-gray-400">
                      {{ row.unit }} <span class="text-gray-300">&middot;</span> {{ row.qty }}
                    </p>
                  </td>
                  <td class="px-4 py-3 align-middle">
                    <p
                      class="break-words text-[13px] font-bold leading-5 tabular-nums text-gray-900"
                    >
                      {{ row.total_realisasi }}
                    </p>
                  </td>
                  <td class="px-4 py-3 align-middle">
                    <p class="break-words text-xs font-semibold leading-4 text-gray-700">
                      {{ row.supplier || 'Belum Ada Supplier' }}
                    </p>
                    <p class="mt-1 break-words text-[11px] leading-4 text-gray-500">
                      {{ row.distribusi || 'Belum Ada Distribusi' }}
                    </p>
                  </td>
                  <td class="px-4 py-3 align-middle">
                    <span
                      :class="statusClass(row.status)"
                      class="inline-flex max-w-full items-center justify-center px-2 py-1 text-center text-[10px] font-bold uppercase leading-4 tracking-widest border"
                      >{{ row.status }}</span
                    >
                    <p class="mt-2 text-[11px] leading-4 text-gray-500">
                      Updated: {{ row.tglSelesai || 'Belum Selesai' }}
                    </p>
                  </td>
                  <td class="px-4 py-3 text-center align-middle">
                    <button
                      type="button"
                      class="border border-[#2F6B3F] px-2.5 py-1.5 text-[11px] font-bold text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F] hover:text-white"
                      @click="openReportDetail(row)"
                    >
                      Detail
                    </button>
                  </td>
                </tr>
              </tbody>
            </table>

            <div class="divide-y divide-gray-100 md:hidden">
              <article
                v-for="row in reportRows"
                :key="row.id"
                class="p-4 transition-colors hover:bg-gray-50"
              >
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0">
                    <p class="font-mono text-[10px] text-gray-500">{{ row.id }}</p>
                    <h3 class="mt-1 break-words text-[13px] font-bold leading-5 text-gray-800">
                      {{ row.barang }}
                    </h3>
                    <p class="mt-0.5 break-words text-[11px] leading-4 text-gray-400">
                      {{ row.unit }} <span class="text-gray-300">&middot;</span> {{ row.qty }}
                    </p>
                  </div>
                  <button
                    type="button"
                    class="shrink-0 border border-[#2F6B3F] px-2.5 py-1.5 text-[11px] font-bold text-[#2F6B3F] transition-colors hover:bg-[#2F6B3F] hover:text-white"
                    @click="openReportDetail(row)"
                  >
                    Detail
                  </button>
                </div>

                <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-3 border-t border-gray-100 pt-3">
                  <div class="col-span-2">
                    <dt class="text-[10px] font-bold uppercase tracking-widest text-gray-400">
                      Harga
                    </dt>
                    <dd class="mt-1 break-words text-xs font-bold tabular-nums text-gray-900">
                      {{ row.total_realisasi }}
                    </dd>
                  </div>
                  <div class="col-span-2">
                    <dt class="text-[10px] font-bold uppercase tracking-widest text-gray-400">
                      Penyedia &amp; Distribusi
                    </dt>
                    <dd class="mt-1 break-words text-xs font-semibold text-gray-700">
                      {{ row.supplier || '—' }}
                    </dd>
                    <p class="mt-0.5 break-words text-[11px] text-gray-500">
                      Distribusi: {{ row.distribusi || '—' }}
                    </p>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-widest text-gray-400">
                      Status
                    </dt>
                    <dd class="mt-1">
                      <span
                        :class="statusClass(row.status)"
                        class="inline-flex max-w-full items-center justify-center px-2 py-1 text-center text-[10px] font-bold uppercase leading-4 tracking-widest border"
                        >{{ row.status }}</span
                      >
                    </dd>
                  </div>
                  <div>
                    <dt class="text-[10px] font-bold uppercase tracking-widest text-gray-400">
                      Tanggal selesai
                    </dt>
                    <dd class="mt-1 text-xs text-gray-600">{{ row.tglSelesai || '—' }}</dd>
                  </div>
                </dl>
              </article>
            </div>
          </div>
          <div
            class="px-5 py-3 border-t border-gray-100 bg-gray-50 flex justify-between items-center text-xs text-gray-500"
          >
            <span>
              Menampilkan {{ pagination.from ?? 0 }} - {{ pagination.to ?? 0 }} dari
              {{ pagination.total }} data pengadaan
            </span>
            <div class="flex gap-1">
              <button
                class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="pagination.current_page <= 1 || archiveStore.loading"
                @click="goToPage(pagination.current_page - 1)"
              >
                &lt;
              </button>
              <button
                v-for="page in pageNumbers"
                :key="page"
                class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100"
                :class="
                  page === pagination.current_page ? 'text-[#2F6B3F] font-bold' : 'text-gray-600'
                "
                @click="goToPage(page)"
              >
                {{ page }}
              </button>
              <button
                class="px-2 py-1 border border-gray-300 bg-white hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed"
                :disabled="pagination.current_page >= pagination.last_page || archiveStore.loading"
                @click="goToPage(pagination.current_page + 1)"
              >
                &gt;
              </button>
            </div>
          </div>
        </div>
      </div>

      <div
        v-if="props.showDetailedTable && selectedReport"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
      >
        <div
          class="absolute inset-0 bg-gray-900/40 backdrop-blur-sm"
          @click="closeReportDetail"
        ></div>
        <div class="relative flex max-h-[90vh] w-full max-w-2xl flex-col bg-white shadow-2xl">
          <div
            class="flex items-center justify-between border-b border-gray-200 bg-gray-50 px-6 py-4"
          >
            <div>
              <h3 class="text-sm font-bold uppercase tracking-widest text-gray-800">
                Detail Siklus Pengadaan
              </h3>
              <p class="mt-0.5 font-mono text-[11px] text-gray-500">{{ selectedReport.id }}</p>
            </div>
            <button
              type="button"
              class="text-gray-400 transition-colors hover:text-gray-700"
              aria-label="Tutup detail pengadaan"
              @click="closeReportDetail"
            >
              <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M6 18L18 6M6 6l12 12"
                />
              </svg>
            </button>
          </div>

          <div class="flex-1 overflow-y-auto px-6 py-6">
            <div class="mb-6 border-b border-gray-100 pb-6">
              <h4 class="text-lg font-bold text-gray-900">{{ selectedReport.barang }}</h4>
              <p class="mt-1 text-sm text-gray-600">
                {{ selectedReport.unit }} &middot; {{ selectedReport.qty }}
              </p>
              <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="border border-gray-200 bg-gray-50 p-3">
                  <p class="mb-1 text-[10px] font-bold uppercase tracking-widest text-gray-400">
                    Total Anggaran
                  </p>
                  <p class="text-sm font-bold text-gray-800">{{ selectedReport.anggaran }}</p>
                </div>
                <div class="border border-gray-200 bg-gray-50 p-3">
                  <p class="mb-1 text-[10px] font-bold uppercase tracking-widest text-gray-400">
                    Total Realisasi
                  </p>
                  <p class="text-sm font-bold text-gray-800">
                    {{ selectedReport.total_realisasi }}
                  </p>
                </div>
                <div class="border border-gray-200 bg-gray-50 p-3">
                  <p class="mb-1 text-[10px] font-bold uppercase tracking-widest text-gray-400">
                    Supplier Terpilih
                  </p>
                  <p class="text-sm font-bold text-gray-800">
                    {{ selectedReport.supplier || '—' }}
                  </p>
                </div>
                <div class="border border-gray-200 bg-gray-50 p-3">
                  <p class="mb-1 text-[10px] font-bold uppercase tracking-widest text-gray-400">
                    Status Distribusi
                  </p>
                  <p class="text-sm font-bold text-gray-800">
                    {{ selectedReport.distribusi || '—' }}
                  </p>
                </div>
              </div>
            </div>

            <div class="relative pl-3">
              <div class="absolute bottom-2 left-[15px] top-2 w-0.5 bg-gray-200"></div>
              <div
                v-for="(step, index) in selectedReportTimeline"
                :key="step.key || index"
                class="relative mb-6 flex gap-5 last:mb-0"
              >
                <div
                  class="relative z-10 mt-1.5 h-2.5 w-2.5 rounded-full ring-4 ring-white"
                  :class="step.done ? 'bg-[#2F6B3F]' : 'bg-gray-300'"
                ></div>
                <div class="flex-1">
                  <div class="flex items-start justify-between gap-4">
                    <p class="text-sm font-bold text-gray-800">{{ step.title }}</p>
                    <span class="font-mono text-xs text-gray-400">{{ step.date }}</span>
                  </div>
                  <p class="mt-1 text-xs text-gray-600">{{ step.desc }}</p>
                  <span
                    v-if="step.actor"
                    class="mt-2 inline-block border border-gray-200 bg-gray-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-widest text-gray-500"
                  >
                    Aktor: {{ step.actor }}
                  </span>
                </div>
              </div>
            </div>
          </div>

          <div class="flex justify-end border-t border-gray-200 bg-gray-50 px-6 py-4">
            <button
              type="button"
              class="border border-gray-300 bg-white px-5 py-2 text-sm font-bold text-gray-700 transition-colors hover:bg-gray-100"
              @click="closeReportDetail"
            >
              Tutup Detail
            </button>
          </div>
        </div>
      </div>
    </div>
  </component>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import Biro2Layout from '../../components/Layouts/Biro2/Biro2Layout.vue'
import { useLaporanPengadaanStore } from '@/stores/laporanPengadaan.store'

const props = defineProps({
  embedded: {
    type: Boolean,
    default: false,
  },
  showPageHeader: {
    type: Boolean,
    default: true,
  },
  showExport: {
    type: Boolean,
    default: true,
  },
  showAnalytics: {
    type: Boolean,
    default: true,
  },
  showDetailedTable: {
    type: Boolean,
    default: true,
  },
})

const archiveStore = useLaporanPengadaanStore()
const selectedYear = ref(new Date().getFullYear())
const currentPage = ref(1)
const perPage = 5
const activeChart = ref('unit')
const periodSelect = ref(null)
const useUnitFilter = ref(false)
const useCategoryFilter = ref(false)
const exportUnit = ref('')
const exportCategory = ref('')
const exportFeedback = ref('')
const exportError = ref('')
const selectedReport = ref(null)
const tableUnit = ref('')
const tableCategory = ref('')
const tableSupplierId = ref(null)
const tableStatus = ref('')

const chartTabs = [
  {
    key: 'unit',
    label: 'Unit',
    title: 'Pengadaan Berdasarkan Unit',
    description: 'Realisasi PO dibandingkan dengan anggaran unit pada periode ini',
  },
  {
    key: 'kategori',
    label: 'Kategori Barang',
    title: 'Kategori Barang Pengadaan',
    description: 'Persentase jumlah item pengadaan yang sudah memiliki PO',
  },
  {
    key: 'periode',
    label: 'Periode',
    title: 'Tren Nilai Pengadaan per Periode',
    description: 'Realisasi PO per tahun anggaran; periode mengikuti Monitoring Anggaran',
  },
]

const activeChartMeta = computed(
  () => chartTabs.find((tab) => tab.key === activeChart.value) ?? chartTabs[0],
)

const units = computed(
  () => archiveStore.meta?.analytics.units ?? archiveStore.meta?.analytics.top_units ?? [],
)

const unitTotalValue = computed(() =>
  units.value.reduce((total, unit) => total + Number(unit.value_numeric || 0), 0),
)

const formatCurrency = (value) =>
  new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(value)

const trendData = computed(() => {
  const source = archiveStore.meta?.analytics.period_trend ?? []
  const maximum = Math.max(...source.map((period) => Number(period.value_numeric)), 0)

  return source.map((period) => ({
    year: period.year,
    label: period.label,
    height:
      maximum > 0 && period.value_numeric > 0
        ? Math.max(8, (period.value_numeric / maximum) * 110)
        : 0,
    tooltip: period.value,
  }))
})

const reportRows = computed(() => archiveStore.items)
const selectedReportTimeline = computed(() => selectedReport.value?.timeline ?? [])

const yearOptions = computed(() =>
  archiveStore.meta?.filters.years?.length ? archiveStore.meta.filters.years : [selectedYear.value],
)

const exportUnitOptions = computed(() => archiveStore.meta?.filters.units ?? [])
const exportCategoryOptions = computed(() => archiveStore.meta?.filters.categories ?? [])
const tableUnitOptions = computed(() => archiveStore.meta?.filters.units ?? [])
const tableCategoryOptions = computed(() => archiveStore.meta?.filters.categories ?? [])
const tableSupplierOptions = computed(() => archiveStore.meta?.filters.suppliers ?? [])
const tableStatusOptions = computed(() => archiveStore.meta?.filters.statuses ?? [])
const isAllArchives = computed(() => !useUnitFilter.value && !useCategoryFilter.value)
const canExport = computed(() => Boolean(selectedYear.value))
const hasTableFilters = computed(
  () =>
    Boolean(tableUnit.value) ||
    Boolean(tableCategory.value) ||
    tableSupplierId.value !== null ||
    Boolean(tableStatus.value),
)

const exportScopeSummary = computed(() => {
  const scope = [`Tahun ${selectedYear.value}`]

  if (!useUnitFilter.value && !useCategoryFilter.value) {
    scope.push('Semua Arsip')
  }

  if (useUnitFilter.value) {
    const unit = exportUnitOptions.value.find((option) => option.value === exportUnit.value)
    scope.push(unit ? `Unit ${unit.label}` : 'Semua Unit')
  }

  if (useCategoryFilter.value) {
    const category = exportCategoryOptions.value.find(
      (option) => option.value === exportCategory.value,
    )
    scope.push(category ? `Kategori ${category.label}` : 'Semua Barang')
  }

  return scope.join(' · ')
})

const categoryColors = [
  { className: 'bg-[#2F6B3F]', hex: '#2F6B3F' },
  { className: 'bg-blue-500', hex: '#3b82f6' },
  { className: 'bg-amber-500', hex: '#f59e0b' },
]

const categories = computed(() =>
  Object.values(archiveStore.meta?.analytics.categories ?? []).map((category, index) => ({
    ...category,
    colorClass: categoryColors[index % categoryColors.length].className,
    hex: categoryColors[index % categoryColors.length].hex,
  })),
)

const categoryTotalItems = computed(() =>
  categories.value.reduce((total, category) => total + Number(category.item_count), 0),
)

const formatItemCount = (value) =>
  `${new Intl.NumberFormat('id-ID').format(Number(value) || 0)} item`

const donutGradient = computed(() => {
  if (!categories.value.length) return 'conic-gradient(#e5e7eb 0% 100%)'

  const total = categories.value.reduce((sum, category) => sum + Number(category.percentage), 0)
  if (total === 0) return 'conic-gradient(#e5e7eb 0% 100%)'

  let cursor = 0
  const stops = categories.value.map((category) => {
    const start = cursor
    cursor += (Number(category.percentage) / total) * 100
    return `${category.hex} ${start}% ${cursor}%`
  })

  return `conic-gradient(${stops.join(', ')})`
})

const pagination = computed(
  () =>
    archiveStore.meta?.pagination ?? {
      current_page: currentPage.value,
      per_page: perPage,
      total: 0,
      last_page: 1,
      from: null,
      to: null,
    },
)

const pageNumbers = computed(() => {
  const lastPage = pagination.value.last_page
  if (lastPage <= 5) return Array.from({ length: lastPage }, (_, index) => index + 1)

  const start = Math.max(1, Math.min(pagination.value.current_page - 2, lastPage - 4))
  return Array.from({ length: 5 }, (_, index) => start + index)
})

const fetchArchive = async () => {
  await archiveStore.fetchAll({
    tahun: selectedYear.value,
    ...(tableUnit.value ? { unit: tableUnit.value } : {}),
    ...(tableCategory.value ? { kategori: tableCategory.value } : {}),
    ...(tableSupplierId.value !== null ? { supplier_id: tableSupplierId.value } : {}),
    ...(tableStatus.value ? { status: tableStatus.value } : {}),
    page: currentPage.value,
    per_page: perPage,
  })
}

const applyFilters = async () => {
  currentPage.value = 1
  await fetchArchive()
}

const applyTableFilters = async () => {
  currentPage.value = 1
  await fetchArchive()
}

const resetTableFilters = async () => {
  if (!hasTableFilters.value) return

  tableUnit.value = ''
  tableCategory.value = ''
  tableSupplierId.value = null
  tableStatus.value = ''
  currentPage.value = 1
  await fetchArchive()
}

const clearExportFilters = () => {
  useUnitFilter.value = false
  useCategoryFilter.value = false
  exportUnit.value = ''
  exportCategory.value = ''
  exportFeedback.value = ''
  exportError.value = ''
}

const toggleUnitFilter = () => {
  useUnitFilter.value = !useUnitFilter.value

  if (!useUnitFilter.value) {
    exportUnit.value = ''
  }

  exportFeedback.value = ''
  exportError.value = ''
}

const toggleCategoryFilter = () => {
  useCategoryFilter.value = !useCategoryFilter.value

  if (!useCategoryFilter.value) {
    exportCategory.value = ''
  }

  exportFeedback.value = ''
  exportError.value = ''
}

const focusPeriodFilter = () => periodSelect.value?.focus()

const handleExport = async () => {
  if (!canExport.value || archiveStore.exporting) return

  exportFeedback.value = ''
  exportError.value = ''

  const exportedFile = await archiveStore.exportArchive({
    tahun: selectedYear.value,
    ...(useUnitFilter.value ? { filter_unit: 1 } : {}),
    ...(useCategoryFilter.value ? { filter_kategori: 1 } : {}),
    ...(useUnitFilter.value && exportUnit.value ? { unit: exportUnit.value } : {}),
    ...(useCategoryFilter.value && exportCategory.value ? { kategori: exportCategory.value } : {}),
  })

  if (!exportedFile) {
    exportError.value = archiveStore.error || 'Arsip pengadaan gagal diekspor.'
    return
  }

  const downloadUrl = URL.createObjectURL(exportedFile.blob)
  const downloadLink = document.createElement('a')
  downloadLink.href = downloadUrl
  downloadLink.download = exportedFile.filename || `arsip-pengadaan-${selectedYear.value}.csv`
  document.body.appendChild(downloadLink)
  downloadLink.click()
  downloadLink.remove()
  window.setTimeout(() => URL.revokeObjectURL(downloadUrl), 0)

  exportFeedback.value = 'Arsip berhasil diunduh.'
}

const openReportDetail = (report) => {
  selectedReport.value = report
}

const closeReportDetail = () => {
  selectedReport.value = null
}

const goToPage = async (page) => {
  if (page < 1 || page > pagination.value.last_page || page === pagination.value.current_page)
    return

  currentPage.value = page
  await fetchArchive()
}

const statusClass = (s) =>
  ({
    Selesai: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    Arsip: 'bg-slate-50 text-slate-600 border-slate-200',
    Ditutup: 'bg-gray-100 text-gray-700 border-gray-300',
    'Dalam Proses': 'bg-blue-50 text-blue-700 border-blue-200',
    Pending: 'bg-amber-50 text-amber-700 border-amber-200',
    Ditolak: 'bg-rose-50 text-rose-700 border-rose-200',
  })[s] || 'bg-gray-50 text-gray-500 border-gray-200'

onMounted(fetchArchive)
</script>

<style scoped>
.unit-chart-scroll {
  scrollbar-width: thin;
  scrollbar-color: #cbd5e1 transparent;
}

.unit-chart-scroll::-webkit-scrollbar {
  width: 6px;
}

.unit-chart-scroll::-webkit-scrollbar-thumb {
  background: #cbd5e1;
}

.unit-chart-scroll::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}
</style>
