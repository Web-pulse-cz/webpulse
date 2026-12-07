<script setup lang="ts">
const PLANS = [
  {
    title: 'Web pro podnik',
    price: 'od 15 000 Kč',
    priceSuffix: '',
    text: 'Prezentace do 5 stránek s administrací. Ideální pro živnostníky a menší provozy.',
    features: ['Návrh i realizace', 'Úpravy z mobilu', 'Hotovo do 2 týdnů'],
    cta: 'Chci ukázku',
    featured: false,
  },
  {
    title: 'Web s rezervacemi',
    price: 'od 60 000 Kč',
    priceSuffix: '',
    text: 'Vše z webu pro podnik plus online rezervace nebo objednávky a připomínky.',
    features: ['Rezervace a objednávky', 'SMS a e-mailové připomínky', '3 měsíce podpory zdarma'],
    cta: 'Chci ukázku',
    featured: true,
    badge: 'Nejčastější volba',
  },
  {
    title: 'Správa webu',
    price: 'od 3 500 Kč',
    priceSuffix: '/ měsíc',
    text: 'Průběžná péče o váš web, ať ho stavěl kdokoli.',
    features: ['Zálohy a aktualizace', 'Drobné úpravy v ceně', 'Výpověď kdykoli'],
    cta: 'Poptat správu',
    featured: false,
  },
];
</script>

<template>
  <section id="cenik" class="section border-y border-[#E4E1D8] bg-white">
    <div class="container-x flex flex-col gap-12">
      <div class="reveal flex max-w-[680px] flex-col gap-3.5">
        <span class="text-[13px] font-bold tracking-[0.08em] text-brand">CENÍK</span>
        <h2 class="m-0 text-[clamp(32px,3.4vw,46px)] leading-[1.08]">Jasné ceny, žádné provize</h2>
      </div>
      <div class="grid items-stretch gap-6 md:grid-cols-3 md:gap-5">
        <div
          v-for="plan in PLANS"
          :key="plan.title"
          class="reveal relative flex flex-col gap-[18px] rounded-[28px] px-8 py-9"
          :class="plan.featured ? 'bg-brand-ink text-white' : 'border border-[#E4E1D8]'"
        >
          <span
            v-if="plan.badge"
            class="absolute -top-3.5 left-8 rounded-full bg-brand-accent px-3.5 py-1.5 text-[13px] font-bold text-brand-ink"
          >
            {{ plan.badge }}
          </span>
          <h3 class="m-0 text-[22px]" :class="plan.featured ? '!text-white' : ''">
            {{ plan.title }}
          </h3>
          <div>
            <strong class="font-heading text-[40px] font-extrabold">{{ plan.price }}</strong>
            <span
              v-if="plan.priceSuffix"
              :class="plan.featured ? 'text-[#B7BDCB]' : 'text-brand-muted'"
            >
              {{ plan.priceSuffix }}
            </span>
          </div>
          <p
            class="m-0 text-[15px] leading-relaxed"
            :class="plan.featured ? 'text-[#B7BDCB]' : 'text-brand-muted'"
          >
            {{ plan.text }}
          </p>
          <ul class="m-0 flex list-none flex-col gap-2.5 p-0 text-[15px]">
            <li v-for="feature in plan.features" :key="feature" class="flex gap-2.5">
              <span :class="plan.featured ? 'text-brand-accent' : 'text-brand'">✓</span>
              {{ feature }}
            </li>
          </ul>
          <a
            href="#kontakt"
            class="mt-auto rounded-full py-3.5 text-center font-semibold transition-colors"
            :class="
              plan.featured
                ? 'bg-brand-accent font-bold text-brand-ink hover:bg-white'
                : 'border-[1.5px] border-brand-ink text-brand-ink hover:bg-brand-ink hover:text-white'
            "
          >
            {{ plan.cta }}
          </a>
        </div>
      </div>
    </div>
  </section>
</template>
