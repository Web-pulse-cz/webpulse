<script setup lang="ts">
const FEATURES = [
  {
    title: 'Úpravy z mobilu',
    text: 'Menu, ceník, fotky nebo otevírací dobu změníte sami za minutu. Bez volání programátorovi.',
  },
  {
    title: 'Rezervace a objednávky',
    text: 'Zákazník si vybere termín sám, vám přijde upozornění. Žádné provize třetím stranám.',
  },
  {
    title: 'Automatické připomínky',
    text: 'Den předem odejde SMS nebo e-mail. Méně lidí, kteří nedorazí.',
  },
  {
    title: 'Poptávky a kontakty',
    text: 'Všechny poptávky a zákazníci na jednom místě, se stavem a poznámkami.',
  },
];
</script>

<template>
  <section id="funkce" class="section">
    <div class="container-x flex flex-col gap-12">
      <div class="reveal flex max-w-[680px] flex-col gap-3.5">
        <span class="text-[13px] font-bold tracking-[0.08em] text-brand">CO WEB UMÍ</span>
        <h2 class="m-0 text-[clamp(32px,3.4vw,46px)] leading-[1.08]">
          Méně telefonování, víc času na práci
        </h2>
        <p class="m-0 text-[17px] leading-relaxed text-brand-muted">
          Každý web stojí na mém vlastním systému. Nic nedokupujete, nic nepronajímáte.
        </p>
      </div>
      <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <div
          v-for="(feature, index) in FEATURES"
          :key="feature.title"
          class="reveal flex flex-col gap-2.5 rounded-3xl border border-[#E4E1D8] bg-white p-7"
        >
          <strong class="text-[13px] text-brand">{{ String(index + 1).padStart(2, '0') }}</strong>
          <h3 class="m-0 text-[21px]">{{ feature.title }}</h3>
          <p class="m-0 text-[15px] leading-relaxed text-brand-muted">{{ feature.text }}</p>
        </div>
      </div>
    </div>
  </section>
</template>
