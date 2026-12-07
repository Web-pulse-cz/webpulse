<script setup lang="ts">
const STEPS = [
  {
    title: 'Ukázka zdarma do 3 dnů',
    text: 'Krátký hovor o vašem podniku a připravím, jak by váš web mohl vypadat. Nezávazně.',
  },
  {
    title: 'Spuštění do 2 týdnů',
    text: 'Doladíme texty a fotky, web spustím a ukážu vám, jak si ho upravovat.',
  },
  {
    title: 'Starám se dál',
    text: 'Zálohy, aktualizace a drobné úpravy. Když něco potřebujete, voláte rovnou mně.',
  },
];
</script>

<template>
  <section id="proces" class="section">
    <div class="container-x flex flex-col gap-12">
      <div class="reveal flex max-w-[680px] flex-col gap-3.5">
        <span class="text-[13px] font-bold tracking-[0.08em] text-brand">JAK TO PROBÍHÁ</span>
        <h2 class="m-0 text-[clamp(32px,3.4vw,46px)] leading-[1.08]">
          Nejdřív uvidíte web. Pak se rozhodnete.
        </h2>
      </div>
      <div class="grid gap-8 md:grid-cols-3 md:gap-5">
        <div
          v-for="(step, index) in STEPS"
          :key="step.title"
          class="reveal flex flex-col gap-2.5 border-t-[3px] border-brand-ink pt-[22px]"
        >
          <span class="font-heading text-[40px] font-extrabold leading-none text-brand">
            {{ index + 1 }}
          </span>
          <h3 class="m-0 text-[21px]">{{ step.title }}</h3>
          <p class="m-0 text-[15px] leading-relaxed text-brand-muted">{{ step.text }}</p>
        </div>
      </div>
    </div>
  </section>
</template>
