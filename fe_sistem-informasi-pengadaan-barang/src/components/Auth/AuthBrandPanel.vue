<template>
  <section
    class="relative isolate min-h-[300px] overflow-hidden bg-[#173b28] lg:flex lg:min-h-[680px] lg:w-[47%]"
    aria-label="Identitas UKDW"
  >
    <img
      :src="didaktosImage"
      alt="Gedung Didaktos Universitas Kristen Duta Wacana"
      class="absolute inset-0 h-full w-full object-cover object-[68%_center]"
    />
    <div
      class="absolute inset-0 bg-[linear-gradient(145deg,rgba(16,48,29,0.94)_0%,rgba(16,48,29,0.76)_44%,rgba(16,48,29,0.45)_100%)]"
    ></div>
    <div class="absolute -right-20 -top-24 h-72 w-72 rounded-full border border-[#F7C85C]/25"></div>
    <div class="absolute -bottom-28 -left-24 h-72 w-72 rounded-full border border-white/10"></div>

    <div
      class="relative z-10 flex min-h-[300px] w-full flex-col justify-between p-7 sm:min-h-[340px] sm:p-9 lg:min-h-[680px] lg:p-12"
    >
      <div class="flex items-start justify-between gap-5">
        <div class="flex items-center gap-3">
          <div
            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-white/25 bg-white/95 p-1.5 shadow-lg"
          >
            <img :src="logoImage" alt="" class="h-full w-full object-contain" aria-hidden="true" />
          </div>
          <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.28em] text-[#F7C85C]">UKDW</p>
            <p
              class="mt-1 max-w-[180px] text-[10px] font-medium uppercase leading-4 tracking-[0.12em] text-white/75"
            >
              Sistem Informasi Pengadaan
            </p>
          </div>
        </div>

        <span
          class="hidden rounded-full border border-white/20 bg-black/15 px-3 py-1.5 text-[9px] font-semibold uppercase tracking-[0.18em] text-white/70 sm:inline-flex"
        >
          Didaktos / Yogyakarta
        </span>
      </div>

      <div class="mt-14 max-w-lg lg:mt-auto lg:pb-20">
        <p
          class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-[0.24em] text-[#F7C85C]"
        >
          <span class="h-px w-8 bg-[#F7C85C]"></span>
          Portal internal UKDW
        </p>
        <h1
          class="mt-5 max-w-md font-serif text-[2.65rem] leading-[0.98] tracking-[-0.035em] text-white sm:text-5xl lg:text-[3.65rem]"
        >
          Satu alur,<br />
          <span class="text-[#F7C85C]">lebih tertata.</span>
        </h1>
        <p class="mt-6 max-w-md text-sm leading-6 text-white/75 sm:text-[15px]">
          Kelola pengajuan, verifikasi, dan pemantauan pengadaan barang dalam satu ruang kerja.
        </p>
      </div>

      <div
        class="mt-10 flex items-end justify-between gap-5 border-t border-white/20 pt-4 text-[9px] font-semibold uppercase tracking-[0.16em] text-white/60 lg:mt-0"
      >
        <span>Universitas Kristen Duta Wacana</span>
        <span class="text-right text-[#F7C85C]">Yogyakarta<br />Indonesia</span>
      </div>
    </div>
  </section>
</template>

<script setup>
import didaktosImage from '@/assets/ukdw-didaktos.webp'
import logoImage from '@/assets/logo-ukdw.svg'
</script>
