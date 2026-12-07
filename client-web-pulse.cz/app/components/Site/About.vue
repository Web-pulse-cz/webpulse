<script setup lang="ts">
const STATS = [
  { value: '5+', label: 'let praxe' },
  { value: '60+', label: 'dokončených projektů' },
  { value: '48 h', label: 'odpověď na poptávku' },
];
</script>

<template>
  <section id="o-mne" class="section">
    <div class="container-x grid items-center gap-14 lg:grid-cols-[340px_1fr]">
      <img
        src="/images/portret.webp"
        alt="Martin Hanzl"
        class="reveal reveal-left h-[420px] w-[340px] max-w-full rounded-[28px] object-cover"
        loading="lazy"
      />
      <div class="reveal reveal-right flex flex-col gap-[18px]">
        <span class="text-[13px] font-bold tracking-[0.08em] text-brand">O MNĚ</span>
        <h2 class="m-0 text-[clamp(32px,3.4vw,46px)] leading-[1.08]">
          Martin Hanzl. Jeden člověk, plná odpovědnost.
        </h2>
        <p class="m-0 max-w-[40em] text-pretty text-[17px] leading-[1.65] text-brand-muted">
          Weby dělám přes 5 let, začínal jsem v agentuře. Dnes pomáhám malým podnikům v Praze.
          Voláte přímo mně, ne obchodníkovi, a já vím, jak váš web funguje do posledního řádku.
        </p>
        <div class="mt-2 flex flex-wrap gap-10">
          <div v-for="stat in STATS" :key="stat.label" class="flex flex-col">
            <strong class="font-heading text-[34px] font-extrabold">{{ stat.value }}</strong>
            <span class="text-sm text-brand-muted">{{ stat.label }}</span>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>
